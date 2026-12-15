<?php

// Notifikasi hantu reviewer (15 Des 2026): generator notifikasi
// tenggat berjalan setiap polling lonceng. Proposal yang sudah
// dinilai reviewer pada putaran berjalan tidak boleh dibuatkan
// notifikasi tugas lagi, notifikasi basi dibersihkan, dan
// peringatan yang sudah dibaca tidak menjadi belum-dibaca lagi
// hanya karena angka jam berubah.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=notifHantu`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\Fakultas;
use App\Models\Notification;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function notifHantuProposal(User $pengaju, User $reviewer, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $skema = Skema::create([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ]);

    $proposal = Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal Uji Notif Hantu',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'status' => 'Sedang Direview',
        'biaya' => 1000000,
        'putaran_review' => 1,
        'review_deadline' => now()->addDays(5),
    ], $attrs));
    $proposal->reviewers()->sync([$reviewer->id]);

    return $proposal;
}

test('notifHantu: proposal yang sudah dinilai tidak dibuatkan notifikasi tugas lagi', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $reviewer = User::factory()->create(['role' => 'reviewer']);
    $proposal = notifHantuProposal($pengaju, $reviewer);

    Review::create([
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
        'putaran' => 1,
        'total_score' => 80,
        'catatan' => 'Catatan uji yang cukup panjang untuk reviewer.',
    ]);

    // Notifikasi basi dari sebelum penilaian juga harus dibersihkan.
    Notification::create([
        'user_id' => $reviewer->id,
        'proposal_id' => $proposal->id,
        'title' => 'Tugas Review Proposal',
        'message' => 'Anda ditugaskan mereview proposal.',
        'type' => 'info',
        'is_read' => false,
    ]);

    $this->actingAs($reviewer)->getJson(route('notifications.count'))->assertOk();

    expect(Notification::where('user_id', $reviewer->id)
        ->where('title', 'Tugas Review Proposal')->count())->toBe(0);
});

test('notifHantu: peringatan yang sudah dibaca tidak muncul lagi saat angka jam berubah', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $reviewer = User::factory()->create(['role' => 'reviewer']);
    $proposal = notifHantuProposal($pengaju, $reviewer, [
        'review_deadline' => now()->addHours(4)->addMinutes(30),
    ]);

    $peringatan = Notification::create([
        'user_id' => $reviewer->id,
        'proposal_id' => $proposal->id,
        'title' => 'Tenggat review tinggal 5 jam lagi',
        'message' => 'Proposal harus dinilai sebelum tenggat.',
        'type' => 'warning',
        'is_read' => true,
    ]);

    $this->actingAs($reviewer)->getJson(route('notifications.count'))->assertOk();

    expect($peringatan->fresh()->is_read)->toBeTrue();
});
