<?php

// Perbaikan pesan unggah (6 Des 2026): dua temuan uji browser —
// (1) label form buat proposal menyebut "Maksimal 10 MB" padahal batas
// PHP 8 MB; (2) berkas >8 MB gagal di tingkat PHP (UPLOAD_ERR_INI_SIZE)
// sebelum validasi aplikasi berjalan, sehingga tampil pesan Inggris
// "The file failed to upload." tanpa menyebut batas. Perbaikan: label
// jadi "Maksimal 8 MB" + cek UPLOAD_ERR_INI_SIZE di ProposalController
// dan LuaranController sebelum validate() dengan pesan Bahasa Indonesia
// yang menyebut batas field itu. Helper berprefix ppu* agar tidak
// bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Luaran;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function ppuUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function ppuSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function ppuPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function ppuFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function ppuProposalDisetujui(User $user, Skema $skema, array $attrs = []): Proposal
{
    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal disetujui',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => ppuFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 1000000,
    ], $attrs));
}

/**
 * RAB penelitian yang tepat di batas (total Rp10jt): Honorarium 20%,
 * ATK 55%, Perjalanan Dinas 15%, Publikasi 10%.
 */
function ppuRabPatuh(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'ATK', 'jumlah' => 5500000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
    ];
}

function ppuPayloadSubmit(Skema $skema, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pengembangan Sistem E-Hibah',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => ppuFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => ppuRabPatuh(),
        'anggota' => [],
    ], $override);
}

/**
 * Simulasikan kegagalan unggah tingkat PHP (UPLOAD_ERR_INI_SIZE):
 * berkas melewati upload_max_filesize. UploadedFile::fake()->create()
 * biasa TIDAK bisa dipakai untuk ini — berkasnya valid sehingga yang
 * terpicu aturan max aplikasi, bukan jalur INI_SIZE.
 */
function ppuFileIniSize(string $nama, string $mime): UploadedFile
{
    $asli = UploadedFile::fake()->create($nama, 100, $mime);

    return new UploadedFile($asli->getPathname(), $nama, $mime, UPLOAD_ERR_INI_SIZE, true);
}

test('ppu: form buat proposal menampilkan Maksimal 8 MB dan tidak ada Maksimal 10 MB', function () {
    $pengaju = ppuUser('pengaju');
    ppuPeriodeAktif();

    $this->actingAs($pengaju)->get(route('proposal.create'))
        ->assertOk()
        ->assertSee('Maksimal 8 MB')
        ->assertDontSee('Maksimal 10 MB');
});

test('ppu: luaran Video yang gagal di tingkat PHP → Ukuran file maksimal 8 MB.', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $proposal = ppuProposalDisetujui($pengaju, ppuSkema());

    $this->actingAs($pengaju)->from(route('luaran.show', $proposal))
        ->post(route('luaran.store', $proposal), [
            'jenis' => 'Video',
            'judul' => 'Video dokumentasi penelitian.',
            'status' => 'Draft',
            'file' => ppuFileIniSize('video.mp4', 'video/mp4'),
        ])
        ->assertRedirect(route('luaran.show', $proposal))
        ->assertSessionHasErrors(['file' => 'Ukuran file maksimal 8 MB.']);

    $this->assertDatabaseCount('luarans', 0);
});

test('ppu: luaran PDF yang gagal di tingkat PHP → Ukuran file maksimal 2 MB.', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $proposal = ppuProposalDisetujui($pengaju, ppuSkema());

    $this->actingAs($pengaju)->from(route('luaran.show', $proposal))
        ->post(route('luaran.store', $proposal), [
            'jenis' => 'Jurnal',
            'judul' => 'Artikel jurnal hasil penelitian.',
            'status' => 'Draft',
            'file' => ppuFileIniSize('artikel.pdf', 'application/pdf'),
        ])
        ->assertRedirect(route('luaran.show', $proposal))
        ->assertSessionHasErrors(['file' => 'Ukuran file maksimal 2 MB.']);

    $this->assertDatabaseCount('luarans', 0);
});

test('ppu: dokumen proposal yang gagal di tingkat PHP → Ukuran file maksimal 8 MB.', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $skema = ppuSkema();
    ppuPeriodeAktif();

    $this->actingAs($pengaju)->from(route('proposal.create'))
        ->post(route('proposal.store'), ppuPayloadSubmit($skema, [
            'file' => ppuFileIniSize('proposal.pdf', 'application/pdf'),
        ]))
        ->assertRedirect(route('proposal.create'))
        ->assertSessionHasErrors(['file' => 'Ukuran file maksimal 8 MB.']);

    expect(Proposal::where('judul', 'Pengembangan Sistem E-Hibah')->exists())->toBeFalse();
});

