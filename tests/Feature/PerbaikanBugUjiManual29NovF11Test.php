<?php

// Perbaikan temuan uji manual 29 Nov 2026 — F11.
//
// F11 — /proposal (Daftar Proposal) tidak terfilter fakultas untuk
//   dekan: dashboard dekan_pascasarjana menampilkan 0 proposal
//   ("Belum ada proposal di fakultas Anda") tetapi Daftar Proposal
//   menampilkan SEMUA proposal (termasuk FTI). Perbaikan
//   (ProposalController::index): dekan dengan fakultas_id hanya
//   melihat proposal dengan fakultas_prodi = fakultas_id-nya —
//   predikat yang sama dengan RoleDashboardController::dekan.
//   Dekan tanpa fakultas_id tetap melihat semua (perilaku lama
//   dashboard dekan). Halaman monitoring lain sengaja tidak diubah
//   (batasiDaftarMonitoring memberi semua staf visibilitas penuh
//   di sana — keputusan audit #10).
//
// Helper berprefix f11* agar tidak bentrok dengan file test lain.
//
// CATATAN: tidak ada PHP di VM ini saat penulisan, jadi test belum
// dijalankan — jalankan `php artisan test --filter=f11` di mesin
// yang punya PHP.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function f11User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function f11Fakultas(string $nama): Fakultas
{
    return Fakultas::firstOrCreate(['nama_fakultas' => $nama]);
}

function f11Proposal(User $pengaju, int $fakultasId, string $judul): Proposal
{
    return Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => $judul,
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultasId,
        'status' => 'Dikirim',
        'status_pendanaan' => 'Proses',
        'biaya' => 1000000,
    ]);
}

test('f11: F11 dekan hanya melihat proposal fakultasnya di Daftar Proposal', function () {
    $fti = f11Fakultas('Fakultas Teknologi Informasi');
    $pascasarjana = f11Fakultas('Sekolah Pascasarjana');

    $pengaju = f11User('pengaju', ['name' => 'Dr. Andi']);
    $dekanFti = f11User('dekan', ['name' => 'Dekan FTI Uji', 'fakultas_id' => $fti->id]);
    $dekanPascasarjana = f11User('dekan', ['name' => 'Dekan Pascasarjana Uji', 'fakultas_id' => $pascasarjana->id]);

    f11Proposal($pengaju, $fti->id, 'Proposal F11 FTI uji');
    f11Proposal($pengaju, $pascasarjana->id, 'Proposal F11 MARS uji');

    // Dekan FTI: hanya proposal FTI.
    $response = $this->actingAs($dekanFti)->get(route('proposal.index'));
    $response->assertOk();
    $response->assertSee('Proposal F11 FTI uji');
    $response->assertDontSee('Proposal F11 MARS uji');

    // Dekan Pascasarjana: hanya proposal MARS.
    $response = $this->actingAs($dekanPascasarjana)->get(route('proposal.index'));
    $response->assertOk();
    $response->assertSee('Proposal F11 MARS uji');
    $response->assertDontSee('Proposal F11 FTI uji');
});

test('f11: F11 dekan tanpa fakultas_id tetap melihat semua proposal', function () {
    $fti = f11Fakultas('Fakultas Teknologi Informasi');
    $pascasarjana = f11Fakultas('Sekolah Pascasarjana');

    $pengaju = f11User('pengaju', ['name' => 'Dr. Andi']);
    $dekanTanpaFakultas = f11User('dekan', ['name' => 'Dekan Tanpa Fakultas Uji', 'fakultas_id' => null]);

    f11Proposal($pengaju, $fti->id, 'Proposal F11 FTI uji');
    f11Proposal($pengaju, $pascasarjana->id, 'Proposal F11 MARS uji');

    $response = $this->actingAs($dekanTanpaFakultas)->get(route('proposal.index'));
    $response->assertOk();
    $response->assertSee('Proposal F11 FTI uji');
    $response->assertSee('Proposal F11 MARS uji');
});
