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
