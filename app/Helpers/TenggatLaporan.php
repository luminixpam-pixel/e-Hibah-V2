<?php

namespace App\Helpers;

use App\Models\Notification;
use App\Models\Proposal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Tenggat Laporan Kemajuan & Laporan Akhir (17 Des 2026).
 *
 * Sumber tenggat tunggal: kolom tenggat_laporan_* di hibah_periods
 * (diatur admin/LPPM per periode di halaman Jadwal & Kalender),
 * dikalahkan perpanjangan khusus per proposal di kolom yang sama
 * pada proposals (diatur admin). Belum diatur = tidak ada tenggat,
 * tidak ada notifikasi dan tidak ada kartu dasbor.
 *
 * Notifikasi dibuat saat polling lonceng, pola yang sama dengan
 * notifikasi tenggat reviewer: satu baris per proposal+jenis
 * laporan, tanpa duplikat, yang basi dibersihkan, badge hanya
 * muncul lagi bila level peringatan naik.
 */
class TenggatLaporan
{
    /**
     * Jenis laporan yang bertenggat.
     *
     * @var array<string, array{label: string, kolom_tenggat: string, kolom_berkas: string}>
     */
    public const JENIS = [
        'kemajuan' => [
            'label' => 'Laporan Kemajuan',
            'kolom_tenggat' => 'tenggat_laporan_kemajuan',
            'kolom_berkas' => 'file_laporan',
        ],
        'akhir' => [
            'label' => 'Laporan Akhir',
            'kolom_tenggat' => 'tenggat_laporan_akhir',
            'kolom_berkas' => 'file_laporan_akhir',
        ],
    ];

    /**
     * Hari-H pengingat sebelum tenggat (ditambah hari-H dan
     * peringatan keterlambatan setelahnya).
     *
     * @var array<int, int>
     */
    public const HARI_PENGINGAT = [7, 3, 1, 0];

    /**
     * Tenggat efektif satu jenis laporan proposal ini: perpanjangan
     * per proposal bila ada, selain itu tenggat periodenya.
     */
    public static function tenggatEfektif(Proposal $proposal, string $jenis): ?Carbon
    {
        $kolom = self::JENIS[$jenis]['kolom_tenggat'];

        // Kolom string proposals.periode menutupi relasi periode()
        // pada akses $proposal->periode, jadi periode diambil dari
        // relasi yang sudah di-eager-load atau lewat query relasi.
        $periode = $proposal->relationLoaded('periode')
            ? $proposal->getRelation('periode')
            : $proposal->periode()->first();

        $nilai = $proposal->{$kolom} ?? $periode?->{$kolom};

        if (! $nilai) {
            return null;
        }

        return ($nilai instanceof Carbon ? $nilai->copy() : Carbon::parse($nilai))
            ->timezone('Asia/Jakarta')
            ->startOfDay();
    }

    /**
     * Apakah laporan jenis ini sudah masuk (berkas terunggah)?
     */
    public static function laporanMasuk(Proposal $proposal, string $jenis): bool
    {
        return ! empty($proposal->{self::JENIS[$jenis]['kolom_berkas']});
    }

    /**
     * Sisa hari menuju tenggat (negatif = sudah lewat), dihitung
     * per tanggal Asia/Jakarta. Cast (int) wajib: Carbon 3
     * mengembalikan float dari diffInDays().
     */
    public static function sisaHari(Carbon $tenggat, ?Carbon $now = null): int
    {
        $now ??= Carbon::now('Asia/Jakarta');

        return (int) $now->copy()->timezone('Asia/Jakarta')->startOfDay()
            ->diffInDays($tenggat->copy()->startOfDay(), false);
    }

    /**
     * Apakah laporan ini terlambat: proposal Disetujui, tenggat
     * terlewat, berkas belum masuk.
     */
    public static function terlambat(Proposal $proposal, string $jenis, ?Carbon $now = null): bool
    {
        if ($proposal->status_pendanaan !== 'Disetujui' || self::laporanMasuk($proposal, $jenis)) {
            return false;
        }

        $tenggat = self::tenggatEfektif($proposal, $jenis);

        return $tenggat !== null && self::sisaHari($tenggat, $now) < 0;
    }

