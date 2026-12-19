<?php

namespace App\Console\Commands;

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Notification;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Data uji untuk membuktikan dua butir manual yang belum teruji
 * (19–20 Des 2026):
 *
 * 1. Badge "Menunggu Keputusan Yayasan" — butuh proposal berstatus
 *    'Review Selesai' (dua reviewer sudah menilai, belum diranking)
 *    agar Kepala LPPM bisa merankingnya dari halaman Review Selesai.
 *    Di data yang ada semua proposal sudah final, jadi tidak ada
 *    yang bisa diranking.
 * 2. Kartu Tenggat Laporan Terdekat di dasbor pengaju — butuh
 *    proposal Disetujui milik akun berperan Pengaju yang laporannya
 *    belum diunggah dan tenggatnya sudah diatur. Proposal uji yang
 *    ada milik akun reviewer, yang tidak bisa membuka dasbor pengaju.
 *
 * Perintah ini HANYA membuat/memperbarui dua proposal berawalan
 * [TES] di bawah, memakai akun pengaju dan reviewer yang sudah ada
 * (tidak membuat akun, tidak mengubah kata sandi, tidak menyentuh
 * data asli, tidak mengubah tenggat periode). Aman dijalankan
 * berulang kali: proposal yang sama diperbarui ke keadaan awal uji
 * (status Review Selesai lagi, tenggat H+3 lagi), tidak menggandakan.
 *
 *   php artisan ehibah:data-uji-bukti           buat/perbarui data uji
 *   php artisan ehibah:data-uji-bukti --hapus   hapus data uji
 */
class DataUjiBuktiManual extends Command
{
    protected $signature = 'ehibah:data-uji-bukti {--hapus : Hapus kedua proposal data uji}';

    protected $description = 'Buat data uji [TES] untuk membuktikan badge Menunggu Keputusan Yayasan dan kartu tenggat dasbor pengaju';

    public const JUDUL_REVIEW_SELESAI = '[TES] Bukti Badge Menunggu Keputusan Yayasan';

    public const JUDUL_TENGGAT = '[TES] Bukti Kartu Tenggat Laporan';

