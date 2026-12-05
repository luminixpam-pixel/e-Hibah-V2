<?php

// Tombol Hapus di /admin/dokumen (temuan B4 uji manual #22 Fase B):
// route DELETE admin.dokumen.destroy + AdminDocumentController::
// destroy() sudah ada, hanya tombol di blade yang hilang — dokumen
// [TES] yang disembunyikan (DOC-5) tidak bisa dihapus dari halaman.
// Perbaikan: tambah form hapus dengan modal konfirmasi
// (data-ehibah-confirm, mengikuti pola indeks skema). Aturan "jangan
// hapus DOC-2/DOC-4" adalah aturan data tes, bukan larangan fitur.

use App\Models\AdminDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function u22dhAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function u22dhDokumen(array $override = []): AdminDocument
{
    return AdminDocument::create(array_merge([
        'judul' => 'Dokumen [TES] Sembunyi',
        'file_path' => 'dokumen/tes.pdf',
        'uploaded_by' => 'admin',
        'is_visible' => false,
    ], $override));
}

test('dokumen admin: tombol Hapus tampil di halaman daftar', function () {
    $doc = u22dhDokumen();

    $response = $this->actingAs(u22dhAdmin())->get(route('admin.dokumen.index'));

    $response->assertOk();
    $response->assertSee('Hapus');
    $response->assertSee(route('admin.dokumen.destroy', $doc->id));
});

test('dokumen admin: hapus dokumen lewat DELETE', function () {
    Storage::fake('public');
    $doc = u22dhDokumen();

    $response = $this->actingAs(u22dhAdmin())->delete(route('admin.dokumen.destroy', $doc->id));

    $response->assertRedirect();
    $response->assertSessionHas('success', 'Dokumen berhasil dihapus.');
    $this->assertDatabaseMissing('admin_documents', ['id' => $doc->id]);
});

test('dokumen admin: non-admin tidak bisa hapus', function () {
    $doc = u22dhDokumen();
    $pengaju = User::factory()->create(['role' => 'pengaju']);

    $response = $this->actingAs($pengaju)->delete(route('admin.dokumen.destroy', $doc->id));

    $response->assertForbidden();
    $this->assertDatabaseHas('admin_documents', ['id' => $doc->id]);
});
