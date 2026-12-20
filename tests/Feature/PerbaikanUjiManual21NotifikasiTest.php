<?php

// Uji manual #21 (3–4 Des 2026): L16 "Tinggal X hari lagi" ganda
// + basi, temuan (j) hitung mundur di notifikasi keputusan, dan
// temuan (a) klik notifikasi tidak menandai dibaca. Helper
// berprefix n21* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Notification;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Rubrik;
use App\Models\Skema;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RubrikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new RubrikSeeder)->run();
});

function n21User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function n21Skema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function n21Proposal(User $pengaju, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji notifikasi 21',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Sedang Direview',
        'biaya' => 1000000,
        'no_pengajuan' => 'EH-2026-0099',
    ], $attrs));
}

function n21ProposalReviewSelesai(User $pengaju, Skema $skema): Proposal
{
    $reviewer1 = n21User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = n21User('reviewer', ['name' => 'Dewi']);

    $proposal = n21Proposal($pengaju, $skema, [
        'judul' => 'Proposal untuk diputuskan',
        'status' => 'Review Selesai',
        'status_pendanaan' => 'Proses',
        'putaran_review' => 1,
        'review_deadline' => Carbon::now('Asia/Jakarta')->addDays(13),
        'no_pengajuan' => 'EH-2026-0001',
    ]);

    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();
    foreach ([$reviewer1, $reviewer2] as $reviewer) {
        Review::create([
            'proposal_id' => $proposal->id,
            'reviewer_id' => $reviewer->id,
            'putaran' => 1,
            'rubrik_id' => $rubrik->id,
            'nilai_1' => 4,
            'nilai_2' => 4,
            'nilai_3' => 4,
            'nilai_4' => 4,
            'total_score' => 400,
            'catatan' => 'Perlu perbaikan metode.',
        ]);
    }

    return $proposal;
}

function n21FetchItem($test, User $user, string $title): array
{
    $items = $test->actingAs($user)->get(route('notifications.fetch'))
        ->assertOk()
        ->json();

    foreach ($items as $item) {
        if (($item['title'] ?? null) === $title) {
            return $item;
        }
    }

    $test->fail("Notifikasi '{$title}' tidak ditemukan di fetch().");
}

// --- L16: badan pesan lama yang tersimpan ---
// 15 Des 2026 (1c7694c): generator kini membersihkan notifikasi
// tugas/tenggat untuk proposal yang tidak lagi aktif bagi reviewer
// (sudah dinilai / status berubah / tenggat lewat), dan menulis
// ulang pesan notifikasi proposal yang masih aktif tanpa snapshot
// "Tinggal". Premis lama tes ini (baris Hasil Revisi tidak pernah
// dibersihkan, strip hanya saat render) sudah tidak berlaku.

test('n21: fetch menulis ulang badan pesan tugas review lama tanpa snapshot "Tinggal"; remaining_text live yang benar', function () {
    $reviewer = n21User('reviewer');
    $pengaju = n21User('pengaju');
    $skema = n21Skema();

    // Tenggat = sekarang + 5 hari 2 jam, jadi hitung mundur
    // live-nya "Tinggal 5 hari lagi" (tambahan 2 jam menjaga
    // diffInDays tetap 5 meski fetch berjalan sepersekian
    // detik setelah pembuatan tenggat).
    $deadline = Carbon::now('Asia/Jakarta')->addDays(5)->addHours(2);

    // Proposal masih aktif direview reviewer ini, jadi generator
    // mempertahankan notifikasinya dan menulis ulang pesannya.
    $proposal = n21Proposal($pengaju, $skema, [
        'judul' => 'Uji Hasil Revisi Baru',
        'status' => 'Sedang Direview',
        'review_deadline' => $deadline,
    ]);
    $proposal->reviewers()->sync([$reviewer->id]);

    // Pesan format generator lama: snapshot basi "Tinggal 16
    // hari lagi" (angka saat dibuat, 1 Des) untuk tenggat yang
    // sama dengan hitung mundur live 5 hari.
    Notification::create([
        'user_id' => $reviewer->id,
        'proposal_id' => $proposal->id,
        'title' => 'Tugas Review Proposal',
        'message' => 'Anda ditugaskan mereview proposal "Uji Hasil Revisi Baru". '.
            'Tenggat penilaian: '.$deadline->translatedFormat('d M Y H:i').' WIB. Tinggal 16 hari lagi.',
        'type' => 'info',
        'is_read' => false,
    ]);

    $item = n21FetchItem($this, $reviewer, 'Tugas Review Proposal');

    expect($item['message'])
        ->toBe('Anda ditugaskan mereview proposal "Uji Hasil Revisi Baru". Tenggat penilaian: '.$deadline->translatedFormat('d M Y H:i').' WIB.')
        ->not->toContain('Tinggal');
    expect($item['remaining_text'])->toBe('Tinggal 5 hari lagi');

    // Baris tersimpan ikut ditulis ulang bersih oleh generator,
    // bukan hanya di-strip saat render.
    expect(Notification::where('title', 'Tugas Review Proposal')->first()->message)
        ->not->toContain('Tinggal 16 hari lagi');
});

