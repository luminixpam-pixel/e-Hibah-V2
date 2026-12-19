<?php

// Batas persentase RAB bisa diubah admin (Batch 2, C2): angka batas
// dibaca dari settings (key rab_batas_penelitian / rab_batas_pkm,
// JSON bucket => persen); bila key belum ada atau isinya tidak valid,
// dipakai nilai bawaan panduan. Pemetaan komponen ke bucket tidak
// berubah — hanya angkanya yang bisa diatur lewat
// POST /admin/setelan/batas-rab.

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

function aprUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function aprSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function aprSkemaPkm(array $attrs = []): Skema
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

function aprPeriode(array $attrs = []): HibahPeriod
{
    return HibahPeriod::create(array_merge([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ], $attrs));
}

function aprPeriodePkm(): HibahPeriod
{
    return aprPeriode(['nama' => 'Periode PkM', 'track' => 'pkm']);
}

function aprFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

/**
 * RAB penelitian total Rp10jt dengan Honorarium 25%: ATK 50%,
 * Perjalanan Dinas 15%, Publikasi 10% — semua bucket lain patuh,
 * jadi hanya aturan honor yang menentukan lolos/tidaknya.
 */
function aprRabHonor25(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2500000, 'keterangan' => ''],
        ['nama_komponen' => 'ATK', 'jumlah' => 5000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
    ];
}

function aprPayloadSubmit(Skema $skema, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pengembangan Sistem E-Hibah',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => aprFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => aprRabHonor25(),
        'anggota' => [],
    ], $override);
}

/**
 * RAB PkM total Rp10jt dengan teknologi 30%: honor 25% (Honorarium
 * 20% + Upah dan Jasa 5%), pelatihan 20%, perjalanan 15%, lainnya
 * 10%. Di bawah batas bawaan hanya aturan teknologi yang dilanggar
 * lebih dulu (dicek sebelum lainnya); setelah min teknologi
 * diturunkan ke 20% dan maks lainnya dinaikkan ke 10%, semua lolos.
 */
function aprRabPkmTek30(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Upah dan Jasa', 'jumlah' => 500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3000000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Biaya Lainnya', 'jumlah' => 1000000, 'keterangan' => ''],
    ];
}

function aprPkmFieldLengkap(): array
{
    return [
        'jalur_koordinasi' => 'Fakultas/SPS',
        'mitra_nama' => 'Puskesmas Kelurahan Sukamaju',
        'mitra_kontribusi' => 'Menyediakan tempat kegiatan dan mendata warga sasaran.',
        'surat_mitra' => UploadedFile::fake()->create('surat-mitra.pdf', 100, 'application/pdf'),
        'sdg' => 'SDG 3 – Kehidupan Sehat dan Sejahtera',
        'sdg_target' => 'Target 3.4',
        'tema_unggulan' => 'Urban Community Health & Disease Prevention',
        'mahasiswa_jumlah' => 3,
        'mahasiswa_peran' => 'Survei baseline, pendampingan warga, dan pengolahan data.',
    ];
}

function aprPayloadPkmSubmit(Skema $skema, Fakultas $fakultas, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pemberdayaan Kader Posyandu Digital',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => aprRabPkmTek30(),
        'anggota' => [],
    ], aprPkmFieldLengkap(), $override);
}

/**
 * Payload lengkap endpoint batas RAB (kedua track wajib lengkap).
 */
function aprBatasRabPayload(array $penelitian = [], array $pkm = []): array
{
    return [
        'penelitian' => array_merge(['honor' => 20, 'penelitian' => 55, 'perjalanan' => 15, 'luaran' => 10], $penelitian),
        'pkm' => array_merge(['honor' => 25, 'honor_sub' => 20, 'teknologi' => 35, 'pelatihan' => 20, 'perjalanan' => 15, 'lainnya' => 5], $pkm),
    ];
}

// --- (a) Tanpa settings: batas bawaan ditegakkan ---

test('batas-rab: tanpa settings, Honorarium 25% ditolak dengan batas bawaan 20%', function () {
    aprPeriode();
    Storage::fake('public');
    $pengaju = aprUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = aprSkema();

    expect(Setting::batasRab('penelitian')['aturan'][0]['maks'])->toBe(20);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), aprPayloadSubmit($skema));

    $response->assertSessionHas('error', 'Honorarium Rp 2.500.000 sudah 25% dari total RAB, padahal batasnya 20% (maksimal Rp 2.000.000). Kelebihan Rp 500.000.');
    $this->assertDatabaseCount('proposals', 0);
});

