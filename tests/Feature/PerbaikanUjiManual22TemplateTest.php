<?php

// Halaman kelola template admin (temuan B3 uji manual #22 Fase B):
// sebelumnya tidak ada route GET, method index, blade, maupun entri
// sidebar — GET /admin/template/upload 405 (route POST-only) dan GET
// /admin/template 404 — padahal dokumen uji Bagian 3 mengasumsikan
// admin bisa membuka halaman template untuk unggah/preview/unduh/
// hapus. Perbaikan: tambah GET /admin/template + alias GET
// /admin/template/upload, TemplateController::index(), blade
// admin/template/index.blade.php, dan entri sidebar "Template
// Laporan". Store/destroy/download/preview sudah ada sebelumnya.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function u22tpAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

test('template admin: halaman bisa dibuka admin dan memuat form unggah', function () {
    $response = $this->actingAs(u22tpAdmin())->get(route('admin.template.index'));

    $response->assertOk();
    $response->assertSee('Template Laporan');
    $response->assertSee('Template Dokumen');
    $response->assertSee('file_template');
    $response->assertSee('laporan_kemajuan');
    $response->assertSee('laporan_akhir');
    $response->assertSee('proposal_penelitian');
    $response->assertSee('proposal_pkm');
});

test('template admin: GET /admin/template/upload tidak lagi 405', function () {
    $response = $this->actingAs(u22tpAdmin())->get('/admin/template/upload');

    $response->assertOk();
});

test('template admin: non-admin ditolak', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);

    $response = $this->actingAs($pengaju)->get(route('admin.template.index'));

    $response->assertForbidden();
});