test('ppu: ubah luaran Video yang gagal di tingkat PHP → Ukuran file maksimal 8 MB.', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $proposal = ppuProposalDisetujui($pengaju, ppuSkema());
    $luaran = Luaran::create([
        'proposal_id' => $proposal->id,
        'jenis' => 'Video',
        'judul' => 'Video lama.',
        'status' => 'Draft',
    ]);

    $this->actingAs($pengaju)->from(route('luaran.edit', $luaran))
        ->put(route('luaran.update', $luaran), [
            'jenis' => 'Video',
            'judul' => 'Video lama.',
            'status' => 'Draft',
            'file' => ppuFileIniSize('video-baru.mp4', 'video/mp4'),
        ])
        ->assertRedirect(route('luaran.edit', $luaran))
        ->assertSessionHasErrors(['file' => 'Ukuran file maksimal 8 MB.']);
});

test('ppu: kontrol — luaran PDF 3 MB tetap ditolak aturan max dengan pesan yang sama', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $proposal = ppuProposalDisetujui($pengaju, ppuSkema());

    // Berkas valid 3 MB: lolos tingkat PHP, gagal aturan max 2 MB.
    $this->actingAs($pengaju)->from(route('luaran.show', $proposal))
        ->post(route('luaran.store', $proposal), [
            'jenis' => 'Jurnal',
            'judul' => 'Artikel jurnal hasil penelitian.',
            'status' => 'Draft',
            'file' => UploadedFile::fake()->create('artikel.pdf', 3000, 'application/pdf'),
        ])
        ->assertRedirect(route('luaran.show', $proposal))
        ->assertSessionHasErrors(['file' => 'Ukuran file maksimal 2 MB.']);

    $this->assertDatabaseCount('luarans', 0);
});

test('ppu: kontrol — luaran Video 9 MB tetap ditolak aturan max dengan pesan videonya', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $proposal = ppuProposalDisetujui($pengaju, ppuSkema());

    // Berkas valid 9 MB: lolos tingkat PHP (fake), gagal aturan max 8 MB.
    // Pesan ini berbeda dari jalur INI_SIZE — ada kata "video"-nya.
    $this->actingAs($pengaju)->from(route('luaran.show', $proposal))
        ->post(route('luaran.store', $proposal), [
            'jenis' => 'Video',
            'judul' => 'Video dokumentasi penelitian.',
            'status' => 'Draft',
            'file' => UploadedFile::fake()->create('video.mp4', 9000, 'video/mp4'),
        ])
        ->assertRedirect(route('luaran.show', $proposal))
        ->assertSessionHasErrors(['file' => 'Ukuran file video maksimal 8 MB.']);

    $this->assertDatabaseCount('luarans', 0);
});

// ---------------------------------------------------------------------------
// Lanjutan (6 Des 2026): label "maks 100 MB" yang menyesatkan.
// Surat mitra PkM (form buat/edit proposal) dan view upload lama menyebut
// "100 MB" padahal batas efektif tetap PHP 8 MB. Perbaikan: label jadi
// "Maksimal 8 MB" + aturan max:102400 diketatkan jadi max:8192 untuk
// 'file' dan 'surat_mitra' (beserta pesan max dan gate simpan-awal),
// dan cekBatasUnggahPhp() diperluas ke 'surat_mitra'. Pengetatan aman:
// tidak ada tes yang mengunggah berkas fake >8 MB ke kedua field itu
// (semua fake 100 KB — kecuali video luaran 9 MB yang tidak terkait
// controller ini).
// ---------------------------------------------------------------------------

function ppuSkemaPkm(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'PkM',
        'bidang' => null,
        'jalur' => Skema::JALUR_FAKULTAS,
        'plafon' => 15000000,
        'kuota' => 0,
        'deskripsi' => 'Skema PkM Jalur Fakultas/Sekolah Pascasarjana.',
        'syarat' => 'Mitra wajib.',
    ], $attrs));
}

function ppuPeriodePkm(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode PkM 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
        'track' => 'pkm',
    ]);
}

/**
 * RAB PkM yang tepat di batas (total Rp10jt): honor 25% (Honorarium
 * 20% + Upah dan Jasa 5%), teknologi 35%, pelatihan 20%,
 * perjalanan 15%, lainnya 5%.
 */
function ppuRabPkmPatuh(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Upah dan Jasa', 'jumlah' => 500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3500000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Biaya Lainnya', 'jumlah' => 500000, 'keterangan' => ''],
    ];
}

function ppuFieldPkmLengkap(array $override = []): array
{
    return array_merge([
        'jalur_koordinasi' => 'Fakultas/SPS',
        'mitra_nama' => 'Puskesmas Kelurahan Sukamaju',
        'mitra_kontribusi' => 'Menyediakan tempat kegiatan dan mendata warga sasaran.',
        'surat_mitra' => UploadedFile::fake()->create('surat-mitra.pdf', 100, 'application/pdf'),
        'sdg' => 'SDG 3 – Kehidupan Sehat dan Sejahtera',
        'sdg_target' => 'Target 3.4',
        'tema_unggulan' => 'Urban Community Health & Disease Prevention',
        'mahasiswa_jumlah' => 3,
        'mahasiswa_peran' => 'Survei baseline, pendampingan warga, dan pengolahan data.',
    ], $override);
}

