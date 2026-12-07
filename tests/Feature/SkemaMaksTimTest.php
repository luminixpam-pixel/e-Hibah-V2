<?php

// Batas ukuran tim skema bisa diubah admin (Batch 2, C3): kolom
// `maks_tim` di skemas — bila terisi, nilainya menang atas aturan
// baku kategori di Skema::maksUkuranTim() (Kompetisi 3, Khusus 1,
// lainnya tanpa batas); bila kosong (null), aturan baku dipakai
// lagi. Penegakan di ProposalController::cekBatasTim() tidak berubah
// — ia sudah membaca maksUkuranTim().

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function smtAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function smtPengaju(string $nama = 'Dr. Andi'): User
{
    return User::factory()->create(['role' => 'pengaju', 'name' => $nama]);
}

function smtSkemaKompetisi(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Kompetisi',
        'bidang' => 'Kesehatan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema kompetisi kesehatan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function smtPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function smtFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function smtPayloadUpdate(Skema $skema, array $override = []): array
{
    return array_merge([
        'kategori' => $skema->kategori,
        'bidang' => $skema->bidang,
        'plafon' => $skema->plafon,
        'kuota' => $skema->kuota,
        'maks_tim' => $skema->maks_tim,
        'deskripsi' => $skema->deskripsi,
        'syarat' => $skema->syarat,
    ], $override);
}

/**
 * RAB total Rp10jt yang patuh semua bucket bawaan penelitian
 * (honor 20%, penelitian 55%, perjalanan 15%, luaran 10% — tepat di
 * batas maks, terbukti lolos di AturanPersenRabTest) supaya submit
 * hanya bisa gagal karena batas tim, bukan karena RAB.
 */
function smtRabPatuh(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'ATK', 'jumlah' => 5500000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
    ];
}

function smtPayloadSubmit(Skema $skema, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Proposal uji maks tim',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => smtFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => smtRabPatuh(),
        'anggota' => [],
    ], $override);
}

function smtBuatAnggota(array $nama): void
{
    foreach ($nama as $n) {
        User::factory()->create(['role' => 'pengaju', 'name' => $n]);
    }
}

// --- (a) Admin mengubah maks_tim Kompetisi menjadi 5 ---

test('maks-tim: admin mengubah maks_tim Kompetisi menjadi 5 dan maksUkuranTim() mengikuti', function () {
    $skema = smtSkemaKompetisi();

    expect($skema->maksUkuranTim())->toBe(3);

    $response = $this->actingAs(smtAdmin())
        ->put(route('admin.skema.update', $skema), smtPayloadUpdate($skema, ['maks_tim' => 5]));

    $response->assertRedirect(route('admin.skema.index'));
    $response->assertSessionHas('success', 'Skema berhasil diperbarui.');
    $this->assertDatabaseHas('skemas', ['id' => $skema->id, 'maks_tim' => 5]);
    expect($skema->fresh()->maksUkuranTim())->toBe(5);
});

// --- (b) Tim 4 orang lolos submit setelah maks_tim dinaikkan ke 5 ---

test('maks-tim: submit tim 4 orang diterima setelah maks_tim Kompetisi dinaikkan ke 5', function () {
    smtPeriodeAktif();
    Storage::fake('public');
    $pengaju = smtPengaju();
    $skema = smtSkemaKompetisi();
    smtBuatAnggota(['Anggota Satu', 'Anggota Dua', 'Anggota Tiga']);

    $this->actingAs(smtAdmin())
        ->put(route('admin.skema.update', $skema), smtPayloadUpdate($skema, ['maks_tim' => 5]))
        ->assertSessionHas('success');

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), smtPayloadSubmit($skema, [
        'anggota' => ['Anggota Satu', 'Anggota Dua', 'Anggota Tiga'],
    ]));

    $response->assertSessionHas('success');
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('proposals', 1);
    expect(Proposal::firstOrFail()->status)->toBe('Dikirim');
});

// --- (c) Tim 3 orang ditolak setelah maks_tim diturunkan ke 2 ---

