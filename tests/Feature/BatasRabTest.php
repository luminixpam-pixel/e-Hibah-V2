<?php

// Batas RAB per bucket (Tier 2, Tugas B): penelitian (honor 20%,
// penelitian 55%, perjalanan 15%, luaran 10%) dan PkM (honor 25%
// + sub-batas Honorarium 20%, teknologi minimal 35%, pelatihan 20%,
// perjalanan 15%, lainnya 5%). Denominator persentase adalah total
// RAB proposal itu sendiri, bukan plafon skema. Draft dibebaskan;
// penegakan hanya saat submit/kirim. Aturan PkM diuji di level
// helper/validator langsung karena kategori skema 'PkM' baru dibuat
// di Tugas C — uji submit PkM end-to-end menjadi bagian Tugas C.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Setting;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function brbUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function brbSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function brbPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function brbFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

/**
 * RAB penelitian yang tepat di batas (total Rp10jt): Honorarium 20%,
 * ATK 55%, Perjalanan Dinas 15%, Publikasi 10%.
 */
function brbRabPatuh(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'ATK', 'jumlah' => 5500000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
    ];
}

/**
 * RAB PkM yang tepat di batas (total Rp10jt): honor 25% (Honorarium
 * 20% + Upah dan Jasa 5%), teknologi 35%, pelatihan 20%,
 * perjalanan 15%, lainnya 5%.
 */
function brbRabPkmPatuh(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Upah dan Jasa', 'jumlah' => 500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3500000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Biaya Lainnya', 'jumlah' => 500000, 'keterangan' => ''],
    ];
}

function brbPayloadSubmit(Skema $skema, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pengembangan Sistem E-Hibah',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => brbFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => brbRabPatuh(),
        'anggota' => [],
    ], $override);
}

function brbProposalDraft(User $user, Skema $skema, array $attrs = []): Proposal
{
    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal draft batas RAB',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => brbFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Draft',
        'biaya' => 10000000,
        'file_path' => 'proposal_files/lama.pdf',
    ], $attrs));
}

// --- Komponen + pemetaan ---

test('rab: lima komponen kanonik baru ada di daftar bawaan', function () {
    $bawaan = Setting::komponenRabBawaan();

    expect($bawaan)->toHaveCount(14)
        ->and($bawaan)->toContain('Upah dan Jasa', 'Teknologi dan Intervensi', 'Pelatihan dan Pemberdayaan', 'Biaya Lainnya', 'Seminar Hasil')
        ->and($bawaan)->toContain('Honorarium', 'ATK');
});

