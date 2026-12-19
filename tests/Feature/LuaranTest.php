<?php

use App\Models\Fakultas;
use App\Models\Luaran;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function f5luarBuatUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function f5luarBuatPengaju(array $attrs = []): User
{
    return f5luarBuatUser('pengaju', $attrs);
}

function f5luarBuatSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function f5luarBuatProposalDisetujui(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal disetujui',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 1000000,
    ], $attrs));
}

function f5luarBuatLuaran(Proposal $proposal, array $attrs = []): Luaran
{
    return Luaran::create(array_merge([
        'proposal_id' => $proposal->id,
        'jenis' => 'Jurnal',
        'judul' => 'Artikel jurnal hasil penelitian.',
        'status' => 'Draft',
    ], $attrs));
}

test('pemilik melihat daftar luaran proposal disetujui di index dan show', function () {
    $pengaju = f5luarBuatPengaju(['name' => 'Dr. Andi']);
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());
    f5luarBuatLuaran($proposal, ['judul' => 'Artikel jurnal hasil penelitian.']);

    $this->actingAs($pengaju)->get(route('luaran.index'))
        ->assertOk()
        ->assertSee('Proposal disetujui')
        ->assertSee('1 luaran');

    $this->actingAs($pengaju)->get(route('luaran.show', $proposal))
        ->assertOk()
        ->assertSee('Artikel jurnal hasil penelitian.')
        ->assertSee('Jurnal');
});

test('pemilik bisa tambah luaran', function () {
    Storage::fake('public');
    $pengaju = f5luarBuatPengaju();
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());

    $response = $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'HKI',
        'judul' => 'Hak cipta aplikasi E-Hibah.',
        'status' => 'Granted',
        // Sejak audit keamanan, luaran berstatus Published/Granted wajib
        // melampirkan file bukti — tanpa file, store menolak dengan
        // "Luaran berstatus Granted wajib melampirkan file bukti."
        'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ]);

    $response->assertRedirect(route('luaran.show', $proposal));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('luarans', [
        'proposal_id' => $proposal->id,
        'jenis' => 'HKI',
        'judul' => 'Hak cipta aplikasi E-Hibah.',
        'status' => 'Granted',
    ]);
});

test('pengaju bukan pemilik ditolak 403 saat lihat dan tambah luaran', function () {
    $pengaju = f5luarBuatPengaju();
    $orangLain = f5luarBuatPengaju(['name' => 'Citra Lestari']);
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());

    $this->actingAs($orangLain)->get(route('luaran.show', $proposal))->assertForbidden();
    $this->actingAs($orangLain)->post(route('luaran.store', $proposal), [
        'jenis' => 'Buku',
        'judul' => 'Menyusup.',
        'status' => 'Draft',
    ])->assertForbidden();

    $this->assertDatabaseCount('luarans', 0);
});

test('reviewer dan verifikator ditolak 403 di luaran', function () {
    $pengaju = f5luarBuatPengaju();
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());
    f5luarBuatLuaran($proposal);

    $reviewer = f5luarBuatUser('reviewer');
    $this->actingAs($reviewer)->get(route('luaran.index'))->assertForbidden();
    $this->actingAs($reviewer)->get(route('luaran.show', $proposal))->assertForbidden();

    $verifikator = f5luarBuatUser('verifikator');
    $this->actingAs($verifikator)->get(route('luaran.index'))->assertForbidden();
    $this->actingAs($verifikator)->get(route('luaran.show', $proposal))->assertForbidden();
});

test('proposal bukan Disetujui ditolak 403 untuk luaran', function () {
    $pengaju = f5luarBuatPengaju();
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema(), [
        'status' => 'Dikirim',
        'status_pendanaan' => 'Proses',
    ]);

    $this->actingAs($pengaju)->get(route('luaran.show', $proposal))->assertForbidden();
    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => 'Belum disetujui.',
        'status' => 'Draft',
    ])->assertForbidden();

    $this->assertDatabaseCount('luarans', 0);
});

