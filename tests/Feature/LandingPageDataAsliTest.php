<?php

use App\Models\AdminDocument;
use App\Models\User;
use Database\Seeders\SkemaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Pastikan test menguji source Blade saat ini, bukan artefak basi:
    // view:clear + opcache_reset (terbukti 30 Nov 2026, saga PKM-1 —
    // compiled view / OPcache CLI bisa mengeksekusi bytecode lama
    // walau file sumber sudah di-compile ulang).
    Artisan::call('view:clear');

    if (function_exists('opcache_reset')) {
        opcache_reset();
    }
});

test('landing menampilkan tujuh skema resmi dari database dengan plafon yang benar dan tanpa kuota', function () {
    (new SkemaSeeder)->run();

    $response = $this->get(route('landing'));

    $response->assertOk();
    $response->assertSee('Kompetisi Kesehatan');
    $response->assertSee('Kompetisi Humaniora');
    $response->assertSee('Pembinaan Kesehatan');
    $response->assertSee('Pembinaan Humaniora');
    $response->assertSee('Khusus');
    // Dua skema PkM (Tugas C, Tier 2) — dari DRAF Panduan PkM 2027.
    $response->assertSee('PkM – Jalur Fakultas/Sekolah Pascasarjana');
    $response->assertSee('PkM – Jalur Pusat (PPKS / YARSI TB Care)');
    $response->assertSee('Pagu maks. Rp25.000.000');
    $response->assertSee('Pagu maks. Rp15.000.000');
    $response->assertSee('Pagu maks. Rp10.000.000');
    $response->assertSee('Pagu maks. Rp50.000.000');
    // Batch 1b: kuota TIDAK ditampilkan di kartu (rapat LPPM
    // 7 Des 2026: kuota per skema tidak ada, tergantung Yayasan).
    $response->assertDontSee('Kuota: Belum ditetapkan');
    $response->assertDontSee('data-scheme-kuota');
    $response->assertSee('Kuota tiap skema ditentukan Yayasan');
    // Batas tim resmi LPPM.
    $response->assertSee('Maks. 3 orang per proposal (2 ketua + 1 anggota, atau sebaliknya).');
    $response->assertSee('1 orang sebagai ketua (tanpa anggota).');
    $response->assertSee('Jumlah anggota tidak dibatasi.');
    // Tidak ada lagi kartu dummy Kategori A/B/C.
    $response->assertDontSee('Hibah Kategori A');
    $response->assertDontSee('Hibah Kategori B');
    $response->assertDontSee('Hibah Kategori C');
});

test('landing menampilkan delapan langkah alur yang sesuai proses sebenarnya', function () {
    $response = $this->get(route('landing'));

    $response->assertOk();
    // Batch 1: label alur mengikuti keputusan rapat LPPM
    // 7 Des 2026 — verifikasi oleh fakultas (bukan "Verifikasi
    // Administrasi"); LPPM hanya merangkum, Yayasan memutuskan
    // (bukan "Keputusan Pendanaan").
    $response->assertSee('Verifikasi Fakultas / Pengesahan Fakultas');
    $response->assertSee('Plotting Reviewer');
    $response->assertSee('Penilaian Reviewer');
    $response->assertSee('Rangkuman Pendanaan');
    $response->assertSee('Laporan Akhir');
    $response->assertSee('Monitoring & Evaluasi');
    $response->assertDontSee('Verifikasi Administrasi');
    $response->assertDontSee('Keputusan Pendanaan');
});

test('landing menampilkan skema PkM tanpa penanda DRAF di kartu (keputusan produk 1 Des 2026)', function () {
    (new SkemaSeeder)->run();

    $response = $this->get(route('landing'));

    $response->assertOk();
    // Penjaga sumber: penanda DRAF dihapus dari kartu skema landing
    // atas permintaan user 1 Des 2026 — keputusan produk berubah
    // (sebelumnya kartu PkM wajib menampilkan penanda DRAF; saga
    // PKM-1 30 Nov 2026). Panduan PkM-nya sendiri tetap berstatus
    // DRAF; yang dihapus hanya tampilannya di kartu landing.
    // Bila penjaga ini gagal, file sumber di working tree belum
    // ter-update (pull belum masuk / edit lokal menimpa).
    $bladeLanding = file_get_contents(resource_path('views/landing/index.blade.php'));
    expect($bladeLanding)->not->toContain('<span class="scheme-badge scheme-badge--draft">DRAF</span>');
    expect($bladeLanding)->not->toContain('scheme-draft-note');
    // Sejak Tugas C (Tier 2) sistem memiliki skema PkM — kartu PkM
    // tampil di landing (pengajuan tetap di-gate track periode),
    // tapi TANPA badge DRAF dan TANPA catatan "masih DRAF".
    $response->assertSee('PkM – Jalur Fakultas/Sekolah Pascasarjana');
    $response->assertSee('PkM – Jalur Pusat (PPKS / YARSI TB Care)');
    $response->assertDontSee('DRAF');
    $response->assertDontSee('masih DRAF, menunggu pengesahan universitas');
    $response->assertDontSee('e-hibah.yarsi.ac.id');
});

