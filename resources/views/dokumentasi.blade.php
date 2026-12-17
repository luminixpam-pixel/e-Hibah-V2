@extends('layouts.app')

@section('title', 'Dokumentasi Teknis')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Dokumentasi Teknis E-Hibah</h4>
        <p class="text-muted small mb-0">Ringkasan teknis sistem untuk pengelola dan pengembang. Dokumen lengkap proyek ada di README.md repo.</p>
    </div>

    <h5 class="fw-bold mt-4">Gambaran Sistem</h5>
    <p>
        E-Hibah adalah sistem informasi pengelolaan hibah penelitian dan pengabdian kepada masyarakat
        Universitas YARSI. Sistem mengelola alur pengajuan proposal, verifikasi fakultas, penugasan
        reviewer, penilaian berbobot, penetapan keputusan, sampai pelaporan pasca-hibah (logbook, luaran,
        dan Monev/RTL).
    </p>
    <p>
        Teknologi: Laravel 12, PHP 8.2+, MySQL, Filament 3.3, Jetstream + Fortify + Sanctum, LDAP
        (login dosen memakai akun kampus YARSI), Blade + Tailwind CSS 4 + Vite, Dompdf untuk cetak PDF.
        Antarmuka memakai Blade server-rendered; tidak ada endpoint API baru di luar
        <code>GET /api/notifications</code> yang sudah ada.
    </p>

    <h5 class="fw-bold mt-4">Peran Pengguna (7 Role)</h5>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Role</th>
                <th>Tugas Utama</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>admin</td><td>Administrator TI (pengelola LPPM, bukan Yayasan): kelola pengguna dan peran, kelola reviewer, kelola dokumen dan templat, dan mencatat keputusan akhir pendanaan (Disetujui/Ditolak) berdasarkan keputusan Yayasan yang terjadi di luar sistem.</td></tr>
            <tr><td>pengaju</td><td>Dosen/ketua pengusul: membuat proposal (draft lalu submit), mengundang anggota tim, mengisi logbook, mengunggah luaran dan laporan, mengirim RTL atas temuan Monev.</td></tr>
            <tr><td>reviewer</td><td>Menilai proposal yang ditugaskan dengan rubrik yang dikelola di database (per track: penelitian, khusus, PkM) beserta rekomendasi biaya.</td></tr>
            <tr><td>lppm</td><td>Pengelola LPPM: plotting reviewer (2 reviewer + tenggat), memantau progres review, membuat temuan Monev, menerbitkan pengumuman, mengelola master data.</td></tr>
            <tr><td>dekan</td><td>Pimpinan fakultas: memverifikasi proposal Dikirim dari fakultasnya (Lolos Verifikasi Fakultas dengan pengesahan + pernyataan tanggung jawab, atau Revisi Verifikasi Fakultas beserta alasan); melihat laporan akhir dosen di fakultasnya.</td></tr>
            <tr><td>kepala_lppm</td><td>Kepala LPPM: dasbor analitik ringkasan per status dan per periode, memantau keputusan.</td></tr>
        </tbody>
    </table>
    <p class="small text-muted">
        Peran disimpan di satu kolom <code>users.role</code> dan ditegakkan lewat middleware
        <code>role:&lt;role&gt;</code> di route. Akun tes dibuat oleh <code>AkunRoleSeeder</code>
        (satu akun per role); daftar lengkapnya ada di README.md repo — halaman ini sengaja tidak
        memuat kredensial apa pun.
    </p>

    <h5 class="fw-bold mt-4">Alur Utama</h5>
    <ol>
        <li><strong>Pengajuan</strong> — pengaju memilih skema, mengisi RAB per komponen (total otomatis, divalidasi terhadap plafon skema), menyimpan draft, lalu submit dan menerima nomor pengajuan. Kuota per kategori skema dan status blacklist diperiksa saat submit.</li>
        <li><strong>Verifikasi Fakultas</strong> — Dekan memeriksa proposal yang berstatus Dikirim dari fakultasnya; hasilnya Lolos Verifikasi Fakultas (mengesahkan, wajib centang pernyataan tanggung jawab) atau Revisi Verifikasi Fakultas (alasan wajib). LPPM bisa override. Pengaju dapat mengirim ulang hasil revisi tanpa memakan kuota baru.</li>
        <li><strong>Plotting</strong> — LPPM menugaskan 2 reviewer beserta tenggat pada proposal yang lolos verifikasi fakultas; pencocokan memberi skor berdasarkan bidang keahlian dan fakultas yang sama, serta mengecualikan pengusul dan anggota tim.</li>
        <li><strong>Review</strong> — reviewer menilai dengan rubrik dari database (kriteria + bobot per track, dikelola admin lewat menu Rubrik Penilaian) dan mengisi rekomendasi biaya; LPPM memantau progres (jumlah review masuk dari yang ditugaskan).</li>
        <li><strong>Keputusan</strong> — Kepala LPPM meranking proposal yang selesai direview (Menunggu Keputusan Yayasan, sekaligus mengesahkan). Yayasan tidak punya akun/aktor di sistem dan keputusannya terjadi di luar sistem; admin/LPPM mencatat keputusan akhir itu di sistem: Disetujui / Ditolak. Riwayat keputusan tercatat di activity log.</li>
        <li><strong>Pasca-hibah</strong> — proposal yang Disetujui dilanjutkan dengan logbook, luaran, laporan kemajuan/akhir, dan temuan Monev (Open &rarr; In_Review &rarr; Closed) beserta RTL dan bukti perbaikan.</li>
    </ol>

    <h5 class="fw-bold mt-4">Cara Menjalankan Test</h5>
    <p>Jalankan dari root repo (memakai Pest):</p>
    <pre class="bg-light p-3 rounded"><code>php artisan test --compact
