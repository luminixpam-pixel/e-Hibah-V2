<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Proposal extends Model
{
    use HasFactory;

    protected $table = 'proposals';

    /**
     * Kolom yang boleh diisi massal. PERHATIAN: 'status', 'user_id',
     * 'file_path', 'review_deadline', dan 'biaya' ada di sini karena
     * dipakai kode internal (ProposalController@store/update,
     * assignReviewer, keputusan) — BUKAN karena boleh diisi dari
     * request. store()/update() membangun array datanya secara
     * eksplisit dari field yang diizinkan dan tidak pernah memakai
     * $request->all(), sehingga kiriman status/user_id/file_path dari
     * client tidak berpengaruh (diuji KeamananProposalTest).
     * Jangan tambahkan pemakaian $request->all()/fill() di controller
     * proposal tanpa menghapus field sensitif dari daftar ini dulu.
     */
    protected $fillable = [
        'nama_ketua',
        'anggota',
        'biaya',
        'judul',
        'file_path',
        'status',
        'periode',
        'fakultas_prodi', // Ini akan menyimpan ID dari tabel fakultas
        'user_id',
        'pengusul',
        'review_deadline',
        'putaran_review',
        'file_laporan',
        'keterangan',
        'status_pendanaan',
        'catatan_revisi',
        'laporan_kemajuan',
        'laporan_akhir',
        'file_laporan_akhir',
        'keterangan_akhir',
        'status_laporan',
        'status_laporan_kemajuan',
        'status_laporan_akhir',
        'no_pengajuan',
        'skema_id',
        'periode_id',
        'dana_disetujui',
        // Field pengajuan PkM (Tier 2, Tugas C; DRAF Panduan PkM 2027).
        // Nullable di database; wajibnya hanya saat submit track PkM.
        'jalur_koordinasi',
        'mitra_nama',
        'mitra_kontribusi',
        'surat_mitra_path',
        'sdg',
        'sdg_target',
        'tema_unggulan',
        'target_luaran',
        'mahasiswa_jumlah',
        'mahasiswa_peran',
    ];

    /**
     * Default atribut di level model: status_pendanaan proposal baru
     * selalu 'Proses' (sama dengan default kolom di migrasi
     * create_proposals). Tanpa ini, Proposal::create() yang tidak
     * mengisi kolom tersebut hanya mengandalkan default DB — benar
     * di insert biasa, tetapi rapuh bila ada jalur yang mengisi null
     * eksplisit (kolom ini NOT NULL).
     */
    protected $attributes = [
        'status_pendanaan' => 'Proses',
    ];

    /**
     * 7 tema unggulan roadmap (DRAF Panduan PkM 2027) — validasi
     * `in:` memakai daftar ini persis, jangan diubah ejaannya.
     *
     * @var array<int, string>
     */
    public const TEMA_UNGGULAN = [
        'Precision/Translational & Regenerative Health',
        'Urban Community Health & Disease Prevention',
        'Mental, Spiritual, Family & Inclusive Well-being',
        'AI, Digital Transformation & Smart Society',
        'Sustainable Economy, Islamic Finance & Community Empowerment',
        'Law, Governance, Islamic Ethics & Resilient Institutions',
        'Education, Human Capital & Knowledge Ecosystem',
    ];

    /**
     * Jalur koordinasi usulan PkM (kolom proposals.jalur_koordinasi).
     * 'PPKS' dan 'YARSI TB Care' sama-sama masuk jalur Pusat di
     * skema, tetapi dibedakan di sini karena unit koordinatornya
     * berbeda.
     *
     * @var array<int, string>
     */
    public const JALUR_KOORDINASI = [
        'Fakultas/SPS',
        'PPKS',
        'YARSI TB Care',
    ];

    /**
     * Target luaran yang dituju pengusul (revisi pasca-demo LPPM
     * 7 Des 2026, Batch 1 butir F1; kolom proposals.target_luaran).
     * Nilai yang tersimpan adalah pilihan daunnya (mis. 'Buku ajar'),
     * bukan nama kelompoknya. Validasi `in:` memakai daftar
     * daftarTargetLuaran() persis, jangan diubah ejaannya.
     *
     * @var array<string, array<int, string>>
     */
    public const TARGET_LUARAN = [
        'Buku' => ['Buku ajar', 'Buku referensi'],
        'Jurnal Nasional' => ['Jurnal Nasional (ber-Sinta)'],
        'Jurnal Internasional' => ['Jurnal Internasional (Scopus)'],
    ];

    /**
     * Daftar datar semua pilihan target luaran (untuk validasi
     * `in:` di ProposalController).
     *
     * @return array<int, string>
     */
    public static function daftarTargetLuaran(): array
    {
        return array_merge(...array_values(self::TARGET_LUARAN));
    }

    /**
     * Casting data agar otomatis dikonversi saat diakses
     */
    protected $casts = [
        'review_deadline' => 'datetime',
        'putaran_review' => 'integer',
        'anggota' => 'array', // Mengonversi JSON di database menjadi Array PHP secara otomatis
        'biaya' => 'integer', // Memastikan biaya diproses sebagai angka
        'dana_disetujui' => 'decimal:2',
        'mahasiswa_jumlah' => 'integer',
    ];

    /**
     * Apakah proposal ini memakai skema PkM (kategori skema 'PkM')?
     */
    public function isPkm(): bool
    {
        return $this->skema?->kategori === 'PkM';
    }

    /**
     * Track proposal dari kategori skemanya ('pkm' atau 'penelitian'),
     * memakai sumber kebenaran yang sama dengan batas RAB
     * (Setting::trackDariKategori).
     */
    public function track(): string
    {
        return Setting::trackDariKategori($this->skema?->kategori);
    }

    /**
     * Relasi ke Tabel Fakultas
     * Menghubungkan kolom fakultas_prodi ke id di tabel fakultas
     */
    public function fakultas()
    {
        return $this->belongsTo(Fakultas::class, 'fakultas_prodi');
    }

    /**
     * Relasi ke Pengaju (User)
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Reviewers (Many to Many)
     */
    public function reviewers()
    {
        return $this->belongsToMany(User::class, 'proposal_reviewers', 'proposal_id', 'reviewer_id');
    }

    /**
     * Relasi ke Tabel Reviews (One to Many)
     */
    public function reviews()
    {
        return $this->hasMany(Review::class, 'proposal_id');
    }

    /**
     * Relasi ke Skema hibah yang dipilih saat pengajuan.
     */
    public function skema()
    {
        return $this->belongsTo(Skema::class, 'skema_id');
    }

    /**
     * Relasi ke Periode hibah pengajuan ini.
     */
    public function periode()
    {
        return $this->belongsTo(HibahPeriod::class, 'periode_id');
    }

    /**
     * Relasi ke Item RAB (One to Many).
     */
    public function rabItems()
    {
        return $this->hasMany(RabItem::class, 'proposal_id');
    }

    /**
     * Relasi ke Anggota Tim (One to Many).
     */
    public function members()
    {
        return $this->hasMany(ProposalMember::class, 'proposal_id');
    }

    /**
     * Apakah user ini anggota tim proposal dengan status Diterima?
     * Dipakai otorisasi pasca-hibah (keputusan audit 28 Nov 2026,
     * butir 6): anggota Diterima boleh mengunggah laporan/logbook/
     * luaran; anggota Menunggu/Ditolak tidak. Ketua (user_id
     * proposal) bukan "anggota" di sini — cek isOwner terpisah.
     */
    public function isAnggotaDiterima(int $userId): bool
    {
        return $this->members()
            ->where('user_id', $userId)
            ->where('status_konfirmasi', 'Diterima')
            ->exists();
    }

    /**
     * Apakah identitas pengusul proposal ini wajib disembunyikan dari
     * $user? (G2, Batch 2, anonimitas pengusul dari reviewer — WAJIB
     * per konfirmasi LPPM 8 Des 2026; sebelumnya "dicoba dulu".)
     *
     * Reviewer hanya melihat label netral "Pengusul" — tanpa nama
     * ketua, nama anggota, NIDN/NIDK/NIP, maupun identitas pengguna
     * lain — kecuali untuk proposal miliknya sendiri (ketua =
     * dirinya), yang tetap menampilkan namanya. Peran lain (admin,
     * LPPM, verifikator, dekan, kepala_lppm, pengaju) melihat
     * identitas seperti biasa: verifikator membutuhkannya untuk
     * verifikasi administrasi, dan pengaju hanya melihat proposalnya
     * sendiri / yang diikutinya sebagai anggota.
     */
    public function sembunyikanPengusulDari(?User $user): bool
    {
        if ($user === null || $user->role !== 'reviewer') {
            return false;
        }

        return (int) $this->user_id !== (int) $user->id;
    }

    /**
     * Riwayat versi berkas laporan kemajuan/akhir (One to Many,
     * butir 3: berkas lama disimpan, bukan dihapus).
     */
    public function laporanVersi()
    {
        return $this->hasMany(LaporanVersiBerkas::class, 'proposal_id');
    }

    /**
     * Riwayat verifikasi administrasi (One to Many, Fase 3).
     */
    public function verifications()
    {
        return $this->hasMany(Verification::class, 'proposal_id');
    }

    /**
     * Entri logbook pasca-hibah (One to Many, Fase 5, story 9).
     */
    public function logbooks()
    {
        return $this->hasMany(Logbook::class, 'proposal_id');
    }

    /**
     * Luaran pasca-hibah (One to Many, Fase 5, story 9).
     */
    public function luarans()
    {
        return $this->hasMany(Luaran::class, 'proposal_id');
    }

    /**
     * Temuan Monev + RTL (One to Many, Fase 5, story 10).
     */
    public function monevFindings()
    {
        return $this->hasMany(MonevFinding::class, 'proposal_id');
    }

    /**
     * Penilaian Monev PkM — Monev I / Monev II (One to Many, Tier 2,
     * Tugas C). Hanya ada untuk proposal PkM yang didanai.
     */
    public function monevPenilaians()
    {
        return $this->hasMany(MonevPenilaian::class, 'proposal_id');
    }

    /**
     * Accessor untuk mempermudah pemanggilan format Rupiah di Blade
     * Contoh penggunaan: $proposal->biaya_rupiah
     */
    public function getBiayaRupiahAttribute()
    {
        return 'Rp '.number_format($this->biaya, 0, ',', '.');
    }
}
