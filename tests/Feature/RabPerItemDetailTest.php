<?php

// RAB per item detail (Batch 2, C1): satuan, volume, dan harga
// satuan per baris RAB. Bila volume dan harga satuan keduanya
// terisi, jumlah tersimpan dihitung sebagai volume x harga satuan
// (dibulatkan ke rupiah); bila tidak, jumlah input dipakai apa
// adanya (kompatibel dengan baris RAB lama). Validasi numerik
// volume/harga satuan hanya saat submit; draft dibebaskan dari
// cek batas per bucket (selaras dengan cek plafon).

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\RabItem;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function rpdUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function rpdSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function rpdPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function rpdFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

/**
 * RAB penelitian yang tepat di batas (total Rp10jt) bila dihitung
 * dari volume x harga satuan: Honorarium 20%, ATK 55%,
 * Perjalanan Dinas 15%, Publikasi 10%. Kolom `jumlah` sengaja
 * diisi 1 (salah) di tiap baris — bukti server menghitung ulang
 * jumlah dari volume x harga satuan, bukan memakai input jumlah.
 */
function rpdRabTerhitungPatuh(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'satuan' => 'paket', 'volume' => 20, 'harga_satuan' => 100000, 'jumlah' => 1, 'keterangan' => ''],
        ['nama_komponen' => 'ATK', 'satuan' => 'paket', 'volume' => 11, 'harga_satuan' => 500000, 'jumlah' => 1, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'satuan' => 'kegiatan', 'volume' => 3, 'harga_satuan' => 500000, 'jumlah' => 1, 'keterangan' => ''],
        ['nama_komponen' => 'Publikasi', 'satuan' => 'dokumen', 'volume' => 2, 'harga_satuan' => 500000, 'jumlah' => 1, 'keterangan' => ''],
    ];
}

function rpdPayloadSubmit(Skema $skema, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pengembangan Sistem E-Hibah',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => rpdFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => rpdRabTerhitungPatuh(),
        'anggota' => [],
    ], $override);
}

test('rab per item: submit menghitung jumlah dari volume x harga satuan', function () {
    rpdPeriodeAktif();
    Storage::fake('public');
    $pengaju = rpdUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = rpdSkema();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), rpdPayloadSubmit($skema));

    $response->assertSessionHas('success');
    $proposal = Proposal::firstOrFail();
    expect($proposal->status)->toBe('Dikirim')
        ->and((float) $proposal->biaya)->toBe(10000000.0);

    $honorarium = RabItem::where('proposal_id', $proposal->id)->where('nama_komponen', 'Honorarium')->firstOrFail();
    expect($honorarium->satuan)->toBe('paket')
        ->and((float) $honorarium->volume)->toBe(20.0)
        ->and((float) $honorarium->harga_satuan)->toBe(100000.0)
        ->and((float) $honorarium->jumlah)->toBe(2000000.0);

    $atk = RabItem::where('proposal_id', $proposal->id)->where('nama_komponen', 'ATK')->firstOrFail();
    expect((float) $atk->jumlah)->toBe(5500000.0);

    $perjalanan = RabItem::where('proposal_id', $proposal->id)->where('nama_komponen', 'Perjalanan Dinas')->firstOrFail();
    expect((float) $perjalanan->jumlah)->toBe(1500000.0);

    $publikasi = RabItem::where('proposal_id', $proposal->id)->where('nama_komponen', 'Publikasi')->firstOrFail();
    expect((float) $publikasi->jumlah)->toBe(1000000.0);
});

test('rab per item: submit ditolak bila volume negatif', function () {
    rpdPeriodeAktif();
    Storage::fake('public');
    $pengaju = rpdUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = rpdSkema();

    $rab = rpdRabTerhitungPatuh();
    $rab[0]['volume'] = -5;

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), rpdPayloadSubmit($skema, ['rab' => $rab]));

    $response->assertSessionHasErrors(['rab.0.volume' => 'Volume RAB tidak boleh kurang dari 0.']);
    $this->assertDatabaseCount('proposals', 0);
});