function ppuPayloadPkmSubmit(Skema $skema, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pemberdayaan Kader Posyandu Digital',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => ppuFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => ppuRabPkmPatuh(),
        'anggota' => [],
    ], ppuFieldPkmLengkap(), $override);
}

test('ppu: form buat proposal menampilkan label surat mitra Maksimal 8 MB dan tidak ada 100 MB', function () {
    $pengaju = ppuUser('pengaju');
    ppuPeriodeAktif();

    $this->actingAs($pengaju)->get(route('proposal.create'))
        ->assertOk()
        ->assertSee('Format PDF/DOC/DOCX, maks 8 MB.')
        ->assertDontSee('100 MB');
});

test('ppu: form edit proposal menampilkan label surat mitra Maksimal 8 MB dan tidak ada 100 MB', function () {
    $pengaju = ppuUser('pengaju');
    $skema = ppuSkemaPkm();
    ppuPeriodePkm();
    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Draf PkM uji label.',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => ppuFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Draft',
        'status_pendanaan' => 'Proses',
        'biaya' => 10000000,
    ]);

    $this->actingAs($pengaju)->get(route('proposal.edit', $proposal))
        ->assertOk()
        ->assertSee('Format PDF/DOC/DOCX, maks 8 MB.')
        ->assertDontSee('100 MB');
});

test('ppu: surat mitra 9 MB (aturan max) ditolak dengan pesan 8 MB', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $skema = ppuSkemaPkm();
    ppuPeriodePkm();

    $this->actingAs($pengaju)->from(route('proposal.create'))
        ->post(route('proposal.store'), ppuPayloadPkmSubmit($skema, [
            'surat_mitra' => UploadedFile::fake()->create('surat-mitra.pdf', 9000, 'application/pdf'),
        ]))
        ->assertRedirect(route('proposal.create'))
        ->assertSessionHasErrors(['surat_mitra' => 'Ukuran surat kesediaan mitra maksimal 8 MB.']);

    expect(Proposal::where('judul', 'Pemberdayaan Kader Posyandu Digital')->exists())->toBeFalse();
});

test('ppu: surat mitra yang gagal di tingkat PHP → Ukuran surat kesediaan mitra maksimal 8 MB.', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $skema = ppuSkemaPkm();
    ppuPeriodePkm();

    $this->actingAs($pengaju)->from(route('proposal.create'))
        ->post(route('proposal.store'), ppuPayloadPkmSubmit($skema, [
            'surat_mitra' => ppuFileIniSize('surat-mitra.pdf', 'application/pdf'),
        ]))
        ->assertRedirect(route('proposal.create'))
        ->assertSessionHasErrors(['surat_mitra' => 'Ukuran surat kesediaan mitra maksimal 8 MB.']);

    expect(Proposal::where('judul', 'Pemberdayaan Kader Posyandu Digital')->exists())->toBeFalse();
});

test('ppu: dokumen proposal 9 MB (aturan max) ditolak dengan pesan 8 MB', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $skema = ppuSkema();
    ppuPeriodeAktif();

    $this->actingAs($pengaju)->from(route('proposal.create'))
        ->post(route('proposal.store'), ppuPayloadSubmit($skema, [
            'file' => UploadedFile::fake()->create('proposal.pdf', 9000, 'application/pdf'),
        ]))
        ->assertRedirect(route('proposal.create'))
        ->assertSessionHasErrors(['file' => 'Ukuran file proposal maksimal 8 MB.']);

    expect(Proposal::where('judul', 'Pengembangan Sistem E-Hibah')->exists())->toBeFalse();
});

test('ppu: kontrol — submit PkM dengan surat mitra kecil tetap berhasil', function () {
    Storage::fake('public');
    $pengaju = ppuUser('pengaju');
    $skema = ppuSkemaPkm();
    ppuPeriodePkm();

    $this->actingAs($pengaju)->from(route('proposal.create'))
        ->post(route('proposal.store'), ppuPayloadPkmSubmit($skema))
        ->assertSessionHasNoErrors();

    expect(Proposal::where('judul', 'Pemberdayaan Kader Posyandu Digital')->exists())->toBeTrue();
});

test('ppu: view upload lama tidak lagi menyebut 100 MB', function () {
    // View ini yatim — tidak ada rute yang me-render-nya, dan tombol
    // Batal-nya merujuk route('monitoring.data') yang sudah dihapus
    // (grup '/monitoring' dihapus) — jadi asersi dilakukan pada isi
    // file, bukan lewat HTTP.
    $isi = file_get_contents(resource_path('views/upload.blade.php'));

    expect($isi)->toContain('8 MB')->not->toContain('100 MB');
});
