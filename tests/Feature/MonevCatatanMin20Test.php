<?php

// Catatan Monev mengikuti aturan komentar reviewer (G3, Batch 1):
// wajib, minimal 20 karakter — untuk temuan (uraian + rekomendasi)
// dan rekomendasi penilaian Monev PkM.

use App\Models\Fakultas;
use App\Models\MonevFinding;
use App\Models\MonevPenilaian;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Semua helper di file ini diawali m20 dan didefinisikan sendiri
// (jangan memakai helper dari file test lain — urutan load tidak dijamin).

function m20BuatUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function m20BuatProposalDisetujui(User $user, array $attrs = []): Proposal
{
    // fakultas_prodi punya FK ke tabel fakultas — pakai baris yang ada atau buat satu.
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal disetujui',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 1000000,
    ], $attrs));
}

function m20SkemaPkm(array $attrs = []): Skema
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

function m20SkorMonev(int $skor): array
{
    $data = [];
    foreach (array_keys(MonevPenilaian::ASPEK) as $field) {
        $data[$field] = $skor;
    }

    return $data;
}

function m20TemuanValid(): array
{
    return [
        'uraian_temuan' => 'Laporan kemajuan terlambat diserahkan.',
        'rekomendasi' => 'Segera unggah laporan kemajuan terbaru.',
    ];
}

// --- Temuan Monev (MonevController@store) ---

test('monev: temuan dengan uraian di bawah 20 karakter ditolak', function () {
    $lppm = m20BuatUser('lppm');
    $pengaju = m20BuatUser('pengaju');
    $proposal = m20BuatProposalDisetujui($pengaju);

    $response = $this->actingAs($lppm)->post(route('monev.store', $proposal), [
        'uraian_temuan' => 'Temuan singkat.',
        'rekomendasi' => 'Segera unggah laporan kemajuan terbaru.',
    ]);

    $response->assertSessionHasErrors('uraian_temuan');
    expect(session('errors')?->get('uraian_temuan') ?? [])
        ->toContain('Uraian temuan minimal 20 karakter.');
    $this->assertDatabaseCount('monev_findings', 0);
});

test('monev: temuan dengan rekomendasi di bawah 20 karakter ditolak', function () {
    $lppm = m20BuatUser('lppm');
    $pengaju = m20BuatUser('pengaju');
    $proposal = m20BuatProposalDisetujui($pengaju);

    $response = $this->actingAs($lppm)->post(route('monev.store', $proposal), [
        'uraian_temuan' => 'Laporan kemajuan terlambat diserahkan.',
        'rekomendasi' => 'Perbaiki segera.',
    ]);

    $response->assertSessionHasErrors('rekomendasi');
    expect(session('errors')?->get('rekomendasi') ?? [])
        ->toContain('Rekomendasi minimal 20 karakter.');
    $this->assertDatabaseCount('monev_findings', 0);
});

test('monev: temuan dengan uraian dan rekomendasi minimal 20 karakter lolos', function () {
    $lppm = m20BuatUser('lppm');
    $pengaju = m20BuatUser('pengaju');
    $proposal = m20BuatProposalDisetujui($pengaju);

    $response = $this->actingAs($lppm)->post(route('monev.store', $proposal), m20TemuanValid());

    $response->assertRedirect(route('monev.show', $proposal));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('monev_findings', [
        'proposal_id' => $proposal->id,
        'uraian_temuan' => 'Laporan kemajuan terlambat diserahkan.',
        'rekomendasi' => 'Segera unggah laporan kemajuan terbaru.',
        'status_temuan' => 'Open',
    ]);
});

// --- Penilaian Monev PkM (MonevPenilaianController@store) ---

test('monev: penilaian dengan rekomendasi di bawah 20 karakter ditolak', function () {
    $lppm = m20BuatUser('lppm');
    $pengaju = m20BuatUser('pengaju');
    $proposal = m20BuatProposalDisetujui($pengaju, ['skema_id' => m20SkemaPkm()->id]);

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev I', 'rekomendasi' => 'Lanjutkan.'], m20SkorMonev(3))
    );

    $response->assertSessionHasErrors('rekomendasi');
    expect(session('errors')?->get('rekomendasi') ?? [])
        ->toContain('Rekomendasi minimal 20 karakter.');
    expect(MonevPenilaian::count())->toBe(0);
});

test('monev: penilaian tanpa rekomendasi ditolak', function () {
    $lppm = m20BuatUser('lppm');
    $pengaju = m20BuatUser('pengaju');
    $proposal = m20BuatProposalDisetujui($pengaju, ['skema_id' => m20SkemaPkm()->id]);

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev I'], m20SkorMonev(3))
    );

    $response->assertSessionHasErrors('rekomendasi');
    expect(MonevPenilaian::count())->toBe(0);
});

test('monev: penilaian dengan rekomendasi minimal 20 karakter lolos', function () {
    $lppm = m20BuatUser('lppm');
    $pengaju = m20BuatUser('pengaju');
    $proposal = m20BuatProposalDisetujui($pengaju, ['skema_id' => m20SkemaPkm()->id]);

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev I', 'rekomendasi' => 'Lanjutkan pelaksanaan kegiatan.'], m20SkorMonev(3))
    );

    $response->assertSessionHas('success');
    expect(MonevPenilaian::where('proposal_id', $proposal->id)->count())->toBe(1);
    expect(MonevPenilaian::where('proposal_id', $proposal->id)->first()->rekomendasi)
        ->toBe('Lanjutkan pelaksanaan kegiatan.');
});

// --- Pesan validasi kustom di browser (FAIL 24, uji manual ulang 8 Des 2026) ---
// minlength native tanpa setCustomValidity menampilkan bubble
// browser berbahasa Inggris; pesan Indonesia dari server hanya
// muncul bila submit lolos validasi native (tidak pernah terjadi
// untuk teks di bawah 20 karakter). Tes ini memastikan atribut
// pesan kustom ada di form; perilaku bubble-nya tetap butuh cek
// ulang browser oleh user.

test('monev: form temuan menampilkan pesan validasi kustom berbahasa Indonesia', function () {
    $lppm = m20BuatUser('lppm');
    $pengaju = m20BuatUser('pengaju');
    $proposal = m20BuatProposalDisetujui($pengaju);

    $response = $this->actingAs($lppm)->get(route('monev.show', $proposal));

    $response->assertStatus(200);
    // assertSee meng-escape ' menjadi &#039;, jadi pakai flag false
    // (pelajaran commit 3bece4a).
    $response->assertSee("setCustomValidity(this.validity.valueMissing ? 'Uraian temuan wajib diisi.' : 'Uraian temuan minimal 20 karakter.')", false);
    $response->assertSee("setCustomValidity(this.validity.valueMissing ? 'Rekomendasi wajib diisi.' : 'Rekomendasi minimal 20 karakter.')", false);
    $response->assertSee("this.setCustomValidity('')", false);
});

test('monev: form penilaian menampilkan pesan validasi kustom berbahasa Indonesia', function () {
    $lppm = m20BuatUser('lppm');
    $pengaju = m20BuatUser('pengaju');
    $proposal = m20BuatProposalDisetujui($pengaju, ['skema_id' => m20SkemaPkm()->id]);

    $response = $this->actingAs($lppm)->get(route('monev-penilaian.show', $proposal));

    $response->assertStatus(200);
    $response->assertSee("setCustomValidity(this.validity.valueMissing ? 'Rekomendasi wajib diisi.' : 'Rekomendasi minimal 20 karakter.')", false);
    $response->assertSee("this.setCustomValidity('')", false);
});