test('template admin: unggah template berhasil dan tampil di daftar', function () {
    Storage::fake('public');

    $response = $this->actingAs(u22tpAdmin())->post(route('admin.template.upload'), [
        'jenis' => 'laporan_kemajuan',
        'file_template' => UploadedFile::fake()->create('template-kemajuan.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('templates', ['jenis' => 'laporan_kemajuan', 'nama_template' => 'template-kemajuan.docx']);

    $this->actingAs(u22tpAdmin())->get(route('admin.template.index'))
        ->assertOk()
        ->assertSee('template-kemajuan.docx')
        ->assertSee('Laporan Kemajuan');
});

test('template admin: hapus template dari halaman daftar', function () {
    Storage::fake('public');
    $template = Template::create([
        'nama_template' => 'template-lama.docx',
        'file_path' => 'templates/lama.docx',
        'jenis' => 'laporan_akhir',
    ]);

    $response = $this->actingAs(u22tpAdmin())->delete(route('admin.template.destroy', $template->id));

    $response->assertRedirect();
    $this->assertDatabaseMissing('templates', ['id' => $template->id]);
});

// Jenis template proposal (8 Des 2026): admin bisa mengunggah
// template proposal penelitian dan proposal PkM lewat /admin/template.

test('template admin: unggah template proposal penelitian berhasil dan tampil di daftar', function () {
    Storage::fake('public');

    $response = $this->actingAs(u22tpAdmin())->post(route('admin.template.upload'), [
        'jenis' => 'proposal_penelitian',
        'file_template' => UploadedFile::fake()->create('template-proposal-penelitian.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('templates', ['jenis' => 'proposal_penelitian', 'nama_template' => 'template-proposal-penelitian.docx']);

    $this->actingAs(u22tpAdmin())->get(route('admin.template.index'))
        ->assertOk()
        ->assertSee('template-proposal-penelitian.docx')
        ->assertSee('Proposal Penelitian');
});

test('template admin: unggah template proposal pkm berhasil dan tampil di daftar', function () {
    Storage::fake('public');

    $response = $this->actingAs(u22tpAdmin())->post(route('admin.template.upload'), [
        'jenis' => 'proposal_pkm',
        'file_template' => UploadedFile::fake()->create('template-proposal-pkm.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('templates', ['jenis' => 'proposal_pkm', 'nama_template' => 'template-proposal-pkm.docx']);

    $this->actingAs(u22tpAdmin())->get(route('admin.template.index'))
        ->assertOk()
        ->assertSee('template-proposal-pkm.docx')
        ->assertSee('Proposal PkM');
});

test('template admin: jenis di luar daftar ditolak', function () {
    Storage::fake('public');

    $response = $this->actingAs(u22tpAdmin())->post(route('admin.template.upload'), [
        'jenis' => 'proposal',
        'file_template' => UploadedFile::fake()->create('template-proposal.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ]);

    $response->assertSessionHasErrors('jenis');
    $this->assertDatabaseMissing('templates', ['jenis' => 'proposal']);
});

test('template admin: non-admin tidak bisa mengunggah template', function () {
    Storage::fake('public');
    $pengaju = User::factory()->create(['role' => 'pengaju']);

    $response = $this->actingAs($pengaju)->post(route('admin.template.upload'), [
        'jenis' => 'proposal_pkm',
        'file_template' => UploadedFile::fake()->create('template-proposal-pkm.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ]);

    $response->assertForbidden();
    $this->assertDatabaseMissing('templates', ['jenis' => 'proposal_pkm']);
});

// Tautan template proposal di form buat/edit (8 Des 2026): tampil
// sesuai track skema terpilih — penelitian -> Template Proposal
// Penelitian saja, pkm -> Template Proposal PkM saja; bila belum ada
// skema dipilih, kedua tautan tampil (pengaju bisa mengunduh template
// dulu sebelum memilih skema). Nama tampil pendek, bukan nama file.
// Jumlah RAB readonly (otomatis volume x harga satuan, abu-abu).

function u22tplPengaju(): User
{
    return User::factory()->create(['role' => 'pengaju']);
}

function u22tplPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
        'track' => 'semua',
    ]);
}

function u22tplSkemaPenelitian(): Skema
{
    return Skema::create([
        'kategori' => 'Pembinaan',
        'bidang' => 'Kesehatan',
        'plafon' => 15000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ]);
}

function u22tplSkemaPkm(): Skema
{
    return Skema::create([
        'kategori' => 'PkM',
        'bidang' => null,
        'jalur' => Skema::JALUR_FAKULTAS,
        'plafon' => 15000000,
        'kuota' => 0,
        'deskripsi' => 'Skema PkM Jalur Fakultas.',
        'syarat' => 'Mitra wajib.',
    ]);
}

function u22tplFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function u22tplDraft(User $user, Skema $skema): Proposal
{
    return Proposal::create([
        'user_id' => $user->id,
        'judul' => 'Proposal draft tautan template',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => u22tplFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Draft',
        'biaya' => 10000000,
        'file_path' => 'proposal_files/lama.pdf',
    ]);
}

function u22tplTemplate(string $jenis, string $nama): Template
{
    return Template::create([
        'nama_template' => $nama,
        'file_path' => 'templates/'.$nama,
        'jenis' => $jenis,
    ]);
}

test('template proposal: form buat menampilkan kedua tautan saat belum ada skema dipilih', function () {
    u22tplPeriodeAktif();
    $user = u22tplPengaju();
    u22tplSkemaPenelitian();
    u22tplSkemaPkm();
    $tPenelitian = u22tplTemplate('proposal_penelitian', 'template-penelitian.docx');
    $tPkm = u22tplTemplate('proposal_pkm', 'template-pkm.docx');

    $response = $this->actingAs($user)->get(route('proposal.create'));

    $response->assertOk();
    // Pemetaan skema -> track ter-render di option skema.
    $response->assertSee('data-track="penelitian"', false);
    $response->assertSee('data-track="pkm"', false);
    // Kedua tautan tampil dengan nama pendek + href download benar.
    $response->assertSee('Template Proposal Penelitian');
    $response->assertSee('Template Proposal PkM');
    $response->assertSee(route('template.download', $tPenelitian->id));
    $response->assertSee(route('template.download', $tPkm->id));
    // Belum ada skema dipilih: tidak ada yang disembunyikan.
    $response->assertSee('<div id="tautanTemplatePenelitian">', false);
    $response->assertSee('<div id="tautanTemplatePkm">', false);
    $response->assertDontSee('<div id="tautanTemplatePenelitian" class="d-none">', false);
    $response->assertDontSee('<div id="tautanTemplatePkm" class="d-none">', false);
    // Jumlah RAB readonly: baris server + baris template JS.
    expect(substr_count($response->getContent(), 'type="number" readonly'))->toBe(2);
});

test('template proposal: form edit draft penelitian hanya menampilkan tautan penelitian', function () {
    u22tplPeriodeAktif();
    $user = u22tplPengaju();
    $skema = u22tplSkemaPenelitian();
    u22tplSkemaPkm();
    $draft = u22tplDraft($user, $skema);
    $tPenelitian = u22tplTemplate('proposal_penelitian', 'template-penelitian.docx');
    $tPkm = u22tplTemplate('proposal_pkm', 'template-pkm.docx');

    $response = $this->actingAs($user)->get(route('proposal.edit', $draft->id));

    $response->assertOk();
    $response->assertSee('Template Proposal Penelitian');
    $response->assertSee(route('template.download', $tPenelitian->id));
    $response->assertSee(route('template.download', $tPkm->id));
    // Penelitian tampil, PkM disembunyikan (d-none) — tautan PkM tetap
    // ada di DOM supaya JS bisa menampilkannya bila skema diganti.
    $response->assertSee('<div id="tautanTemplatePenelitian">', false);
    $response->assertSee('<div id="tautanTemplatePkm" class="d-none">', false);
    $response->assertDontSee('<div id="tautanTemplatePenelitian" class="d-none">', false);
    $response->assertDontSee('<div id="tautanTemplatePkm">', false);
    expect(substr_count($response->getContent(), 'type="number" readonly'))->toBe(2);
});

test('template proposal: form edit draft pkm hanya menampilkan tautan pkm', function () {
    u22tplPeriodeAktif();
    $user = u22tplPengaju();
    u22tplSkemaPenelitian();
    $skemaPkm = u22tplSkemaPkm();
    $draft = u22tplDraft($user, $skemaPkm);
    $tPenelitian = u22tplTemplate('proposal_penelitian', 'template-penelitian.docx');
    $tPkm = u22tplTemplate('proposal_pkm', 'template-pkm.docx');

    $response = $this->actingAs($user)->get(route('proposal.edit', $draft->id));

    $response->assertOk();
    $response->assertSee('Template Proposal PkM');
    $response->assertSee(route('template.download', $tPenelitian->id));
    $response->assertSee(route('template.download', $tPkm->id));
    $response->assertSee('<div id="tautanTemplatePkm">', false);
    $response->assertSee('<div id="tautanTemplatePenelitian" class="d-none">', false);
    $response->assertDontSee('<div id="tautanTemplatePkm" class="d-none">', false);
    $response->assertDontSee('<div id="tautanTemplatePenelitian">', false);
    expect(substr_count($response->getContent(), 'type="number" readonly'))->toBe(2);
});

test('template proposal: tautan tidak tampil bila template belum diunggah', function () {
    u22tplPeriodeAktif();
    $user = u22tplPengaju();
    $skema = u22tplSkemaPenelitian();
    $draft = u22tplDraft($user, $skema);

    $this->actingAs($user)->get(route('proposal.create'))
        ->assertOk()
        ->assertDontSee('Template Proposal Penelitian')
        ->assertDontSee('Template Proposal PkM')
        ->assertDontSee('<div id="tautanTemplatePenelitian"', false)
        ->assertDontSee('<div id="tautanTemplatePkm"', false);

    $this->actingAs($user)->get(route('proposal.edit', $draft->id))
        ->assertOk()
        ->assertDontSee('Template Proposal Penelitian')
        ->assertDontSee('Template Proposal PkM')
        ->assertDontSee('<div id="tautanTemplatePenelitian"', false)
        ->assertDontSee('<div id="tautanTemplatePkm"', false);
});