test('batas-rab: settings berisi JSON tidak valid / tidak lengkap / di luar 0–100 kembali ke batas bawaan', function () {
    Setting::create(['key' => 'rab_batas_penelitian', 'value' => '{bukan json']);

    expect(Setting::batasRab('penelitian')['aturan'][0]['maks'])->toBe(20);

    Setting::where('key', 'rab_batas_penelitian')->update(['value' => '{"honor":20}']);

    expect(Setting::batasRab('penelitian')['aturan'][0]['maks'])->toBe(20);

    Setting::where('key', 'rab_batas_penelitian')->update(['value' => '{"honor":150,"penelitian":55,"perjalanan":15,"luaran":10}']);

    expect(Setting::batasRab('penelitian')['aturan'][0]['maks'])->toBe(20);

    Setting::where('key', 'rab_batas_penelitian')->update(['value' => '{"honor":10.5,"penelitian":55,"perjalanan":15,"luaran":10}']);

    expect(Setting::batasRab('penelitian')['aturan'][0]['maks'])->toBe(20);
});

// --- Form + endpoint admin ---

test('batas-rab: halaman setelan menampilkan form batas RAB dengan nilai bawaan', function () {
    $admin = aprUser('admin');

    $response = $this->actingAs($admin)->get(route('admin.settings.index'));

    $response->assertOk();
    $response->assertSee('Batas Persentase RAB');
    $response->assertSee('name="penelitian[honor]"', false);
    $response->assertSee('name="pkm[teknologi]"', false);
});

test('batas-rab: pengaju tidak bisa mengubah batas RAB', function () {
    $pengaju = aprUser('pengaju');

    $response = $this->actingAs($pengaju)->post(route('admin.settings.batas-rab'), aprBatasRabPayload(['honor' => 10]));

    $response->assertForbidden();
    $this->assertDatabaseMissing('settings', ['key' => 'rab_batas_penelitian']);
});

// --- (b) Batas honor penelitian diturunkan ke 10% ---

test('batas-rab: admin menurunkan batas honor penelitian ke 10% lalu submit Honorarium 25% ditolak dengan pesan 10%', function () {
    aprPeriode();
    Storage::fake('public');
    $admin = aprUser('admin');
    $pengaju = aprUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = aprSkema();

    $response = $this->actingAs($admin)->post(route('admin.settings.batas-rab'), aprBatasRabPayload(['honor' => 10]));

    $response->assertRedirect();
    $response->assertSessionHas('success');
    $this->assertDatabaseHas('settings', ['key' => 'rab_batas_penelitian', 'value' => '{"honor":10,"penelitian":55,"perjalanan":15,"luaran":10}']);
    expect(Setting::batasRab('penelitian')['aturan'][0]['maks'])->toBe(10);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), aprPayloadSubmit($skema));

    $response->assertSessionHas('error', 'Honorarium Rp 2.500.000 sudah 25% dari total RAB, padahal batasnya 10% (maksimal Rp 1.000.000). Kelebihan Rp 1.500.000.');
    $this->assertDatabaseCount('proposals', 0);

    // Contoh literal dari spesifikasi: Honorarium 15% juga ditolak
    // dengan pesan batas 10% (aturan honor dicek pertama, jadi pesan
    // yang keluar adalah pesan honor walau bucket lain ikut lewat).
    $rab15 = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'ATK', 'jumlah' => 5500000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Publikasi', 'jumlah' => 1500000, 'keterangan' => ''],
    ];

    expect(Setting::cekBatasRab($rab15, 'penelitian'))
        ->toBe('Honorarium Rp 1.500.000 sudah 15% dari total RAB, padahal batasnya 10% (maksimal Rp 1.000.000). Kelebihan Rp 500.000.');
});

// --- (c) Batas honor penelitian dinaikkan ke 40% ---

test('batas-rab: admin menaikkan batas honor penelitian ke 40% lalu submit Honorarium 25% lolos dan berstatus Dikirim', function () {
    aprPeriode();
    Storage::fake('public');
    $admin = aprUser('admin');
    $pengaju = aprUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = aprSkema();

    $this->actingAs($admin)->post(route('admin.settings.batas-rab'), aprBatasRabPayload(['honor' => 40]))
        ->assertSessionHas('success');

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), aprPayloadSubmit($skema));

    $response->assertSessionHas('success');
    expect(Proposal::firstOrFail()->status)->toBe('Dikirim');
});

// --- (d) Input tidak valid ditolak dan batas tersimpan tidak berubah ---