test('rab: pemetaan penelitian menempatkan tiap komponen ke tepat satu bucket', function () {
    expect(Setting::kategoriKomponenRab('Honorarium', 'penelitian'))->toBe('honor')
        ->and(Setting::kategoriKomponenRab('Upah dan Jasa', 'penelitian'))->toBe('honor')
        ->and(Setting::kategoriKomponenRab('ATK', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kategoriKomponenRab('Bahan Habis Pakai', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kategoriKomponenRab('Peralatan', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kategoriKomponenRab('Konsumsi', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kategoriKomponenRab('Dokumentasi', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kategoriKomponenRab('Sewa', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kategoriKomponenRab('Teknologi dan Intervensi', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kategoriKomponenRab('Pelatihan dan Pemberdayaan', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kategoriKomponenRab('Biaya Lainnya', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kategoriKomponenRab('Perjalanan Dinas', 'penelitian'))->toBe('perjalanan')
        ->and(Setting::kategoriKomponenRab('Publikasi', 'penelitian'))->toBe('luaran')
        ->and(Setting::kategoriKomponenRab('Seminar Hasil', 'penelitian'))->toBe('luaran')
        // Komponen kustom/tidak dikenal masuk bucket fallback penelitian.
        ->and(Setting::kategoriKomponenRab('Sewa Lab', 'penelitian'))->toBe('penelitian');
});

test('rab: pemetaan pkm menempatkan tiap komponen ke tepat satu bucket', function () {
    expect(Setting::kategoriKomponenRab('Honorarium', 'pkm'))->toBe('honor')
        ->and(Setting::kategoriKomponenRab('Upah dan Jasa', 'pkm'))->toBe('honor')
        ->and(Setting::kategoriKomponenRab('Teknologi dan Intervensi', 'pkm'))->toBe('teknologi')
        ->and(Setting::kategoriKomponenRab('Peralatan', 'pkm'))->toBe('teknologi')
        ->and(Setting::kategoriKomponenRab('Bahan Habis Pakai', 'pkm'))->toBe('teknologi')
        ->and(Setting::kategoriKomponenRab('Pelatihan dan Pemberdayaan', 'pkm'))->toBe('pelatihan')
        ->and(Setting::kategoriKomponenRab('Perjalanan Dinas', 'pkm'))->toBe('perjalanan')
        ->and(Setting::kategoriKomponenRab('Biaya Lainnya', 'pkm'))->toBe('lainnya')
        ->and(Setting::kategoriKomponenRab('ATK', 'pkm'))->toBe('lainnya')
        ->and(Setting::kategoriKomponenRab('Konsumsi', 'pkm'))->toBe('lainnya')
        ->and(Setting::kategoriKomponenRab('Dokumentasi', 'pkm'))->toBe('lainnya')
        ->and(Setting::kategoriKomponenRab('Sewa', 'pkm'))->toBe('lainnya')
        ->and(Setting::kategoriKomponenRab('Publikasi', 'pkm'))->toBe('lainnya')
        ->and(Setting::kategoriKomponenRab('Seminar Hasil', 'pkm'))->toBe('lainnya')
        // Komponen kustom/tidak dikenal masuk bucket fallback lainnya.
        ->and(Setting::kategoriKomponenRab('Sewa Lab', 'pkm'))->toBe('lainnya');
});

test('rab: track ditentukan dari kategori skema', function () {
    expect(Setting::trackDariKategori('PkM'))->toBe('pkm')
        ->and(Setting::trackDariKategori('Pembinaan'))->toBe('penelitian')
        ->and(Setting::trackDariKategori('Kompetisi'))->toBe('penelitian')
        ->and(Setting::trackDariKategori('Khusus'))->toBe('penelitian')
        ->and(Setting::trackDariKategori(null))->toBe('penelitian')
        ->and(Setting::trackSkema(null))->toBe('penelitian')
        ->and(Setting::trackSkema(brbSkema(['kategori' => 'Kompetisi'])))->toBe('penelitian');
});

// --- Penegakan penelitian lewat store() ---

test('rab: submit ditolak bila Honorarium melebihi 20% total RAB', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema, [
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 2500000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 5000000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('error', 'Honorarium Rp 2.500.000 sudah 25% dari total RAB, padahal batasnya 20% (maksimal Rp 2.000.000). Kelebihan Rp 500.000.');
    $this->assertDatabaseCount('proposals', 0);
});

test('rab: submit ditolak bila bucket penelitian melebihi 55% total RAB', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema, [
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 6000000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1000000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('error', 'Penelitian Rp 6.000.000 sudah 60% dari total RAB, padahal batasnya 55% (maksimal Rp 5.500.000). Kelebihan Rp 500.000.');
    $this->assertDatabaseCount('proposals', 0);
});

test('rab: submit ditolak bila perjalanan melebihi 15% total RAB', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema, [
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 5000000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 2000000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('error', 'Perjalanan Dinas Rp 2.000.000 sudah 20% dari total RAB, padahal batasnya 15% (maksimal Rp 1.500.000). Kelebihan Rp 500.000.');
    $this->assertDatabaseCount('proposals', 0);
});

test('rab: submit ditolak bila luaran melebihi 10% total RAB', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema, [
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 5500000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1000000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 1500000, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('error', 'Luaran Rp 1.500.000 sudah 15% dari total RAB, padahal batasnya 10% (maksimal Rp 1.000.000). Kelebihan Rp 500.000.');
    $this->assertDatabaseCount('proposals', 0);
});

test('rab: submit lolos bila tiap bucket tepat di batas', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema));

    $response->assertSessionHas('success');
    $proposal = Proposal::firstOrFail();
    expect($proposal->status)->toBe('Dikirim')
        ->and((float) $proposal->biaya)->toBe(10000000.0);
});

test('rab: draft dengan Honorarium di atas 20% tetap tersimpan', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema, [
        'aksi' => 'draft',
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 9000000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 1000000, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('success');
    expect(Proposal::firstOrFail()->status)->toBe('Draft');
});

// --- Penegakan lewat update() dan tombol Kirim ---

test('rab: kirim dari form edit ditolak bila Honorarium melebihi 20%, simpan draft tetap lolos', function () {
    brbPeriodeAktif();
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();
    $proposal = brbProposalDraft($pengaju, $skema);

    $rabLanggar = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2500000, 'keterangan' => ''],
        ['nama_komponen' => 'ATK', 'jumlah' => 5000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
    ];

    $payload = [
        'aksi' => 'submit',
        'judul' => 'Proposal draft batas RAB',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => $proposal->fakultas_prodi,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'rab' => $rabLanggar,
        'anggota' => [],
    ];

    $response = $this->actingAs($pengaju)->put(route('proposal.update', $proposal->id), $payload);

    $response->assertSessionHas('error', 'Honorarium Rp 2.500.000 sudah 25% dari total RAB, padahal batasnya 20% (maksimal Rp 2.000.000). Kelebihan Rp 500.000.');
    expect($proposal->fresh()->status)->toBe('Draft');

    $response = $this->actingAs($pengaju)->put(route('proposal.update', $proposal->id), array_merge($payload, ['aksi' => 'draft']));

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Draft');
});

test('rab: tombol Kirim menolak draft yang Honorarium-nya melebihi 20%', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();

    // Draft dengan RAB melanggar batas tersimpan dulu (draft dibebaskan).
    $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema, [
        'aksi' => 'draft',
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 2500000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 5000000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
        ],
    ]))->assertSessionHas('success');

    $proposal = Proposal::firstOrFail();

    $response = $this->actingAs($pengaju)->post(route('proposal.kirim', $proposal->id));

    $response->assertSessionHas('error', 'Honorarium Rp 2.500.000 sudah 25% dari total RAB, padahal batasnya 20% (maksimal Rp 2.000.000). Kelebihan Rp 500.000.');
    expect($proposal->fresh()->status)->toBe('Draft');
});

test('rab: tombol Kirim lolos bila RAB draft patuh batas', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();

    $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema, ['aksi' => 'draft']))
        ->assertSessionHas('success');

    $proposal = Proposal::firstOrFail();

    $response = $this->actingAs($pengaju)->post(route('proposal.kirim', $proposal->id));

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Dikirim');
});