test('n21: fetch membersihkan peringatan tenggat lama untuk proposal yang tidak lagi aktif direview', function () {
    $reviewer = n21User('reviewer');
    $pengaju = n21User('pengaju');
    $skema = n21Skema();

    $deadline = Carbon::now('Asia/Jakarta')->addDays(5)->addHours(2);

    // Status 'Hasil Revisi': proposal tidak lagi aktif bagi
    // reviewer ini, jadi peringatan lama (dengan snapshot basi
    // "Tinggal 16 hari lagi") dibersihkan generator saat fetch —
    // tidak tampil lagi di lonceng sama sekali.
    $proposal = n21Proposal($pengaju, $skema, [
        'judul' => 'Uji Hasil Revisi Baru',
        'status' => 'Hasil Revisi',
        'review_deadline' => $deadline,
    ]);
    $proposal->reviewers()->sync([$reviewer->id]);

    Notification::create([
        'user_id' => $reviewer->id,
        'proposal_id' => $proposal->id,
        'title' => 'Tenggat review 5 hari lagi',
        'message' => 'Proposal "Uji Hasil Revisi Baru" harus dinilai sebelum '.
            $deadline->translatedFormat('d M Y H:i').' WIB. Tinggal 16 hari lagi.',
        'type' => 'warning',
        'is_read' => false,
    ]);

    $items = $this->actingAs($reviewer)->get(route('notifications.fetch'))
        ->assertOk()
        ->json();

    expect(collect($items)->pluck('title'))->not->toContain('Tenggat review 5 hari lagi');
    $this->assertDatabaseMissing('notifications', [
        'user_id' => $reviewer->id,
        'proposal_id' => $proposal->id,
        'title' => 'Tenggat review 5 hari lagi',
    ]);
});

// --- (j): hitung mundur di notifikasi keputusan ---

test('n21: fetch tidak menempelkan remaining_text pada notifikasi keputusan meski proposal masih punya review_deadline', function () {
    $pengaju = n21User('pengaju');
    $skema = n21Skema();

    $proposal = n21Proposal($pengaju, $skema, [
        'judul' => 'Sudah Diputuskan',
        'status' => 'Disetujui',
        'review_deadline' => Carbon::now('Asia/Jakarta')->addDays(13),
    ]);

    foreach ([
        ['Proposal Disetujui', 'Selamat! Proposal "Sudah Diputuskan" telah disetujui.', 'success'],
        ['Proposal Ditolak', 'Proposal "Sudah Diputuskan" ditolak.', 'warning'],
        ['Proposal Perlu Direvisi', 'Proposal "Sudah Diputuskan" perlu direvisi. Catatan revisi: Perbaiki latar belakang.', 'warning'],
    ] as [$title, $message, $type]) {
        Notification::create([
            'user_id' => $pengaju->id,
            'proposal_id' => $proposal->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => false,
        ]);
    }

    $items = $this->actingAs($pengaju)->get(route('notifications.fetch'))
        ->assertOk()
        ->json();

    expect($items)->toHaveCount(3);
    foreach ($items as $item) {
        expect($item['message'])->not->toContain('Tinggal');
        expect($item)->not->toHaveKey('remaining_text');
    }
});

