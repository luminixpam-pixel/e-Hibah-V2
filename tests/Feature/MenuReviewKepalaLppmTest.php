<?php

// Menu Review Selesai untuk Kepala LPPM (17 Des 2026).
// CATATAN: test ini BELUM dijalankan (tidak ada PHP di VM) —
// jalankan `php artisan test --filter=MenuReviewKepalaLppm`
// di Herd sebelum menyatakan lolos.

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('kepala_lppm melihat menu Review Selesai di sidebar tanpa antrean reviewer', function () {
    $kepala = User::factory()->create(['role' => 'kepala_lppm']);

    $this->actingAs($kepala)->get(route('proposal.index'))
        ->assertOk()
        ->assertSee(route('monitoring.reviewSelesai'), false)
        ->assertSee('Review Selesai')
        ->assertDontSee('Perlu Direview')
        ->assertDontSee('Sedang Direview')
        ->assertDontSee('Daftar Review')
        ->assertDontSee('Hasil Review')
        ->assertDontSee('Kelola Reviewer');
});

test('pengaju dan dekan tidak melihat menu Review Selesai di sidebar', function () {
    foreach (['pengaju', 'dekan'] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get(route('proposal.index'))
            ->assertOk()
            ->assertDontSee(route('monitoring.reviewSelesai'), false)
            ->assertDontSee('Perlu Direview');
    }
});

test('reviewer dan admin tetap melihat antrean review dan Review Selesai', function () {
    foreach (['reviewer', 'admin'] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get(route('proposal.index'))
            ->assertOk()
            ->assertSee('Perlu Direview')
            ->assertSee('Sedang Direview')
            ->assertSee('Daftar Review')
            ->assertSee(route('monitoring.reviewSelesai'), false);
    }
});