// --- Komponen kustom (bucket fallback) ---

test('rab: komponen kustom dihitung ke bucket penelitian dan ditolak bila melebihi 55%', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();
    Setting::create(['key' => 'rab_komponen_kustom', 'value' => '["Sewa Lab"]']);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema, [
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
            ['nama_komponen' => 'Sewa Lab', 'jumlah' => 6000000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1000000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('error', 'Penelitian Rp 6.000.000 sudah 60% dari total RAB, padahal batasnya 55% (maksimal Rp 5.500.000). Kelebihan Rp 500.000.');
    $this->assertDatabaseCount('proposals', 0);
});

test('rab: komponen kustom lolos bila bucket penelitiannya tetap dalam batas', function () {
    brbPeriodeAktif();
    Storage::fake('public');
    $pengaju = brbUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = brbSkema();
    Setting::create(['key' => 'rab_komponen_kustom', 'value' => '["Sewa Lab"]']);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), brbPayloadSubmit($skema, [
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
            ['nama_komponen' => 'Sewa Lab', 'jumlah' => 2000000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 3500000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('success');
    expect(Proposal::firstOrFail()->status)->toBe('Dikirim');
});

// --- Aturan PkM di level helper/validator langsung ---
// (Skema kategori 'PkM' baru dibuat di Tugas C, jadi belum ada jalur
// submit end-to-end untuk PkM di tugas ini.)

test('rab: pkm lolos bila tiap aturan tepat di batas', function () {
    expect(Setting::cekBatasRab(brbRabPkmPatuh(), 'pkm'))->toBeNull();
});

test('rab: pkm ditolak bila honorarium dan upah/jasa melebihi 25%', function () {
    $rab = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2500000, 'keterangan' => ''],
        ['nama_komponen' => 'Upah dan Jasa', 'jumlah' => 500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3500000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Biaya Lainnya', 'jumlah' => 500000, 'keterangan' => ''],
    ];

    expect(Setting::cekBatasRab($rab, 'pkm'))
        ->toBe('Honorarium dan Upah/Jasa Rp 3.000.000 sudah 30% dari total RAB, padahal batasnya 25% (maksimal Rp 2.500.000). Kelebihan Rp 500.000.');
});

test('rab: pkm ditolak bila Honorarium saja melebihi sub-batas 20%', function () {
    $rab = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3500000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Biaya Lainnya', 'jumlah' => 500000, 'keterangan' => ''],
    ];

    // Bucket honor 25% masih lolos, tetapi Honorarium saja 25% > 20%.
    expect(Setting::cekBatasRab($rab, 'pkm'))
        ->toBe('Honorarium Rp 2.500.000 sudah 25% dari total RAB, padahal batasnya 20% (maksimal Rp 2.000.000). Kelebihan Rp 500.000.');
});

test('rab: pkm ditolak bila teknologi di bawah minimal 35%', function () {
    // Jumlah batas maks semua bucket lain tepat 100%, jadi teknologi
    // di bawah 35% mau tidak mau membuat bucket lainnya ikut penuh;
    // aturan teknologi dicek lebih dulu (urutan kedua) sehingga
    // pesan yang keluar adalah pesan teknologi.
    $rab = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Upah dan Jasa', 'jumlah' => 500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3000000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Biaya Lainnya', 'jumlah' => 1000000, 'keterangan' => ''],
    ];

    expect(Setting::cekBatasRab($rab, 'pkm'))
        ->toBe('Teknologi dan Intervensi Rp 3.000.000 baru 30% dari total RAB, padahal minimalnya 35% (minimal Rp 3.500.000). Kurang Rp 500.000.');
});