test('n21: notifikasi keputusan Disetujui dari alur keputusan tidak membawa remaining_text di fetch', function () {
    $pengaju = n21User('pengaju', ['name' => 'Dr. Andi']);
    $admin = n21User('admin', ['name' => 'Admin']);
    $skema = n21Skema();
    $proposal = n21ProposalReviewSelesai($pengaju, $skema);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Disetujui',
    ])->assertRedirect()->assertSessionHas('success');

    $item = n21FetchItem($this, $pengaju, 'Proposal Disetujui');

    expect($item['message'])
        ->toBe('Selamat! Proposal "Proposal untuk diputuskan" telah disetujui.')
        ->not->toContain('Tinggal');
    expect($item)->not->toHaveKey('remaining_text');
});

// --- (a): tandai-satu-baca ---

test('n21: POST tandai-satu-baca menandai notifikasi milik sendiri dan mengembalikan sisa belum-dibaca', function () {
    $user = n21User('pengaju');

    $first = Notification::create([
        'user_id' => $user->id,
        'title' => 'Notifikasi pertama',
        'message' => 'Isi pertama.',
        'type' => 'info',
        'is_read' => false,
    ]);
    $second = Notification::create([
        'user_id' => $user->id,
        'title' => 'Notifikasi kedua',
        'message' => 'Isi kedua.',
        'type' => 'info',
        'is_read' => false,
    ]);

    $this->actingAs($user)->post(route('notifications.markAsRead', $first->id))
        ->assertOk()
        ->assertJson(['status' => 'success', 'unread' => 1]);

    expect($first->fresh()->is_read)->toBeTrue();
    expect($second->fresh()->is_read)->toBeFalse();

    // fetch mencerminkan sudah-dibaca.
    $item = n21FetchItem($this, $user, 'Notifikasi pertama');
    expect($item['is_read'])->toBeTrue();
});

test('n21: tandai-satu-baca menolak notifikasi milik user lain', function () {
    $owner = n21User('pengaju');
    $other = n21User('pengaju');

    $notif = Notification::create([
        'user_id' => $owner->id,
        'title' => 'Bukan milikmu',
        'message' => 'Isi.',
        'type' => 'info',
        'is_read' => false,
    ]);

    $this->actingAs($other)->post(route('notifications.markAsRead', $notif->id))
        ->assertForbidden();

    expect($notif->fresh()->is_read)->toBeFalse();
});

test('n21: tandai-satu-baca untuk id yang tidak ada mengembalikan 404, tamu dialihkan ke login', function () {
    $user = n21User('pengaju');

    // Notifikasi harus benar-benar ada: SubstituteBindings berjalan sebelum
    // middleware auth, jadi tamu yang mem-POST id yang tidak ada mendapat 404
    // (binding gagal) sebelum sempat dialihkan ke login.
    $notif = Notification::create([
        'user_id' => $user->id,
        'title' => 'Notifikasi untuk tamu',
        'message' => 'Isi.',
        'type' => 'info',
        'is_read' => false,
    ]);

    // Tamu (belum login) dialihkan ke login — harus dicek SEBELUM actingAs,
    // karena actingAs bertahan untuk semua request berikutnya dalam tes ini.
    $this->post(route('notifications.markAsRead', $notif->id))->assertRedirect();

    $this->actingAs($user)->post(route('notifications.markAsRead', 999999))
        ->assertNotFound();
});

test('n21: Sudah dibaca semua tetap berfungsi setelah tandai-satu-baca', function () {
    $user = n21User('pengaju');

    $first = Notification::create([
        'user_id' => $user->id,
        'title' => 'Notifikasi pertama',
        'message' => 'Isi pertama.',
        'type' => 'info',
        'is_read' => false,
    ]);
    $second = Notification::create([
        'user_id' => $user->id,
        'title' => 'Notifikasi kedua',
        'message' => 'Isi kedua.',
        'type' => 'info',
        'is_read' => false,
    ]);

    $this->actingAs($user)->post(route('notifications.markAsRead', $first->id))->assertOk();

    $this->actingAs($user)->post(route('notifications.markAllAsRead'))
        ->assertOk()
        ->assertJson(['status' => 'success']);

    expect($first->fresh()->is_read)->toBeTrue();
    expect($second->fresh()->is_read)->toBeTrue();
});
