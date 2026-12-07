<?php

// Uji manual #22 Fase A (4 Des 2026): lonceng akun reviewer mati
// total — panel notifikasi + menu pengguna tidak membuka sama
// sekali (7+ percobaan), sementara akun pengaju, reviewer2, dan
// lainnya normal. Badge 22 terlihat, jadi halaman dan lonceng
// ter-render; panel tidak pernah muncul.
//
// Dari kode, penyebab overlay pop-up tenggat SUDAH terbantah:
// #alertPlaceholder beserta alert di dalamnya memakai
// pointer-events: none sejak Bug #5 (hanya .btn-close yang bisa
// diklik), dan popup lonceng dibuka lewat display:block SEBELUM
// fetch — jadi kegagalan fetch/render tidak bisa menjelaskan
// panel yang tidak pernah muncul. Tes di sini mengunci dua hal
// yang bisa diuji dari server:
//  1. kondisi pemicu pop-up tenggat (reviewer dengan tenggat H-2)
//     benar-benar menghasilkan popups dari deadlineCheck — data
//     akun reviewer diuji #22 (tenggat 6 Des) memenuhi kondisi ini;
//  2. wiring lonceng di layout (elemen #notifBell/#notifPopup +
//     handler pembuka) ada di halaman dashboard reviewer.
// Perbaikan JS-nya (render per-item di try/catch + jalur delegasi
// kedua untuk membuka popup) bersifat defensif dan harus
// diverifikasi lewat browser di uji #23: klik lonceng akun
// reviewer setelah pop-up tenggat tampil/ditutup.
// Helper berprefix u22* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function u22User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function u22Skema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function u22ProposalDitugaskan(User $pengaju, Skema $skema, User $reviewer, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    $proposal = Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji lonceng 22',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Sedang Direview',
        'biaya' => 1000000,
        'no_pengajuan' => 'EH-2026-0098',
    ], $attrs));

    $proposal->reviewers()->sync([$reviewer->id]);

    return $proposal;
}

// --- Pemicu pop-up tenggat (kondisi akun reviewer di uji #22) ---

test('u22: deadlineCheck mengembalikan popups untuk reviewer dengan tenggat H-2', function () {
    $reviewer = u22User('reviewer');
    $pengaju = u22User('pengaju');
    $skema = u22Skema();

    // Tenggat 2 hari lagi (seperti tenggat 6 Des saat diuji 4 Des):
    // generator membuat peringatan "Tenggat review 2 hari lagi".
    u22ProposalDitugaskan($pengaju, $skema, $reviewer, [
        'review_deadline' => Carbon::now('Asia/Jakarta')->addDays(2),
    ]);

    $res = $this->actingAs($reviewer)->get(route('notifications.deadlineCheck'));

    $res->assertOk();
    $popups = $res->json('popups');
    expect($popups)->not->toBeEmpty();
    expect($popups[0]['title'])->toStartWith('Tenggat review');
});

test('u22: deadlineCheck kosong untuk reviewer tanpa tenggat dekat', function () {
    $reviewer = u22User('reviewer');
    $pengaju = u22User('pengaju');
    $skema = u22Skema();

    // Tenggat 13 hari lagi (seperti 17 Des saat diuji 4 Des):
    // bukan H-3/H-2/H-1, jadi tidak ada peringatan.
    u22ProposalDitugaskan($pengaju, $skema, $reviewer, [
        'review_deadline' => Carbon::now('Asia/Jakarta')->addDays(13),
    ]);

    $res = $this->actingAs($reviewer)->get(route('notifications.deadlineCheck'));

    $res->assertOk();
    expect($res->json('popups'))->toBeEmpty();
});

// --- Wiring lonceng di layout ---

test('u22: dashboard reviewer memuat elemen lonceng dan popup notifikasi', function () {
    $reviewer = u22User('reviewer');

    $this->actingAs($reviewer)->get(route('dashboard.reviewer'))
        ->assertOk()
        ->assertSee('id="notifBell"', false)
        ->assertSee('id="notifPopup"', false)
        ->assertSee('id="notifList"', false);
});
