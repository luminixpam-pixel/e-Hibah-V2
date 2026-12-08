<?php

use App\Models\ActivityLog;
use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Rubrik;
use App\Models\Skema;
use App\Models\User;
use Database\Seeders\RubrikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function f6hUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function f6hSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function f6hProposal(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal lama',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Dikirim',
        'biaya' => 1000000,
    ], $attrs));
}

function f6hPayloadReview(array $attrs = [], array $skor = [4, 4, 4, 4]): array
{
    (new RubrikSeeder)->run();

    $kriterias = Rubrik::where('track', 'penelitian')->firstOrFail()
        ->kriteriaAktif()->get();

    $nilai = [];

    foreach ($kriterias as $posisi => $kriteria) {
        $nilai[$kriteria->id] = $skor[$posisi] ?? 4;
    }

    return array_merge(['nilai' => $nilai, 'komentar' => 'Komentar review uji, minimal dua puluh karakter.'], $attrs);
}

function f6hPayloadSubmit(Skema $skema, Fakultas $fakultas, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pengembangan Sistem E-Hibah',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        // RAB patuh batas per bucket (Tier 2, Tugas B): total Rp6jt —
        // Honorarium 20%, ATK 55%, Perjalanan Dinas 15%, Publikasi 10%.
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 1200000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 3300000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 900000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 600000, 'keterangan' => ''],
        ],
        'anggota' => [],
    ], $override);
}

test('admin bisa membuka halaman audit log dan melihat aktivitas tercatat', function () {
    $admin = f6hUser('admin');
    ActivityLog::create([
        'user_id' => $admin->id,
        'activity' => 'Mengajukan proposal ID 1 (status: Dikirim)',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.audit-log.index'));

    $response->assertOk();
    $response->assertSee('Mengajukan proposal ID 1 (status: Dikirim)');
    $response->assertSee($admin->name);
    $response->assertSee('127.0.0.1');
});

test('pengaju tidak bisa membuka halaman audit log', function () {
    $pengaju = f6hUser('pengaju');

    $response = $this->actingAs($pengaju)->get(route('admin.audit-log.index'));

    $response->assertForbidden();
});

test('lppm tidak bisa membuka halaman audit log', function () {
    $lppm = f6hUser('lppm');

    $response = $this->actingAs($lppm)->get(route('admin.audit-log.index'));

    $response->assertForbidden();
});

test('submit proposal tercatat di audit log', function () {
    Storage::fake('public');
    $pengaju = f6hUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = f6hSkema();
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);

    $response = $this->actingAs($pengaju)
        ->post(route('proposal.store'), f6hPayloadSubmit($skema, $fakultas));

    $response->assertRedirect(route('proposal.index'));

    $proposal = Proposal::where('judul', 'Pengembangan Sistem E-Hibah')->firstOrFail();
    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $pengaju->id,
        'activity' => "Mengajukan proposal ID {$proposal->id} (status: Dikirim)",
    ]);
});

test('submit review tercatat di audit log', function () {
    $pengaju = f6hUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f6hUser('reviewer', ['name' => 'Sinta']);
    $skema = f6hSkema();
    $proposal = f6hProposal($pengaju, $skema, ['status' => 'Sedang Direview']);
    $proposal->reviewers()->sync([$reviewer->id]);

    // Semua nilai 4 (rubrik penelitian): (4/5×15)+(4/5×40)+(4/5×30)+(4/5×15)
    // = 12+32+24+12 = 80 → 80×5 = 400.
    $response = $this->actingAs($reviewer)->post(route('review.simpan', $proposal->id), f6hPayloadReview([
        'catatan' => 'Bagus.',
    ]));

    $response->assertSessionHas('success');
    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $reviewer->id,
        'activity' => "Reviewer mengirim review untuk proposal ID {$proposal->id} (skor: 400)",
    ]);
});

test('verifikasi tercatat di audit log', function () {
    $pengaju = f6hUser('pengaju', ['name' => 'Dr. Andi']);
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $dekan = f6hUser('dekan', ['name' => 'Dekan FTI', 'fakultas_id' => $fakultas->id]);
    $skema = f6hSkema();
    $proposal = f6hProposal($pengaju, $skema);

    $response = $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), [
            'hasil' => 'Lolos',
            'catatan' => 'Berkas lengkap.',
            'pernyataan_tanggung_jawab' => '1',
        ]);

    $response->assertSessionHas('success');
    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $dekan->id,
        'activity' => 'Dekan Dekan FTI mengesahkan proposal "Proposal lama" (Lolos Verifikasi Fakultas)',
    ]);
});