test('landing tanpa skema di database menampilkan pesan jujur, bukan kartu dummy', function () {
    $response = $this->get(route('landing'));

    $response->assertOk();
    $response->assertSee('Skema belum tersedia');
    $response->assertDontSee('Hibah Kategori A');
});

test('landing tanpa pengumuman menampilkan empty state dengan ikon info', function () {
    $response = $this->get(route('landing'));

    $response->assertOk();
    $response->assertSee('Belum ada pengumuman.');
    $response->assertSee('Saat ini belum ada pengumuman hibah yang');
    // Ikon "i" di dalam lingkaran (SVG inline) di atas teks empty state.
    $response->assertSee('announcement-empty-icon');
});

test('landing menampilkan pemicu popup detail skema di tiap kartu', function () {
    (new SkemaSeeder)->run();

    $response = $this->get(route('landing'));

    $response->assertOk();
    // Satu modal bersama untuk semua kartu skema.
    $response->assertSee('scheme-detail-modal');
    // Kartu bisa diklik dan memberi petunjuk detail.
    $response->assertSee('data-scheme-label');
    $response->assertSee('scheme-card--kompetisi');
    $response->assertSee('Lihat Detail');
    // Konten detail yang ditampilkan modal (statis di markup).
    $response->assertSee('Persyaratan tiap skema belum ditetapkan');
    $response->assertSee('angka resmi LPPM Universitas YARSI (27 November 2026)');
    $response->assertSee('Ajukan Proposal');
});

test('popup detail skema tampil di atas navbar', function () {
    $response = $this->get(route('landing'));

    $response->assertOk();

    // CSS inline di halaman yang ter-render: overlay modal harus punya
    // z-index lebih besar dari navbar sticky agar bagian atas panel
    // (badge kategori + tombol tutup) tidak tertutup navbar.
    $html = $response->getContent();

    preg_match('/\.navbar\s*\{[^}]*z-index:\s*(\d+)/', $html, $navbar);
    preg_match('/\.scheme-modal\s*\{[^}]*z-index:\s*(\d+)/', $html, $modal);

    expect($navbar[1] ?? null)->not->toBeNull();
    expect($modal[1] ?? null)->not->toBeNull();
    expect((int) $modal[1])->toBeGreaterThan((int) $navbar[1]);
});

test('landing menampilkan tombol Unduh Panduan untuk dokumen visible dan menyembunyikan yang non-visible', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $visible = AdminDocument::create([
        'judul' => 'Panduan Penelitian Edisi II',
        'file_path' => 'admin_docs/panduan-penelitian.pdf',
        'uploaded_by' => $admin->id,
        'is_visible' => true,
    ]);
    AdminDocument::create([
        'judul' => 'Draf Internal Disembunyikan',
        'file_path' => 'admin_docs/draf-internal.pdf',
        'uploaded_by' => $admin->id,
        'is_visible' => false,
    ]);

    $response = $this->get(route('landing'));

    $response->assertOk();
    $response->assertSee('Unduh Panduan Hibah');
    $response->assertSee('Panduan Penelitian Edisi II');
    $response->assertSee(route('dokumen.download', $visible->id));
    // Tanggal unggah sengaja tidak ditampilkan di kartu landing.
    $response->assertDontSee('Diunggah');
    $response->assertDontSee('Draf Internal Disembunyikan');
});

test('landing menyembunyikan seksi panduan bila belum ada dokumen visible', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    AdminDocument::create([
        'judul' => 'Draf Internal Disembunyikan',
        'file_path' => 'admin_docs/draf-internal.pdf',
        'uploaded_by' => $admin->id,
        'is_visible' => false,
    ]);

    $response = $this->get(route('landing'));

    $response->assertOk();
    $response->assertDontSee('Unduh Panduan Hibah');
    $response->assertDontSee('Draf Internal Disembunyikan');
});

test('guest bisa mengunduh dokumen panduan yang visible dan ditolak untuk yang non-visible', function () {
    Storage::fake('public');
    Storage::disk('public')->put('admin_docs/panduan-penelitian.pdf', 'isi-pdf-palsu');

    $admin = User::factory()->create(['role' => 'admin']);

    $visible = AdminDocument::create([
        'judul' => 'Panduan Penelitian Edisi II',
        'file_path' => 'admin_docs/panduan-penelitian.pdf',
        'uploaded_by' => $admin->id,
        'is_visible' => true,
    ]);
    $hidden = AdminDocument::create([
        'judul' => 'Draf Internal Disembunyikan',
        'file_path' => 'admin_docs/panduan-penelitian.pdf',
        'uploaded_by' => $admin->id,
        'is_visible' => false,
    ]);

    // Guest (tanpa login) — route unduh bersifat publik.
    $this->get(route('dokumen.download', $visible->id))->assertDownload('Panduan Penelitian Edisi II.pdf');
    $this->get(route('dokumen.download', $hidden->id))->assertForbidden();
});