test('batas-rab: input 150, -5, dan non-angka ditolak dan batas tersimpan tidak berubah', function () {
    $admin = aprUser('admin');

    $this->actingAs($admin)->post(route('admin.settings.batas-rab'), aprBatasRabPayload(['honor' => 30]))
        ->assertSessionHas('success');
    expect(Setting::where('key', 'rab_batas_penelitian')->first()->value)
        ->toBe('{"honor":30,"penelitian":55,"perjalanan":15,"luaran":10}');

    $response = $this->actingAs($admin)->post(route('admin.settings.batas-rab'), aprBatasRabPayload(['honor' => 150]));

    $response->assertSessionHasErrors('penelitian.honor');

    $response = $this->actingAs($admin)->post(route('admin.settings.batas-rab'), aprBatasRabPayload(['honor' => -5]));

    $response->assertSessionHasErrors('penelitian.honor');

    $response = $this->actingAs($admin)->post(route('admin.settings.batas-rab'), aprBatasRabPayload(['honor' => 'abc']));

    $response->assertSessionHasErrors('penelitian.honor');

    expect(Setting::where('key', 'rab_batas_penelitian')->first()->value)
        ->toBe('{"honor":30,"penelitian":55,"perjalanan":15,"luaran":10}');
    expect(Setting::batasRab('penelitian')['aturan'][0]['maks'])->toBe(30);

    // Batas bawaan juga tidak berubah bila belum ada baris tersimpan:
    // input tidak valid tidak membuat baris baru.
    Setting::where('key', 'rab_batas_pkm')->delete();

    $response = $this->actingAs($admin)->post(route('admin.settings.batas-rab'), aprBatasRabPayload([], ['teknologi' => 150]));

    $response->assertSessionHasErrors('pkm.teknologi');
    $this->assertDatabaseMissing('settings', ['key' => 'rab_batas_pkm']);
    expect(Setting::batasRab('pkm')['aturan'][1]['min'])->toBe(35);
});

// --- (e) Track PkM bisa diatur sendiri, independen dari penelitian ---

test('batas-rab: batas PkM independen — min teknologi diturunkan lalu submit PkM yang tadinya ditolak kini lolos', function () {
    Storage::fake('public');
    $admin = aprUser('admin');
    $pengaju = aprUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = aprSkemaPkm();
    $fakultas = aprFakultas();
    aprPeriodePkm();

    // Bawaan: teknologi 30% < min 35% → ditolak dengan pesan teknologi.
    $response = $this->actingAs($pengaju)->post(route('proposal.store'), aprPayloadPkmSubmit($skema, $fakultas));

    $response->assertSessionHas('error', 'Teknologi dan Intervensi Rp 3.000.000 baru 30% dari total RAB, padahal minimalnya 35% (minimal Rp 3.500.000). Kurang Rp 500.000.');
    expect(Proposal::count())->toBe(0);

    // Admin menurunkan min teknologi PkM ke 20% dan menaikkan maks
    // lainnya ke 10% (RAB ini memakai lainnya 10%); batas penelitian
    // tidak ikut berubah.
    $this->actingAs($admin)->post(route('admin.settings.batas-rab'), aprBatasRabPayload([], ['teknologi' => 20, 'lainnya' => 10]))
        ->assertSessionHas('success');

    expect(Setting::batasRab('pkm')['aturan'][1]['min'])->toBe(20);
    expect(Setting::batasRab('pkm')['aturan'][4]['maks'])->toBe(10);
    expect(Setting::batasRab('penelitian')['aturan'][0]['maks'])->toBe(20);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), aprPayloadPkmSubmit($skema, $fakultas));

    $response->assertSessionHas('success');
    expect(Proposal::where('judul', 'Pemberdayaan Kader Posyandu Digital')->firstOrFail()->status)->toBe('Dikirim');
});

test('batas-rab: sub-batas Honorarium PkM bisa diubah sendiri tanpa mengubah batas gabungan honor', function () {
    Setting::create(['key' => 'rab_batas_pkm', 'value' => '{"honor":25,"honor_sub":30,"teknologi":35,"pelatihan":20,"perjalanan":15,"lainnya":5}']);

    $batas = Setting::batasRab('pkm');

    expect($batas['aturan'][0]['maks'])->toBe(25)
        ->and($batas['aturan'][0]['subBatas']['maks'])->toBe(30);

    // Honorarium 25% kini lolos sub-batas 30% (bucket honor 25%
    // juga tepat di batas) — RAB patuh PkM lainnya tetap ditegakkan.
    $rab = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2500000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3500000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Biaya Lainnya', 'jumlah' => 500000, 'keterangan' => ''],
    ];

    expect(Setting::cekBatasRab($rab, 'pkm'))->toBeNull();
});