test('rab: pkm ditolak bila pelatihan melebihi 20%', function () {
    $rab = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Upah dan Jasa', 'jumlah' => 500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3500000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2500000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
    ];

    expect(Setting::cekBatasRab($rab, 'pkm'))
        ->toBe('Pelatihan dan Pemberdayaan Rp 2.500.000 sudah 25% dari total RAB, padahal batasnya 20% (maksimal Rp 2.000.000). Kelebihan Rp 500.000.');
});

test('rab: pkm ditolak bila perjalanan melebihi 15%', function () {
    $rab = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Upah dan Jasa', 'jumlah' => 500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3500000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 2000000, 'keterangan' => ''],
    ];

    expect(Setting::cekBatasRab($rab, 'pkm'))
        ->toBe('Perjalanan Dinas Rp 2.000.000 sudah 20% dari total RAB, padahal batasnya 15% (maksimal Rp 1.500.000). Kelebihan Rp 500.000.');
});

test('rab: pkm ditolak bila biaya lainnya melebihi 5%', function () {
    $rab = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Upah dan Jasa', 'jumlah' => 500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3500000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1000000, 'keterangan' => ''],
        ['nama_komponen' => 'Biaya Lainnya', 'jumlah' => 1000000, 'keterangan' => ''],
    ];

    expect(Setting::cekBatasRab($rab, 'pkm'))
        ->toBe('Biaya Lainnya Rp 1.000.000 sudah 10% dari total RAB, padahal batasnya 5% (maksimal Rp 500.000). Kelebihan Rp 500.000.');
});

// --- Daftar nama komponen RAB di form (T4 uji manual regresi #12) ---

test('rab: halaman create menampilkan daftar nama komponen RAB per bucket dengan batasnya', function () {
    brbPeriodeAktif();
    $user = brbUser('pengaju');
    brbSkema();

    $response = $this->actingAs($user)->get(route('proposal.create'));

    $response->assertOk();
    // Form RAB tipe lama + loading bar (20 Des 2026): tabel
    // komponen yang diizinkan per kelompok, label kelompok dan
    // lencana batasnya di sel terpisah, bar posisi terhadap batas,
    // tombol tambah komponen generik — bukan bagian per pos besar.
    $response->assertSee('Komponen yang diizinkan per kelompok biaya');
    $response->assertSee('Posisi terhadap batas');
    $response->assertSee('Tambah Komponen');
    $response->assertDontSee('tambah komponen dari kelompoknya');
    // Pemetaan server (Setting::batasRab, track penelitian): Publikasi
    // → Luaran (bukan Penelitian seperti tertulis di laporan uji),
    // Pelatihan dan Pemberdayaan → Penelitian.
    $response->assertSee('Publikasi');
    $response->assertSee('<td class="fw-semibold">Luaran</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 10%</span>', false);
    $response->assertSee('Pelatihan dan Pemberdayaan');
    $response->assertSee('<td class="fw-semibold">Penelitian</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 55%</span>', false);
    $response->assertSee('<td class="fw-semibold">Honorarium</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 20%</span>', false);
    $response->assertSee('<td class="fw-semibold">Perjalanan Dinas</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 15%</span>', false);
});