test('upload file luaran pdf dan download oleh pemilik', function () {
    Storage::fake('public');
    $pengaju = f5luarBuatPengaju();
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());

    $response = $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Prosiding',
        'judul' => 'Makalah seminar nasional.',
        'status' => 'Published',
        'file' => UploadedFile::fake()->create('makalah.pdf', 100, 'application/pdf'),
    ]);

    $response->assertRedirect(route('luaran.show', $proposal));
    $luaran = Luaran::where('proposal_id', $proposal->id)->firstOrFail();
    expect($luaran->file)->not->toBeNull();
    Storage::disk('hibah')->assertExists($luaran->file);
    Storage::disk('public')->assertMissing($luaran->file);

    $this->actingAs($pengaju)->get(route('luaran.download', $luaran))->assertOk();

    // Pengaju lain tidak boleh mengunduh.
    $orangLain = f5luarBuatPengaju(['name' => 'Dedi']);
    $this->actingAs($orangLain)->get(route('luaran.download', $luaran))->assertForbidden();
});

test('pemilik bisa ubah luaran, file lama dihapus bila diganti', function () {
    Storage::fake('public');
    $pengaju = f5luarBuatPengaju();
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());

    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => 'Judul awal.',
        'status' => 'Draft',
        'file' => UploadedFile::fake()->create('lama.pdf', 100, 'application/pdf'),
    ]);
    $luaran = Luaran::where('proposal_id', $proposal->id)->firstOrFail();
    $fileLama = $luaran->file;

    $response = $this->actingAs($pengaju)->put(route('luaran.update', $luaran), [
        'jenis' => 'Jurnal',
        'judul' => 'Judul diperbarui.',
        'status' => 'Submitted',
    ]);

    $response->assertRedirect(route('luaran.show', $proposal));
    expect($luaran->fresh()->judul)->toBe('Judul diperbarui.')
        ->and($luaran->fresh()->status)->toBe('Submitted')
        ->and($luaran->fresh()->file)->toBe($fileLama);

    // Ganti file: file lama harus terhapus.
    $this->actingAs($pengaju)->put(route('luaran.update', $luaran), [
        'jenis' => 'Jurnal',
        'judul' => 'Judul diperbarui.',
        'status' => 'Submitted',
        'file' => UploadedFile::fake()->create('baru.pdf', 100, 'application/pdf'),
    ]);
    Storage::disk('hibah')->assertMissing($fileLama);
    Storage::disk('hibah')->assertExists($luaran->fresh()->file);
    Storage::disk('public')->assertMissing($luaran->fresh()->file);
});

test('pemilik bisa hapus luaran beserta filenya, bukan pemilik ditolak', function () {
    Storage::fake('public');
    $pengaju = f5luarBuatPengaju();
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());
    $luaran = f5luarBuatLuaran($proposal, ['file' => 'luaran/bukti.pdf']);
    Storage::disk('public')->put('luaran/bukti.pdf', 'isi');

    $orangLain = f5luarBuatPengaju(['name' => 'Eka']);
    $this->actingAs($orangLain)->delete(route('luaran.destroy', $luaran))->assertForbidden();
    $this->assertDatabaseHas('luarans', ['id' => $luaran->id]);

    $response = $this->actingAs($pengaju)->delete(route('luaran.destroy', $luaran));
    $response->assertRedirect(route('luaran.show', $proposal));
    $this->assertDatabaseMissing('luarans', ['id' => $luaran->id]);
    Storage::disk('public')->assertMissing('luaran/bukti.pdf');
});

test('validasi tambah luaran gagal bila jenis atau status tidak valid', function () {
    $pengaju = f5luarBuatPengaju();
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());

    // 'Video' sempat dipakai di sini sebagai contoh jenis tidak dikenal,
    // tapi sejak 44f9ec8 (PkM) 'Video' adalah jenis luaran yang sah
    // (Luaran::JENIS — luaran audiovisual wajib PkM). 'Podcast' belum
    // ada di daftar, jadi tetap contoh yang tidak dikenal.
    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Podcast',
        'judul' => 'Jenis tidak dikenal.',
        'status' => 'Draft',
    ])->assertSessionHasErrors('jenis');

    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => 'Status tidak dikenal.',
        'status' => 'Selesai',
    ])->assertSessionHasErrors('status');

    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => '',
        'status' => 'Draft',
    ])->assertSessionHasErrors('judul');

    $this->assertDatabaseCount('luarans', 0);
});

// --- Validasi file luaran mengikuti jenis (permintaan user 1 Des 2026) ---
// Sebelum perbaikan ini, semua jenis memakai 'mimes:pdf|max:2048',
// sehingga luaran Video pun harus diunggah sebagai PDF (terbukti di
// uji manual #17). Setelah perbaikan: Video hanya menerima file
// video (mp4, mov, avi, webm, maks 8 MB — sesuai batas upload PHP
// di mesin user); 8 jenis lain tetap PDF (maks 2 MB).