php artisan test --filter=PengajuanProposalTest
php artisan test --filter=VerifikasiDanPlottingTest
php artisan test --filter=LogbookTest
php artisan test --filter=LuaranTest
php artisan test --filter=MonevTest
php artisan test --filter=PengumumanTest
php artisan test --filter=ErrorReportTest
php artisan test --filter=DokumentasiTest</code></pre>
    <p class="small text-muted">
        Test memakai <code>RefreshDatabase</code> dengan SQLite in-memory. Setelah mengubah file PHP,
        jalankan <code>vendor/bin/pint --dirty</code> untuk merapikan format kode.
    </p>

    <h5 class="fw-bold mt-4">Catatan Penting</h5>
    <ul>
        <li><strong>Jangan pakai <code>Auth::id()</code> / <code>auth()-&gt;id()</code> untuk membandingkan ID angka.</strong> Di codebase ini method tersebut mengembalikan username (string), bukan <code>users.id</code>, karena <code>User::getAuthIdentifierName()</code> mengembalikan <code>username</code> (login LDAP). Selalu pakai <code>auth()-&gt;user()-&gt;id</code> untuk cek kepemilikan.</li>
        <li><strong>Data resmi SkemaSeeder dari LPPM (27 Nov 2026).</strong> Plafon tujuh skema: lima skema penelitian mengikuti angka resmi LPPM (Pembinaan Kesehatan Rp15jt, Pembinaan Humaniora Rp10jt, Kompetisi Kesehatan Rp25jt, Kompetisi Humaniora Rp15jt, Khusus Rp50jt); dua skema PkM mengikuti DRAF Panduan PkM 2027 (Fakultas/SPS Rp15jt, Pusat Rp25jt) — masih DRAF, belum final. Kuota per skema masih <code>0</code> ("Belum ditetapkan") karena LPPM belum memberikan angka kuota — jangan dikarang.</li>
        <li><strong>File <code>.env</code> tidak boleh di-commit.</strong> Database SQLite dan file sensitif lain tidak boleh masuk repo.</li>
        <li><strong>Login LDAP.</strong> Akun asli dosen YARSI login lewat LDAP memakai akun kampus; saat login pertama dan belum punya peran, sistem memberi peran <code>pengaju</code> — peran sesuai jabatan diatur admin lewat menu Kelola Pengguna.</li>
        <li><strong>Kuota.</strong> Kuota keikutsertaan per skema belum ditetapkan LPPM (nilai 0 = "Belum ditetapkan"), sehingga pengecekan kuota saat ini dilewati. Bila angka resmi sudah ada, isi kuota lewat menu Master Skema.</li>
    </ul>
</div>
@endsection
