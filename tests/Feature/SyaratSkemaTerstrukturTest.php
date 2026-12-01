<?php

// Syarat skema terstruktur (1 Des 2026): isi `syarat` disimpan
// sebagai teks berformat bagian (baris kosong = bagian baru,
// "Label: isi" = paragraf berlabel, "Label:" + "- butir" = daftar
// berlabel) dan dirender Skema::syaratHtml() ke HTML yang aman.
// Isi dan angka panduan TIDAK berubah — hanya penyajiannya,
// supaya blok Persyaratan di popup detail skema mudah dibaca
// (dulu satu paragraf padat).

use App\Models\HibahPeriod;
use App\Models\Skema;
use App\Models\User;
use Database\Seeders\SkemaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Sama seperti LandingPageDataAsliTest: pastikan test menguji
    // source Blade saat ini, bukan compiled view / OPcache basi.
    Artisan::call('view:clear');

    if (function_exists('opcache_reset')) {
        opcache_reset();
    }
});

function sytSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Kompetisi',
        'bidang' => 'Humaniora',
        'plafon' => 15000000,
        'kuota' => 0,
        'deskripsi' => 'Skema Kompetisi bidang Humaniora.',
        'syarat' => "Tim: Ketua + 1 atau 2 anggota (maksimal 3 orang).\n\nSyarat ketua (salah satu):\n- S2 dengan pengalaman minimal 3 kali hibah.\n- Skor Sinta Overall >100.\n\nRAB:\n- Honor maks 20%.\n- Luaran maks 10%.",
    ], $attrs));
}

test('syt: syaratHtml merender label dan daftar sebagai HTML terstruktur', function () {
    $html = sytSkema()->syaratHtml();

    expect($html)->toContain('<span class="syarat-label">Tim:</span> Ketua + 1 atau 2 anggota (maksimal 3 orang).');
    expect($html)->toContain('<div class="syarat-label">Syarat ketua (salah satu):</div>');
    expect($html)->toContain('<ul class="syarat-daftar">');
    expect($html)->toContain('<li>S2 dengan pengalaman minimal 3 kali hibah.</li>');
    expect($html)->toContain('<li>Skor Sinta Overall &gt;100.</li>');
    expect($html)->toContain('<div class="syarat-label">RAB:</div>');
    expect($html)->toContain('<li>Honor maks 20%.</li>');
});

test('syt: syaratHtml meng-escape HTML dari isi syarat', function () {
    $html = sytSkema(['syarat' => "Tim: Ketua + 1 anggota.\n\n<script>alert(1)</script>"])->syaratHtml();

    expect($html)->not->toContain('<script>');
    expect($html)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;');
});

test('syt: syaratHtml merender teks lama tanpa format sebagai satu paragraf', function () {
    $html = sytSkema(['syarat' => 'Peneliti tunggal atau lebih (ketua + anggota). Maksimal 1 proposal sebagai ketua.'])->syaratHtml();

    expect($html)->toBe('<p class="syarat-bagian">Peneliti tunggal atau lebih (ketua + anggota). Maksimal 1 proposal sebagai ketua.</p>');
});

test('syt: syarat kosong menghasilkan string kosong', function () {
    $skema = sytSkema(['syarat' => '   ']);

    expect($skema->syaratHtml())->toBe('');

    // syaratHtml() membaca $this->syarat di memori, jadi kasus kedua
    // tidak butuh baris baru — unique (kategori, bidang) melarang
    // dua skema Kompetisi/Humaniora (lihat migrasi
    // 2026_11_27_200000_add_bidang_to_skemas_table.php:29).
    $skema->syarat = null;

    expect($skema->syaratHtml())->toBe('');
});

test('syt: landing menampilkan syarat skema terstruktur di popup', function () {
    (new SkemaSeeder)->run();

    $response = $this->get(route('landing'));

    $response->assertOk();
    // HTML terstruktur dirender server ke div tersembunyi tiap kartu.
    $response->assertSee('syarat-bagian');
    $response->assertSee('Syarat ketua (salah satu)');
    $response->assertSee('Skor Sinta Overall >100');
    $response->assertSee('RAB:');
    // Atribut data-scheme-syarat sudah tidak dipakai lagi (baris baru
    // hilang oleh normalisasi atribut HTML).
    $response->assertDontSee('data-scheme-syarat');
    // Teks fallback modal tetap ada.
    $response->assertSee('Persyaratan tiap skema belum ditetapkan');
});

test('syt: form buat proposal memakai syarat_html terstruktur', function () {
    HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
    (new SkemaSeeder)->run();
    $user = User::factory()->create(['role' => 'pengaju']);

    $response = $this->actingAs($user)->get(route('proposal.create'));

    $response->assertOk();
    $response->assertSee('syarat_html');
    $response->assertSee('Syarat ketua (salah satu)');

    // syarat_html berada di dalam blob JSON SKEMA_INFO. create.blade.php
    // memakai @json, yang meng-encode dengan flag hex
    // JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT — '&'
    // menjadi \u0026 — sehingga '&gt;' hanya muncul setelah JSON
    // di-decode (seperti yang dilakukan browser); assert mentah pada
    // respons tidak bisa melihatnya (dulu assertSee('Skor Sinta
    // Overall >100') gagal karena respons mentah hanya memuat
    // 'Skor Sinta Overall \u0026gt;100'). Decode tiap nilai
    // syarat_html, lalu assert HTML hasil decode-nya.
    preg_match_all('/syarat_html: ("(?:[^"\\\\]|\\\\.)*")/', $response->getContent(), $cocok);
    $this->assertNotEmpty($cocok[1], 'Tidak ada syarat_html di SKEMA_INFO pada form buat proposal.');
    $semuaSyaratHtml = collect($cocok[1])
        ->map(fn (string $json) => json_decode($json, true))
        ->implode('');
    expect($semuaSyaratHtml)->toContain('Syarat ketua (salah satu)');
    expect($semuaSyaratHtml)->toContain('Skor Sinta Overall &gt;100');
});