    public function handle(): int
    {
        if ($this->option('hapus')) {
            return $this->hapus();
        }

        // Akun yang sudah ada saja. Pengaju diutamakan akun 'pengaju'
        // (Dosen Pengaju); bila tidak ada, pengaju pertama yang ada.
        $pengaju = User::where('role', 'pengaju')
            ->orderByRaw("CASE WHEN username = 'pengaju' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        if (! $pengaju) {
            $this->error('Tidak ada akun berperan Pengaju. Perintah ini tidak membuat akun; buat dulu akun pengaju lewat admin.');

            return self::FAILURE;
        }

        $reviewers = User::where('role', 'reviewer')
            ->orderByRaw("CASE username WHEN 'reviewer' THEN 0 WHEN 'reviewer2' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->take(2)
            ->get();

        if ($reviewers->count() < 2) {
            $this->error('Butuh dua akun berperan Reviewer yang sudah ada; ditemukan '.$reviewers->count().'.');

            return self::FAILURE;
        }

        $skema = Skema::where('kategori', 'Pembinaan')->orderBy('id')->first() ?? Skema::orderBy('id')->first();
        if (! $skema) {
            $this->error('Belum ada data skema. Perintah ini tidak membuat skema.');

            return self::FAILURE;
        }

        // Periode terbaru yang ada; tenggat periodenya TIDAK diubah
        // perintah ini (itu kewenangan admin/LPPM di Jadwal &
        // Kalender). Kartu tenggat dibuktikan lewat perpanjangan
        // tenggat khusus proposal uji ini (H+3), yang memang
        // mengalahkan tenggat periode — lihat TenggatLaporan.
        $periode = HibahPeriod::orderByDesc('end_date')->orderByDesc('id')->first();
        if (! $periode) {
            $this->error('Belum ada periode hibah. Buat dulu periodenya lewat admin/LPPM.');

            return self::FAILURE;
        }

        $fakultasId = $pengaju->fakultas_id ?? Fakultas::orderBy('id')->value('id');
        $namaKetua = $pengaju->nama_lengkap ?: $pengaju->name;

        $dasar = [
            'user_id' => $pengaju->id,
            'nama_ketua' => $namaKetua,
            'anggota' => [],
            'biaya' => 1000000,
            'fakultas_prodi' => $fakultasId,
            'skema_id' => $skema->id,
            'periode_id' => $periode->id,
            'periode' => $periode->nama,
            'target_luaran' => 'Buku ajar',
            'putaran_review' => 1,
        ];

        [$proposalRanking, $proposalTenggat] = DB::transaction(function () use ($dasar, $reviewers) {
            // 1) Review Selesai, belum diranking: status alur
            //    'Review Selesai', status_pendanaan masih 'Proses',
            //    dua reviewer terpasang DAN dua review putaran 1
            //    masuk — syarat keputusan() di ProposalController
            //    dan ikon edit ranking Kepala LPPM di halaman
            //    Review Selesai. Dijalankan ulang setelah diranking
            //    mengembalikannya ke keadaan ini untuk uji ulang.
            $proposalRanking = Proposal::updateOrCreate(
                ['judul' => self::JUDUL_REVIEW_SELESAI],
                array_merge($dasar, [
                    'status' => 'Review Selesai',
                    'status_pendanaan' => 'Proses',
                    'catatan_revisi' => null,
                    'disahkan_kepala_lppm_oleh' => null,
                    'disahkan_kepala_lppm_pada' => null,
                ])
            );
            $this->isiNoPengajuan($proposalRanking);
            $proposalRanking->reviewers()->syncWithoutDetaching($reviewers->pluck('id')->all());

            foreach ($reviewers as $reviewer) {
                Review::updateOrCreate(
                    [
                        'proposal_id' => $proposalRanking->id,
                        'reviewer_id' => $reviewer->id,
                        'putaran' => 1,
                    ],
                    [
                        'nilai_1' => 4, 'nilai_2' => 4, 'nilai_3' => 4, 'nilai_4' => 4,
                        'nilai_5' => 4, 'nilai_6' => 4, 'nilai_7' => 4,
                        'total_score' => 400,
                        'catatan' => '[TES] Review data uji bukti badge Menunggu Keputusan Yayasan.',
                    ]
                );
            }

            // 2) Disetujui milik pengaju, kedua laporan belum masuk,
            //    tenggat khusus proposal H+3 (Asia/Jakarta) supaya
            //    kartu Tenggat Laporan Terdekat dan notifikasi H-3
            //    langsung tampil di dasbor pengaju pemiliknya.
            $tenggat = Carbon::now('Asia/Jakarta')->addDays(3)->toDateString();
            $proposalTenggat = Proposal::updateOrCreate(
                ['judul' => self::JUDUL_TENGGAT],
                array_merge($dasar, [
                    'status' => 'Disetujui',
                    'status_pendanaan' => 'Disetujui',
                    'dana_disetujui' => 1000000,
                    'file_laporan' => null,
                    'file_laporan_akhir' => null,
                    'tenggat_laporan_kemajuan' => $tenggat,
                    'tenggat_laporan_akhir' => $tenggat,
                ])
            );
            $this->isiNoPengajuan($proposalTenggat);

            return [$proposalRanking, $proposalTenggat];
        });

        $this->info('Data uji siap (dijalankan ulang tidak menggandakan):');
        $this->line('1. "'.$proposalRanking->judul.'" ('.$proposalRanking->no_pengajuan.') — status Review Selesai, dua review masuk.');
        $this->line('   Login Kepala LPPM → Review Selesai → ikon edit → pilih Menunggu Keputusan Yayasan → Simpan.');
        $this->line('2. "'.$proposalTenggat->judul.'" ('.$proposalTenggat->no_pengajuan.') — Disetujui, laporan belum masuk, tenggat '.$proposalTenggat->tenggat_laporan_kemajuan->format('d-m-Y').'.');
        $this->line('   Login pengaju pemiliknya: '.$pengaju->name.' (nama pengguna '.$pengaju->username.') → dasbor pengaju, kartu Tenggat Laporan Terdekat.');
        $this->line('Hapus sesudah uji: php artisan ehibah:data-uji-bukti --hapus');

        return self::SUCCESS;
    }

    private function hapus(): int
    {
        $proposals = Proposal::whereIn('judul', [self::JUDUL_REVIEW_SELESAI, self::JUDUL_TENGGAT])->get();

        if ($proposals->isEmpty()) {
            $this->info('Tidak ada data uji yang perlu dihapus.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($proposals) {
            // Notifikasi yang menunjuk proposal uji ikut dibersihkan;
            // review dan penugasan reviewer terhapus lewat cascade.
            Notification::whereIn('proposal_id', $proposals->pluck('id'))->delete();
            Proposal::whereIn('id', $proposals->pluck('id'))->delete();
        });

        $this->info('Terhapus '.$proposals->count().' proposal data uji beserta review dan notifikasinya.');

        return self::SUCCESS;
    }

    private function isiNoPengajuan(Proposal $proposal): void
    {
        if (empty($proposal->no_pengajuan)) {
            // Format sama dengan ProposalController::generateNoPengajuan.
            $proposal->update([
                'no_pengajuan' => sprintf('EH-%d-%04d', $proposal->created_at->year, $proposal->id),
            ]);
        }
    }
}
