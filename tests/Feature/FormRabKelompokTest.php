<?php

// Perbaikan form RAB 20 Des 2026: kelompok per pos besar dengan
// keterangan berjalan, ringkasan total/plafon/sisa, tombol contoh
// sesuai plafon, dan pengelompokan komponen yang bisa diubah admin.
// Semua angka dan pengelompokan mengikuti setelan admin.

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function frkAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

test('rab form: keterangan batas mengikuti setelan admin yang diubah', function () {
    Setting::updateOrCreate(
        ['key' => Setting::RAB_BATAS_PENELITIAN_KEY],
        ['value' => json_encode(['honor' => 30, 'penelitian' => 45, 'perjalanan' => 15, 'luaran' => 10])]
    );

    $aturan = collect(Setting::batasRab('penelitian')['aturan'])->keyBy('bucket');
    expect($aturan['honor']['maks'])->toBe(30)
        ->and($aturan['penelitian']['maks'])->toBe(45);

    // Honorarium 25% lolos di batas baru 30%, ditolak di bawaan 20%.
    $items = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2500000],
        ['nama_komponen' => 'ATK', 'jumlah' => 5000000],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000],
        ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000],
    ];
    // Penelitian 50% melewati batas baru 45% — pesan menyebut posnya.
    expect(Setting::cekBatasRab($items, 'penelitian'))
        ->toContain('Penelitian Rp 5.000.000')
        ->toContain('batasnya 45%');
});

test('rab form: pengelompokan komponen bisa diubah admin dan diikuti pemeriksaan', function () {
    $admin = frkAdmin();
    $daftar = Setting::daftarKomponenRab();
    $payload = [
        'penelitian_nama' => $daftar,
        'penelitian_kelompok' => array_map(
            fn ($nama) => $nama === 'Publikasi' ? 'penelitian' : Setting::kategoriKomponenRab($nama, 'penelitian'),
            $daftar
        ),
        'pkm_nama' => $daftar,
        'pkm_kelompok' => array_map(
            fn ($nama) => Setting::kategoriKomponenRab($nama, 'pkm'),
            $daftar
        ),
    ];

    $this->actingAs($admin)
        ->post(route('admin.settings.kelompok-rab'), $payload)
        ->assertSessionHas('success');

    expect(Setting::kategoriKomponenRab('Publikasi', 'penelitian'))->toBe('penelitian')
        ->and(Setting::kelompokRabNilai('penelitian')['Publikasi'])->toBe('penelitian');

    $this->actingAs($admin)->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee('Pengelompokan Komponen RAB');
});

test('rab form: contoh isian di bawah batas dan totalnya sesuai plafon', function () {
    foreach (['penelitian' => 25000000, 'pkm' => 15000000] as $track => $plafon) {
        $contoh = Setting::contohRab($track, $plafon);

        expect(array_sum(array_column($contoh, 'jumlah')))->toBe($plafon)
            ->and(Setting::cekBatasRab($contoh, $track))->toBeNull();
    }

    // Contoh mengikuti batas admin yang diubah, bukan angka bawaan.
    Setting::updateOrCreate(
        ['key' => Setting::RAB_BATAS_PENELITIAN_KEY],
        ['value' => json_encode(['honor' => 30, 'penelitian' => 45, 'perjalanan' => 15, 'luaran' => 10])]
    );
    $contoh = Setting::contohRab('penelitian', 20000000);
    expect(array_sum(array_column($contoh, 'jumlah')))->toBe(20000000)
        ->and(Setting::cekBatasRab($contoh, 'penelitian'))->toBeNull();
});

test('rab form: pesan penolakan menyebut pos, nominal, batas, dan kelebihan', function () {
    $pesan = Setting::cekBatasRab([
        ['nama_komponen' => 'Honorarium', 'jumlah' => 6000000],
        ['nama_komponen' => 'ATK', 'jumlah' => 4000000],
    ], 'penelitian');

    expect($pesan)->toContain('Honorarium Rp 6.000.000')
        ->toContain('batasnya 20%')
        ->toContain('maksimal Rp 2.000.000')
        ->toContain('Kelebihan Rp 4.000.000');
});

test('rab form: contoh plafon Rp15.000.000 total pas tanpa kelompok kelebihan', function () {
    // Skema Pembinaan Kesehatan: plafon label Rp15.000.000.
    $contoh = Setting::contohRab('penelitian', 15000000);

    expect(array_sum(array_column($contoh, 'jumlah')))->toBe(15000000)
        ->and(Setting::cekBatasRab($contoh, 'penelitian'))->toBeNull();

    // Plafon tersimpan bisa bersen (decimal:2); nilai bulatnya
    // yang dipakai ringkasan, contoh, dan pemeriksaan plafon.
    $skema = new \App\Models\Skema([
        'kategori' => 'Pembinaan',
        'bidang' => 'Kesehatan',
        'plafon' => '14999999.74',
    ]);
    expect($skema->plafonBulat())->toBe(15000000);

    $contohBulat = Setting::contohRab('penelitian', $skema->plafonBulat());
    expect(array_sum(array_column($contohBulat, 'jumlah')))->toBe(15000000)
        ->and(Setting::cekBatasRab($contohBulat, 'penelitian'))->toBeNull();
});

test('rab form: loading bar per kelompok menggantikan saran', function () {
    \App\Models\HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
    \App\Models\Skema::create([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ]);
    $pengaju = User::factory()->create(['role' => 'pengaju']);

    $response = $this->actingAs($pengaju)->get(route('proposal.create'));

    $response->assertOk()
        // Bar tiap kelompok dengan tiga keadaan warna.
        ->assertSee('data-bar-bucket="honor" class="rab-bar-aman"', false)
        ->assertSee('.rab-kelompok-bar > div.rab-bar-dekat', false)
        ->assertSee('.rab-kelompok-bar > div.rab-bar-lewat', false)
        // Keterangan angka tetap di samping bar.
        ->assertSee('data-status-bucket="honor"', false)
        // Tipe form lama: tabel komponen per kelompok + tombol
        // tambah generik, tanpa tombol tambah per kelompok.
        ->assertSee('Komponen yang diizinkan per kelompok biaya')
        ->assertSee('Posisi terhadap batas')
        ->assertSee('Tambah Komponen')
        ->assertDontSee('tambahKomponenKelompok', false)
        ->assertDontSee('tambah komponen dari kelompoknya')
        // Kotak saran lama sudah tidak ada.
        ->assertDontSee('rabBatasWarning', false)
        ->assertDontSee('rabPlafonWarning', false)
        ->assertDontSee('Saran: kurangi', false)
        ->assertDontSee('Saran: tambah', false);
});