    /**
     * Proposal Disetujui yang menjadi tanggungan user ini: ketua
     * pemilik atau anggota tim berstatus Diterima (peran apa pun).
     *
     * @return Collection<int, Proposal>
     */
    public static function proposalTanggungan(User $user): Collection
    {
        return Proposal::with('periode')
            ->where('status_pendanaan', 'Disetujui')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('members', function ($m) use ($user) {
                        $m->where('user_id', $user->id)
                            ->where('status_konfirmasi', 'Diterima');
                    });
            })
            ->get();
    }

    /**
     * Daftar tenggat laporan user ini yang belum masuk, terdekat
     * dulu (yang terlambat paling atas). Dipakai kartu dasbor
     * pengaju dan generator notifikasi — satu sumber yang sama.
     *
     * @return Collection<int, array{proposal: Proposal, jenis: string, label: string, tenggat: Carbon, sisa_hari: int, terlambat: bool}>
     */
    public static function daftarUntukUser(User $user, ?Carbon $now = null): Collection
    {
        $now ??= Carbon::now('Asia/Jakarta');
        $daftar = collect();

        foreach (self::proposalTanggungan($user) as $proposal) {
            foreach (self::JENIS as $jenis => $info) {
                if (self::laporanMasuk($proposal, $jenis)) {
                    continue;
                }

                $tenggat = self::tenggatEfektif($proposal, $jenis);
                if ($tenggat === null) {
                    continue;
                }

                $sisa = self::sisaHari($tenggat, $now);
                $daftar->push([
                    'proposal' => $proposal,
                    'jenis' => $jenis,
                    'label' => $info['label'],
                    'tenggat' => $tenggat,
                    'sisa_hari' => $sisa,
                    'terlambat' => $sisa < 0,
                ]);
            }
        }

        return $daftar->sortBy('sisa_hari')->values();
    }

    /**
     * Judul notifikasi untuk satu level peringatan. Judul membawa
     * label laporan supaya notifikasi kemajuan dan akhir proposal
     * yang sama tidak saling menimpa.
     */
    private static function judul(string $label, int $sisaHari): ?string
    {
        if ($sisaHari < 0) {
            return $label.' terlambat';
        }

        if ($sisaHari === 0) {
            return 'Tenggat '.$label.' hari ini';
        }

        if (in_array($sisaHari, self::HARI_PENGINGAT, true)) {
            return 'Tenggat '.$label.' '.$sisaHari.' hari lagi';
        }

        return null;
    }

    /**
     * Buat/perbarui notifikasi tenggat laporan user ini. Dipanggil
     * saat polling lonceng (count/fetch), sama seperti generator
     * tenggat reviewer. Idempotent: polling berulang tidak
     * menggandakan baris, dan notifikasi yang laporannya sudah
     * masuk / tenggatnya dicabut / di luar jendela pengingat
     * dibersihkan.
     */
    public static function generateNotifikasiUntukUser(User $user, ?Carbon $now = null): void
    {
        $now ??= Carbon::now('Asia/Jakarta');
        $uid = (int) $user->id;

        // Level aktif per proposal+jenis menurut keadaan sekarang.
        $aktif = [];
        foreach (self::daftarUntukUser($user, $now) as $item) {
            $judul = self::judul($item['label'], $item['sisa_hari']);
            if ($judul !== null) {
                $aktif[$item['proposal']->id.':'.$item['jenis']] = [$item, $judul];
            }
        }

        // Bersihkan notifikasi tenggat laporan yang basi: proposal+
        // jenis yang tidak lagi aktif (laporan masuk, tenggat
        // dicabut/bergeser keluar jendela, bukan lagi tanggungan).
        // Judul lama dari level sebelumnya tidak dihapus di sini —
        // diperbarui di bawah selama proposal+jenisnya masih aktif.
        Notification::where('user_id', $uid)
            ->whereNotNull('proposal_id')
            ->where(function ($q) {
                $q->where('title', 'like', 'Tenggat Laporan %')
                    ->orWhere('title', 'like', 'Laporan % terlambat');
            })
            ->get()
            ->each(function (Notification $notif) use ($aktif) {
                $jenis = str_contains($notif->title, 'Laporan Akhir') ? 'akhir' : 'kemajuan';

                if (! isset($aktif[$notif->proposal_id.':'.$jenis])) {
                    $notif->delete();
                }
            });

        foreach ($aktif as [$item, $judul]) {
            $proposal = $item['proposal'];
            $tenggatTeks = $item['tenggat']->copy()->locale('id')->translatedFormat('d F Y');

            $pesan = $item['terlambat']
                ? $item['label'].' proposal "'.$proposal->judul.'" sudah melewati tenggat '.$tenggatTeks.' dan belum masuk. Segera unggah laporannya.'
                : $item['label'].' proposal "'.$proposal->judul.'" tenggatnya '.$tenggatTeks.'. Segera unggah laporannya sebelum tenggat.';

            $baseQuery = Notification::where('user_id', $uid)
                ->where('proposal_id', $proposal->id)
                ->where('type', 'warning')
                ->where(function ($q) use ($item) {
                    $q->where('title', 'like', 'Tenggat '.$item['label'].'%')
                        ->orWhere('title', $item['label'].' terlambat');
                });

            // Prioritas simpan yang belum dibaca, seperti generator
            // tenggat reviewer, supaya badge tidak tiba-tiba hilang.
            $existing = (clone $baseQuery)->where('is_read', false)->orderBy('id')->first()
                ?? (clone $baseQuery)->orderBy('id')->first();

            if ($existing) {
                (clone $baseQuery)->where('id', '!=', $existing->id)->delete();

                if ($existing->title !== $judul || $existing->message !== $pesan) {
                    // Badge muncul lagi hanya bila level naik (judul
                    // berubah); perubahan pesan saja tidak.
                    $existing->update([
                        'title' => $judul,
                        'message' => $pesan,
                        'is_read' => $existing->title === $judul ? $existing->is_read : false,
                    ]);
                }
            } else {
                Notification::create([
                    'user_id' => $uid,
                    'proposal_id' => $proposal->id,
                    'title' => $judul,
                    'message' => $pesan,
                    'type' => 'warning',
                    'is_read' => false,
                ]);
            }
        }
    }
}