test('rab: halaman edit menampilkan daftar nama komponen RAB yang sama', function () {
    brbPeriodeAktif();
    $user = brbUser('pengaju');
    $skema = brbSkema();
    $draft = brbProposalDraft($user, $skema);

    $response = $this->actingAs($user)->get(route('proposal.edit', $draft->id));

    $response->assertOk();
    $response->assertSee('Komponen yang diizinkan per kelompok biaya');
    $response->assertSee('<td class="fw-semibold">Luaran</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 10%</span>', false);
    $response->assertSee('<td class="fw-semibold">Penelitian</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 55%</span>', false);
});

// --- T4a + T4b uji manual #13 (30 Nov 2026 sore) ---

test('rab: pkm ditolak bila Honorarium saja 22% walau bucket honor masih di bawah 25%', function () {
    // Bucket honor 22% lolos dari maks 25%, tetapi Honorarium saja
    // 22% melanggar sub-batas 20% — pesan yang keluar HARUS pesan
    // sub-batas 20%, bukan pesan bucket 25%. Inilah sumber laporan
    // T4b: daftar hanya menulis maks bucket 25% sehingga peringatan
    // 20% terasa salah, padahal penegakannya benar (panduan PkM:
    // honor tim maks 20%, sedangkan 25% adalah batas gabungan
    // Honorarium + Upah dan Jasa).
    $rab = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2200000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3800000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Biaya Lainnya', 'jumlah' => 500000, 'keterangan' => ''],
    ];

    expect(Setting::cekBatasRab($rab, 'pkm'))
        ->toBe('Honorarium Rp 2.200.000 sudah 22% dari total RAB, padahal batasnya 20% (maksimal Rp 2.000.000). Kelebihan Rp 200.000.');
});

test('rab: halaman create track pkm menampilkan sub-batas Honorarium 20% di daftar komponen', function () {
    brbPeriodeAktif();
    $user = brbUser('pengaju');
    brbSkema(['kategori' => 'PkM', 'bidang' => null, 'jalur' => Skema::JALUR_FAKULTAS, 'plafon' => 15000000]);

    $response = $this->actingAs($user)->get(route('proposal.create'));

    $response->assertOk();
    $response->assertSee('Komponen yang diizinkan per kelompok biaya');
    // T4b: label kelompok harus jujur soal sub-batas, bukan hanya
    // maks bucket.
    $response->assertSee('<td class="fw-semibold">Honorarium dan Upah/Jasa</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 25%; Honorarium saja maks 20%</span>', false);
    $response->assertSee('<td class="fw-semibold">Teknologi dan Intervensi</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">min 35%</span>', false);
    $response->assertSee('<td class="fw-semibold">Pelatihan dan Pemberdayaan</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 20%</span>', false);
    $response->assertSee('<td class="fw-semibold">Perjalanan Dinas</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 15%</span>', false);
    $response->assertSee('<td class="fw-semibold">Biaya Lainnya</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 5%</span>', false);
    // T4a: data fallback label saran (BATAS_RAB_AWAL) ter-render di
    // halaman supaya sufiks bucket tetap tampil walau skema belum
    // dipilih. Isi dropdown saran sendiri dirender JS sehingga hanya
    // bisa dicek manual di browser.
    $response->assertSee('BATAS_RAB_AWAL', false);
});

test('rab: halaman edit track pkm menampilkan sub-batas Honorarium 20% di daftar komponen', function () {
    brbPeriodeAktif();
    $user = brbUser('pengaju');
    $skema = brbSkema(['kategori' => 'PkM', 'bidang' => null, 'jalur' => Skema::JALUR_FAKULTAS, 'plafon' => 15000000]);
    $draft = brbProposalDraft($user, $skema);

    $response = $this->actingAs($user)->get(route('proposal.edit', $draft->id));

    $response->assertOk();
    $response->assertSee('Komponen yang diizinkan per kelompok biaya');
    $response->assertSee('<td class="fw-semibold">Honorarium dan Upah/Jasa</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 25%; Honorarium saja maks 20%</span>', false);
    $response->assertSee('<td class="fw-semibold">Teknologi dan Intervensi</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">min 35%</span>', false);
});

test('rab: halaman create track penelitian tidak menampilkan sub-batas honor PkM', function () {
    brbPeriodeAktif();
    $user = brbUser('pengaju');
    brbSkema();

    $response = $this->actingAs($user)->get(route('proposal.create'));

    $response->assertOk();
    $response->assertSee('<td class="fw-semibold">Honorarium</td>', false);
    $response->assertSee('<span class="rab-kelompok-batas">maks 20%</span>', false);
    $response->assertDontSee('Honorarium saja maks 20%');
});
