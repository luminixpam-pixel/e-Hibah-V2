<?php

// Hasil Review dikelompokkan per proposal (15 Des 2026): halaman
// web menampilkan satu grup ringkas per proposal yang diklik untuk
// membuka hasil penilaian, bukan semua kartu langsung terbuka.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=grupHasilReview`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('grupHasilReview: dua review satu proposal tampil dalam satu grup', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $reviewer1 = User::factory()->create(['role' => 'reviewer']);
    $reviewer2 = User::factory()->create(['role' => 'reviewer']);
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $skema = Skema::create([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ]);
    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal Uji Grup Review',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'status' => 'Sedang Direview',
        'biaya' => 1000000,
    ]);

    foreach ([$reviewer1, $reviewer2] as $reviewer) {
        Review::create([
            'proposal_id' => $proposal->id,
            'reviewer_id' => $reviewer->id,
            'putaran' => 1,
            'total_score' => 80,
            'catatan' => 'Catatan uji yang cukup panjang untuk reviewer.',
        ]);
    }

    $response = $this->actingAs($admin)->get(route('admin.hasil-review'));

    $response->assertOk();
    $response->assertSee('Proposal Uji Grup Review');
    $response->assertSee('2 hasil penilaian');
    $response->assertSee('id="review-grup-'.$proposal->id.'"', false);
    // Hanya satu grup untuk proposal ini.
    expect(substr_count($response->getContent(), 'class="review-group"'))->toBe(1);
});