test('validasi file luaran mengikuti jenis saat tambah', function () {
    Storage::fake('public');
    $pengaju = f5luarBuatPengaju();
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());

    // Video + mp4 lolos.
    $response = $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Video',
        'judul' => 'Video diseminasi hasil.',
        'status' => 'Draft',
        'file' => UploadedFile::fake()->create('video.mp4', 100, 'video/mp4'),
    ]);
    $response->assertRedirect(route('luaran.show', $proposal));
    $response->assertSessionHas('success');

    // Video + pdf DITOLAK — pesan menyebut jenis + ekstensi yang diizinkan.
    // ->from() WAJIB: tanpa itu, redirect `back()` dari kegagalan
    // validasi tidak punya URL sebelumnya (tidak ada Referer/sesi
    // _previous.url dalam test) dan jatuh ke `/`, sehingga
    // followingRedirects mendarat di landing — bukan di halaman form
    // luaran — dan pesan error tidak ter-render. Pola yang sama dipakai
    // test bb2 (PerbaikanBugB1B11Test) dan t7 (VerifikasiDanPlottingTest).
    $this->actingAs($pengaju)->followingRedirects()->from(route('luaran.show', $proposal))->post(route('luaran.store', $proposal), [
        'jenis' => 'Video',
        'judul' => 'Video dengan PDF.',
        'status' => 'Draft',
        'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
    ])->assertSee('Luaran berjenis Video hanya menerima file video (mp4, mov, avi, webm).');

    // Jurnal + pdf lolos.
    $response = $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => 'Artikel jurnal hasil.',
        'status' => 'Draft',
        'file' => UploadedFile::fake()->create('artikel.pdf', 100, 'application/pdf'),
    ]);
    $response->assertRedirect(route('luaran.show', $proposal));
    $response->assertSessionHas('success');

    // Jurnal + mp4 DITOLAK.
    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => 'Jurnal dengan video.',
        'status' => 'Draft',
        'file' => UploadedFile::fake()->create('video.mp4', 100, 'video/mp4'),
    ])->assertSessionHasErrors('file');

    // Video Published tanpa file tetap ditolak (aturan lama dipertahankan).
    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Video',
        'judul' => 'Video tanpa file.',
        'status' => 'Published',
    ])->assertSessionHasErrors('file');

    // Video di atas 8 MB ditolak.
    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Video',
        'judul' => 'Video terlalu besar.',
        'status' => 'Draft',
        'file' => UploadedFile::fake()->create('besar.mp4', 9000, 'video/mp4'),
    ])->assertSessionHasErrors('file');

    // Hanya 2 luaran yang lolos (Video mp4 + Jurnal pdf).
    $this->assertDatabaseCount('luarans', 2);
});

test('validasi file luaran mengikuti jenis saat diubah', function () {
    Storage::fake('public');
    $pengaju = f5luarBuatPengaju();
    $proposal = f5luarBuatProposalDisetujui($pengaju, f5luarBuatSkema());

    // Buat luaran Jurnal dengan PDF.
    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => 'Artikel jurnal.',
        'status' => 'Draft',
        'file' => UploadedFile::fake()->create('artikel.pdf', 100, 'application/pdf'),
    ]);
    $luaran = Luaran::where('proposal_id', $proposal->id)->firstOrFail();

    // Ubah jenis ke Video dengan file PDF → DITOLAK, jenis tidak berubah.
    $this->actingAs($pengaju)->put(route('luaran.update', $luaran), [
        'jenis' => 'Video',
        'judul' => 'Artikel jurnal.',
        'status' => 'Draft',
        'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('file');
    expect($luaran->fresh()->jenis)->toBe('Jurnal');

    // Ubah jenis ke Video dengan file mp4 → lolos.
    $response = $this->actingAs($pengaju)->put(route('luaran.update', $luaran), [
        'jenis' => 'Video',
        'judul' => 'Video diseminasi.',
        'status' => 'Draft',
        'file' => UploadedFile::fake()->create('video.mp4', 100, 'video/mp4'),
    ]);
    $response->assertRedirect(route('luaran.show', $proposal));
    expect($luaran->fresh()->jenis)->toBe('Video');
});