test('maks-tim: submit tim 3 orang ditolak setelah maks_tim Kompetisi diturunkan ke 2', function () {
    smtPeriodeAktif();
    Storage::fake('public');
    $pengaju = smtPengaju();
    $skema = smtSkemaKompetisi();
    smtBuatAnggota(['Anggota Satu', 'Anggota Dua']);

    $this->actingAs(smtAdmin())
        ->put(route('admin.skema.update', $skema), smtPayloadUpdate($skema, ['maks_tim' => 2]))
        ->assertSessionHas('success');

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), smtPayloadSubmit($skema, [
        'anggota' => ['Anggota Satu', 'Anggota Dua'],
    ]));

    $response->assertSessionHas('error', 'Skema Kompetisi Kesehatan maksimal 2 orang per tim (ketua + anggota). Tim saat ini 3 orang.');
    $this->assertDatabaseCount('proposals', 0);
});

// --- (d) maks_tim dikosongkan: aturan baku kategori (Kompetisi 3) berlaku lagi ---

test('maks-tim: maks_tim dikosongkan mengembalikan batas baku Kompetisi 3', function () {
    smtPeriodeAktif();
    Storage::fake('public');
    $pengaju = smtPengaju();
    $skema = smtSkemaKompetisi();
    smtBuatAnggota(['Anggota Satu', 'Anggota Dua', 'Anggota Tiga']);
    $admin = smtAdmin();

    $this->actingAs($admin)
        ->put(route('admin.skema.update', $skema), smtPayloadUpdate($skema, ['maks_tim' => 5]))
        ->assertSessionHas('success');
    expect($skema->fresh()->maksUkuranTim())->toBe(5);

    // Form mengirim string kosong untuk isian yang dikosongkan —
    // middleware mengubahnya menjadi null sebelum validasi.
    $response = $this->actingAs($admin)
        ->put(route('admin.skema.update', $skema), smtPayloadUpdate($skema->fresh(), ['maks_tim' => '']));

    $response->assertSessionHas('success');
    expect($skema->fresh()->maks_tim)->toBeNull();
    expect($skema->fresh()->maksUkuranTim())->toBe(3);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), smtPayloadSubmit($skema, [
        'anggota' => ['Anggota Satu', 'Anggota Dua', 'Anggota Tiga'],
    ]));

    $response->assertSessionHas('error', 'Skema Kompetisi Kesehatan maksimal 3 orang per tim (ketua + anggota). Tim saat ini 4 orang.');
    $this->assertDatabaseCount('proposals', 0);
});

// --- (e) maks_tim tidak valid ditolak dan nilai tersimpan tidak berubah ---

test('maks-tim: maks_tim 0, -1, dan abc ditolak validasi dan nilai tersimpan tidak berubah', function () {
    $skema = smtSkemaKompetisi(['maks_tim' => 5]);
    $admin = smtAdmin();

    foreach ([0, -1, 'abc'] as $tidakValid) {
        $response = $this->actingAs($admin)
            ->put(route('admin.skema.update', $skema), smtPayloadUpdate($skema, ['maks_tim' => $tidakValid]));

        $response->assertSessionHasErrors('maks_tim');
    }

    expect($skema->fresh()->maks_tim)->toBe(5);
    expect($skema->fresh()->maksUkuranTim())->toBe(5);
});

// --- (f) Form tambah/ubah skema menampilkan isian maks_tim ---

test('maks-tim: form tambah dan ubah skema menampilkan isian maks_tim dengan nilai tersimpan', function () {
    $skema = smtSkemaKompetisi(['maks_tim' => 5]);
    $admin = smtAdmin();

    $this->actingAs($admin)->get(route('admin.skema.create'))
        ->assertOk()
        ->assertSee('name="maks_tim"', false)
        ->assertSee('aturan baku kategori', false);

    $this->actingAs($admin)->get(route('admin.skema.edit', $skema))
        ->assertOk()
        ->assertSee('name="maks_tim"', false)
        ->assertSee('value="5"', false);
});