test('rab per item: submit ditolak bila harga satuan negatif', function () {
    rpdPeriodeAktif();
    Storage::fake('public');
    $pengaju = rpdUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = rpdSkema();

    $rab = rpdRabTerhitungPatuh();
    $rab[0]['harga_satuan'] = -1000;

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), rpdPayloadSubmit($skema, ['rab' => $rab]));

    $response->assertSessionHasErrors(['rab.0.harga_satuan' => 'Harga satuan RAB tidak boleh kurang dari 0.']);
    $this->assertDatabaseCount('proposals', 0);
});

test('rab per item: draft tersimpan tanpa cek batas walau honorarium terhitung di atas 20%', function () {
    rpdPeriodeAktif();
    Storage::fake('public');
    $pengaju = rpdUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = rpdSkema();

    // Honorarium terhitung 10 x 500.000 = 5jt dari total 6jt (83%),
    // jauh di atas batas 20% — sebagai draft harus tetap tersimpan.
    $response = $this->actingAs($pengaju)->post(route('proposal.store'), rpdPayloadSubmit($skema, [
        'aksi' => 'draft',
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'satuan' => 'paket', 'volume' => 10, 'harga_satuan' => 500000, 'jumlah' => 1, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'satuan' => 'paket', 'volume' => 2, 'harga_satuan' => 500000, 'jumlah' => 1, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('success');
    $proposal = Proposal::firstOrFail();
    expect($proposal->status)->toBe('Draft')
        ->and((float) $proposal->biaya)->toBe(6000000.0);

    $honorarium = RabItem::where('proposal_id', $proposal->id)->where('nama_komponen', 'Honorarium')->firstOrFail();
    expect((float) $honorarium->volume)->toBe(10.0)
        ->and((float) $honorarium->harga_satuan)->toBe(500000.0)
        ->and((float) $honorarium->jumlah)->toBe(5000000.0);
});

test('rab per item: submit ditolak bila Honorarium terhitung melebihi 20% total RAB', function () {
    rpdPeriodeAktif();
    Storage::fake('public');
    $pengaju = rpdUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = rpdSkema();

    // Jumlah input mentah tepat di batas (20% / 55% / 15% / 10%
    // dari Rp10jt) — bila cek batas memakai jumlah mentah, submit
    // lolos. Jumlah terhitung membuat Honorarium 10 x 300.000 =
    // Rp3.000.000 (30%) sehingga harus ditolak.
    $response = $this->actingAs($pengaju)->post(route('proposal.store'), rpdPayloadSubmit($skema, [
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'satuan' => 'paket', 'volume' => 10, 'harga_satuan' => 300000, 'jumlah' => 2000000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'satuan' => 'paket', 'volume' => 11, 'harga_satuan' => 500000, 'jumlah' => 5500000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'satuan' => 'kegiatan', 'volume' => 2, 'harga_satuan' => 500000, 'jumlah' => 1500000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'satuan' => 'dokumen', 'volume' => 1, 'harga_satuan' => 500000, 'jumlah' => 1000000, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('error', 'Honorarium Rp 3.000.000 sudah 30% dari total RAB, padahal batasnya 20% (maksimal Rp 2.000.000). Kelebihan Rp 1.000.000.');
    $this->assertDatabaseCount('proposals', 0);
});

test('rab per item: halaman tinjau menampilkan rincian satuan volume harga satuan', function () {
    $pengaju = rpdUser('pengaju', ['name' => 'Dr. Andi']);
    $dekan = rpdUser('dekan', ['name' => 'Dekan FTI', 'fakultas_id' => rpdFakultas()->id]);
    $skema = rpdSkema();

    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal rincian RAB',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => rpdFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Dikirim',
        'biaya' => 6500000,
        'file_path' => 'proposal_files/contoh.pdf',
    ]);
    $proposal->rabItems()->create([
        'nama_komponen' => 'Honorarium',
        'satuan' => 'paket',
        'volume' => 10,
        'harga_satuan' => 100000,
        'jumlah' => 1000000,
        'keterangan' => '',
    ]);
    // Baris lama tanpa rincian per item tetap tampil (kolom '-').
    $proposal->rabItems()->create([
        'nama_komponen' => 'ATK',
        'satuan' => null,
        'volume' => null,
        'harga_satuan' => null,
        'jumlah' => 5500000,
        'keterangan' => '',
    ]);

    $response = $this->actingAs($dekan)->get(route('proposal.tinjau', $proposal->id));

    $response->assertOk()
        ->assertSee('Rincian RAB')
        ->assertSee('Satuan')
        ->assertSee('Volume')
        ->assertSee('Harga Satuan')
        ->assertSee('Honorarium')
        ->assertSee('paket')
        ->assertSee('Rp 100.000')
        ->assertSee('Rp 1.000.000')
        ->assertSee('ATK')
        ->assertSee('Rp 5.500.000');
});

// --- Satuan RAB sebagai dropdown (perubahan 8 Des 2026) ---

test('rab: halaman create menampilkan satuan sebagai dropdown berisi 20 opsi', function () {
    rpdPeriodeAktif();
    $user = rpdUser('pengaju');
    rpdSkema();

    $response = $this->actingAs($user)->get(route('proposal.create'));

    $response->assertOk();
    $response->assertSee('name="rab[0][satuan]"', false);
    $response->assertSee('<option value="">-- Pilih satuan --</option>', false);
    foreach (Proposal::SATUAN_RAB as $satuan) {
        $response->assertSee('<option value="'.$satuan.'">'.$satuan.'</option>', false);
    }
    // Isian teks bebas lama sudah tidak ada lagi.
    $response->assertDontSee('Satuan (mis. paket)');
});

test('rab: halaman edit tetap menampilkan nilai satuan lama di luar daftar', function () {
    rpdPeriodeAktif();
    $pengaju = rpdUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = rpdSkema();

    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal satuan lama',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => rpdFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Draft',
        'biaya' => 1000000,
    ]);
    $proposal->rabItems()->create([
        'nama_komponen' => 'Publikasi',
        'satuan' => 'artikel',
        'volume' => 2,
        'harga_satuan' => 500000,
        'jumlah' => 1000000,
        'keterangan' => '',
    ]);

    $response = $this->actingAs($pengaju)->get(route('proposal.edit', $proposal->id));

    $response->assertOk();
    // Nilai lama 'artikel' (teks bebas sebelum perubahan) tetap
    // tampil sebagai opsi terpilih, bukan hilang/blank.
    $response->assertSee('<option value="artikel" selected>artikel (nilai lama)</option>', false);
    $response->assertSee('<option value="dokumen">dokumen</option>', false);
});

test('rab per item: submit ditolak bila satuan di luar daftar opsi', function () {
    rpdPeriodeAktif();
    Storage::fake('public');
    $pengaju = rpdUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = rpdSkema();

    $rab = rpdRabTerhitungPatuh();
    $rab[3]['satuan'] = 'lusin';

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), rpdPayloadSubmit($skema, ['rab' => $rab]));

    $response->assertSessionHasErrors(['rab.3.satuan' => 'Satuan RAB harus dipilih dari daftar yang tersedia.']);
    $this->assertDatabaseCount('proposals', 0);
});

test('rab per item: draft tersimpan walau satuan di luar daftar (nilai lama)', function () {
    rpdPeriodeAktif();
    Storage::fake('public');
    $pengaju = rpdUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = rpdSkema();

    // Draft dibebaskan dari aturan `in:` (selaras dengan volume/
    // harga satuan) supaya draft lama bertulisan bebas tetap bisa
    // disimpan; penegakan daftar hanya saat submit/kirim.
    $response = $this->actingAs($pengaju)->post(route('proposal.store'), rpdPayloadSubmit($skema, [
        'aksi' => 'draft',
        'rab' => [
            ['nama_komponen' => 'Publikasi', 'satuan' => 'lusin', 'volume' => 2, 'harga_satuan' => 500000, 'jumlah' => 1, 'keterangan' => ''],
        ],
    ]));

    $response->assertSessionHas('success');
    $proposal = Proposal::firstOrFail();
    expect($proposal->status)->toBe('Draft');

    $item = RabItem::where('proposal_id', $proposal->id)->firstOrFail();
    expect($item->satuan)->toBe('lusin');
});
