<?php

// Skema PkM 2027 (Tier 2, Tugas C): 2 jalur dari DRAF Panduan Hibah
// Internal PkM UY 2027 (Rev 25 Nov 2026) — status DRAF, bukan final.
// Mencakup: seeder, field pengajuan PkM, gating periode (track),
// aturan maks 2 usulan/dosen, submit end-to-end termasuk batas RAB
// PkM (melengkapi Tugas B yang hanya menguji di level helper),
// review memakai rubrik PkM 7 aspek skala 100, jenis luaran baru,
// dan penilaian Monev I/II.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Luaran;
use App\Models\MonevPenilaian;
use App\Models\Proposal;
use App\Models\ProposalMember;
use App\Models\Review;
use App\Models\Rubrik;
use App\Models\Skema;
use App\Models\User;
use Database\Seeders\RubrikSeeder;
use Database\Seeders\SkemaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function pkmUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function pkmSkema(array $attrs = []): Skema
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

function pkmSkemaPenelitian(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'bidang' => 'Kesehatan',
        'plafon' => 15000000,
        'kuota' => 0,
        'deskripsi' => 'Skema Pembinaan bidang Kesehatan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function pkmPeriode(string $track = 'pkm', array $attrs = []): HibahPeriod
{
    return HibahPeriod::create(array_merge([
        'nama' => 'Periode PkM',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
        'track' => $track,
    ], $attrs));
}

function pkmFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

/**
 * RAB PkM yang tepat di batas (total Rp10jt): honor 25% (Honorarium
 * 20% + Upah dan Jasa 5%), teknologi 35%, pelatihan 20%,
 * perjalanan 15%, lainnya 5%.
 */
function pkmRabPatuh(): array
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

/**
 * Field pengajuan PkM yang lengkap (DRAF Panduan PkM 2027 Bab IV–V).
 */
function pkmFieldLengkap(): array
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

function pkmPayloadSubmit(Skema $skema, Fakultas $fakultas, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pemberdayaan Kader Posyandu Digital',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => pkmRabPatuh(),
        'anggota' => [],
    ], pkmFieldLengkap(), $override);
}

function pkmProposal(User $user, Skema $skema, HibahPeriod $periode, array $attrs = []): Proposal
{
    $fakultas = pkmFakultas();

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal PkM',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'periode_id' => $periode->id,
        'status' => 'Dikirim',
        'biaya' => 10000000,
    ], pkmFieldLengkapTanpaFile(), $attrs));
}

/**
 * Field PkM lengkap versi tersimpan (tanpa objek file — untuk
 * Proposal::create langsung; surat mitra cukup path-nya).
 */
function pkmFieldLengkapTanpaFile(): array
{
    $field = pkmFieldLengkap();
    unset($field['surat_mitra']);
    $field['surat_mitra_path'] = 'surat_mitra/surat-kesediaan.pdf';

    return $field;
}

function pkmSkorMonev(int $skor): array
{
    $data = [];
    foreach (array_keys(MonevPenilaian::ASPEK) as $field) {
        $data[$field] = $skor;
    }

    return $data;
}

// --- Seeder + enum ---

test('pkm: seeder membuat 2 baris PkM dan idempotent', function () {
    (new SkemaSeeder)->run();
    (new SkemaSeeder)->run();

    expect(Skema::where('kategori', 'PkM')->count())->toBe(2);

    $this->assertDatabaseHas('skemas', [
        'kategori' => 'PkM',
        'jalur' => 'Fakultas/SPS',
        'plafon' => 15000000,
        'kuota' => 0,
    ]);
    $this->assertDatabaseHas('skemas', [
        'kategori' => 'PkM',
        'jalur' => 'PPKS / YARSI TB Care',
        'plafon' => 25000000,
        'kuota' => 0,
    ]);
});

test('pkm: label skema PkM menampilkan nama jalur lengkap', function () {
    $fakultas = pkmSkema(['jalur' => Skema::JALUR_FAKULTAS]);
    $pusat = pkmSkema(['jalur' => Skema::JALUR_PUSAT]);

    expect($fakultas->label())->toBe('PkM – Jalur Fakultas/Sekolah Pascasarjana');
    expect($pusat->label())->toBe('PkM – Jalur Pusat (PPKS / YARSI TB Care)');
    expect($fakultas->maksUkuranTim())->toBeNull();
});

// --- Field pengajuan PkM ---

test('pkm: draft PkM bisa disimpan tanpa field PkM (dan tanpa gate periode)', function () {
    // Periode penelitian (default): draft PkM tetap boleh disimpan,
    // gate track hanya berlaku saat submit.
    pkmPeriode('penelitian');
    $user = pkmUser('pengaju');
    $skema = pkmSkema();

    $response = $this->actingAs($user)->post(route('proposal.store'), [
        'aksi' => 'draft',
        'judul' => 'Draft PkM saya',
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
    ]);

    $response->assertRedirect(route('proposal.index'));
    $response->assertSessionHas('success');
    $this->assertDatabaseHas('proposals', [
        'judul' => 'Draft PkM saya',
        'status' => 'Draft',
        'mitra_nama' => null,
    ]);
});

test('pkm: submit PkM tanpa field PkM gagal validasi', function () {
    Storage::fake('public');
    pkmPeriode('pkm');
    $user = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = pkmSkema();
    $fakultas = pkmFakultas();

    $payload = pkmPayloadSubmit($skema, $fakultas);
    foreach (array_keys(pkmFieldLengkap()) as $field) {
        unset($payload[$field]);
    }

    $response = $this->actingAs($user)->post(route('proposal.store'), $payload);

    $response->assertSessionHasErrors([
        'jalur_koordinasi',
        'mitra_nama',
        'mitra_kontribusi',
        'surat_mitra',
        'sdg',
        'sdg_target',
        'tema_unggulan',
        'mahasiswa_jumlah',
        'mahasiswa_peran',
    ]);
    expect(Proposal::count())->toBe(0);
});

test('pkm: submit PkM lengkap berhasil dan field tersimpan', function () {
    Storage::fake('public');
    pkmPeriode('pkm');
    $user = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = pkmSkema();
    $fakultas = pkmFakultas();

    $response = $this->actingAs($user)->post(route('proposal.store'), pkmPayloadSubmit($skema, $fakultas));

    $response->assertRedirect(route('proposal.index'));
    $response->assertSessionHas('success');

    $proposal = Proposal::where('judul', 'Pemberdayaan Kader Posyandu Digital')->firstOrFail();
    expect($proposal->status)->toBe('Dikirim');
    expect($proposal->jalur_koordinasi)->toBe('Fakultas/SPS');
    expect($proposal->mitra_nama)->toBe('Puskesmas Kelurahan Sukamaju');
    expect($proposal->sdg)->toBe('SDG 3 – Kehidupan Sehat dan Sejahtera');
    expect($proposal->tema_unggulan)->toBe('Urban Community Health & Disease Prevention');
    expect($proposal->mahasiswa_jumlah)->toBe(3);
    expect($proposal->surat_mitra_path)->toStartWith('surat_mitra/');
    expect($proposal->no_pengajuan)->not->toBeNull();
});

test('pkm: submit PkM dengan RAB melanggar batas PkM ditolak', function () {
    Storage::fake('public');
    pkmPeriode('pkm');
    $user = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = pkmSkema();
    $fakultas = pkmFakultas();

    // Honorarium 30% dari total Rp10jt — melebihi batas PkM 25%.
    $rabLanggar = [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 3000000, 'keterangan' => ''],
        ['nama_komponen' => 'Teknologi dan Intervensi', 'jumlah' => 3500000, 'keterangan' => ''],
        ['nama_komponen' => 'Pelatihan dan Pemberdayaan', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
    ];

    $response = $this->actingAs($user)
        ->post(route('proposal.store'), pkmPayloadSubmit($skema, $fakultas, ['rab' => $rabLanggar]));

    $response->assertSessionHas('error', 'Honorarium dan Upah/Jasa Rp 3.000.000 sudah 30% dari total RAB, padahal batasnya 25% (maksimal Rp 2.500.000). Kelebihan Rp 500.000.');
    expect(Proposal::count())->toBe(0);
});

// --- Gating periode (track) ---

test('pkm: gating periode — PkM ditolak di periode penelitian', function () {
    Storage::fake('public');
    pkmPeriode('penelitian');
    $user = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = pkmSkema();
    $fakultas = pkmFakultas();

    $response = $this->actingAs($user)->post(route('proposal.store'), pkmPayloadSubmit($skema, $fakultas));

    $response->assertSessionHas('error', 'Skema PkM belum dibuka pada periode ini.');
    expect(Proposal::count())->toBe(0);
});

test('pkm: gating periode — penelitian ditolak di periode pkm', function () {
    Storage::fake('public');
    pkmPeriode('pkm');
    $user = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = pkmSkemaPenelitian();
    $fakultas = pkmFakultas();

    $response = $this->actingAs($user)->post(route('proposal.store'), [
        'aksi' => 'submit',
        'judul' => 'Penelitian biasa',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 1200000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 3300000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 900000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 600000, 'keterangan' => ''],
        ],
        'anggota' => [],
    ]);

    $response->assertSessionHas('error', 'Skema penelitian belum dibuka pada periode ini.');
    expect(Proposal::count())->toBe(0);
});

test('pkm: gating periode — keduanya lolos di periode semua', function () {
    Storage::fake('public');
    pkmPeriode('semua');
    $user = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $fakultas = pkmFakultas();

    $response = $this->actingAs($user)->post(route('proposal.store'), pkmPayloadSubmit(pkmSkema(), $fakultas));
    $response->assertSessionHas('success');

    $response = $this->actingAs($user)->post(route('proposal.store'), [
        'aksi' => 'submit',
        'judul' => 'Penelitian biasa',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => pkmSkemaPenelitian()->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 1200000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 3300000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 900000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 600000, 'keterangan' => ''],
        ],
        'anggota' => [],
    ]);
    $response->assertSessionHas('success');

    expect(Proposal::where('status', 'Dikirim')->count())->toBe(2);
});

test('pkm: periode baru default track penelitian', function () {
    $periode = HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);

    expect($periode->track)->toBe('penelitian');
    expect($periode->izinkanTrack('penelitian'))->toBeTrue();
    expect($periode->izinkanTrack('pkm'))->toBeFalse();
});

test('pkm: admin bisa membuat periode pkm lewat master periode', function () {
    $admin = pkmUser('admin');

    $response = $this->actingAs($admin)->post(route('admin.periode.store'), [
        'nama' => 'Periode PkM 2027',
        'start_date' => '2027-06-01',
        'end_date' => '2027-09-30',
        'track' => 'pkm',
    ]);

    $response->assertRedirect(route('admin.periode.index'));
    $this->assertDatabaseHas('hibah_periods', [
        'nama' => 'Periode PkM 2027',
        'track' => 'pkm',
    ]);
});

// --- Aturan 2 usulan ---

test('pkm: aturan 2 usulan — ketua dengan 2 usulan PkM tidak bisa kirim ke-3', function () {
    Storage::fake('public');
    $periode = pkmPeriode('pkm');
    $ketua = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = pkmSkema();
    $fakultas = pkmFakultas();

    pkmProposal($ketua, $skema, $periode, ['judul' => 'Usulan PkM 1']);
    pkmProposal($ketua, $skema, $periode, ['judul' => 'Usulan PkM 2']);

    $response = $this->actingAs($ketua)->post(route('proposal.store'), pkmPayloadSubmit($skema, $fakultas));

    $response->assertSessionHas('error', 'Anda sudah mencapai batas 2 usulan PkM pada periode ini (sebagai ketua atau anggota).');
    expect(Proposal::where('judul', 'Pemberdayaan Kader Posyandu Digital')->count())->toBe(0);
});

test('pkm: aturan 2 usulan — anggota Diterima dihitung', function () {
    Storage::fake('public');
    $periode = pkmPeriode('pkm');
    $anggota = pkmUser('pengaju', ['name' => 'Dr. Budi']);
    $skema = pkmSkema();
    $fakultas = pkmFakultas();

    foreach (['Usulan PkM 1', 'Usulan PkM 2'] as $judul) {
        $proposal = pkmProposal(pkmUser('pengaju'), $skema, $periode, ['judul' => $judul]);
        ProposalMember::create([
            'proposal_id' => $proposal->id,
            'user_id' => $anggota->id,
            'peran' => 'Anggota',
            'status_konfirmasi' => 'Diterima',
        ]);
    }

    $response = $this->actingAs($anggota)->post(route('proposal.store'), pkmPayloadSubmit($skema, $fakultas));

    $response->assertSessionHas('error', 'Anda sudah mencapai batas 2 usulan PkM pada periode ini (sebagai ketua atau anggota).');
});

test('pkm: aturan 2 usulan — anggota Menunggu tidak dihitung', function () {
    Storage::fake('public');
    $periode = pkmPeriode('pkm');
    $anggota = pkmUser('pengaju', ['name' => 'Dr. Budi']);
    $skema = pkmSkema();
    $fakultas = pkmFakultas();

    foreach (['Usulan PkM 1', 'Usulan PkM 2'] as $judul) {
        $proposal = pkmProposal(pkmUser('pengaju'), $skema, $periode, ['judul' => $judul]);
        ProposalMember::create([
            'proposal_id' => $proposal->id,
            'user_id' => $anggota->id,
            'peran' => 'Anggota',
            'status_konfirmasi' => 'Menunggu',
        ]);
    }

    $response = $this->actingAs($anggota)->post(route('proposal.store'), pkmPayloadSubmit($skema, $fakultas));

    $response->assertSessionHas('success');
    expect(Proposal::where('judul', 'Pemberdayaan Kader Posyandu Digital')->count())->toBe(1);
});

test('pkm: aturan 2 usulan — usulan di periode lain dan draft tidak dihitung', function () {
    Storage::fake('public');
    // Periode lain (tidak aktif saat ini): 2 usulan Dikirim di sana
    // tidak menghabiskan jatah periode berjalan.
    $periodeLain = pkmPeriode('pkm', [
        'nama' => 'Periode lama',
        'start_date' => now()->subMonths(4),
        'end_date' => now()->subMonths(3),
    ]);
    $periode = pkmPeriode('pkm', [
        'nama' => 'Periode berjalan',
        'start_date' => now()->subDays(10),
        'end_date' => now()->addMonth(),
    ]);
    $ketua = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = pkmSkema();
    $fakultas = pkmFakultas();

    pkmProposal($ketua, $skema, $periodeLain, ['judul' => 'Usulan lama 1']);
    pkmProposal($ketua, $skema, $periodeLain, ['judul' => 'Usulan lama 2']);
    pkmProposal($ketua, $skema, $periode, ['judul' => 'Draft berjalan', 'status' => 'Draft']);

    $response = $this->actingAs($ketua)->post(route('proposal.store'), pkmPayloadSubmit($skema, $fakultas));

    $response->assertSessionHas('success');
});

// --- Kirim lewat form edit + tombol Kirim ---

test('pkm: kirim dari form edit menyimpan field PkM dan lolos gate', function () {
    Storage::fake('public');
    $periode = pkmPeriode('pkm');
    $pengaju = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = pkmSkema();
    $fakultas = pkmFakultas();

    $this->actingAs($pengaju)->post(route('proposal.store'), pkmPayloadSubmit($skema, $fakultas, ['aksi' => 'draft']));
    $draft = Proposal::where('status', 'Draft')->firstOrFail();

    $payload = array_merge(
        pkmPayloadSubmit($skema, $fakultas, ['aksi' => 'submit']),
        ['file' => null]
    );
    unset($payload['file']);

    $response = $this->actingAs($pengaju)->put(route('proposal.update', $draft->id), $payload);

    $response->assertSessionHas('success');
    expect($draft->fresh()->status)->toBe('Dikirim');
    expect($draft->fresh()->mitra_nama)->toBe('Puskesmas Kelurahan Sukamaju');
});

test('pkm: tombol Kirim menolak draft PkM yang field-nya belum lengkap', function () {
    Storage::fake('public');
    pkmPeriode('pkm');
    $pengaju = pkmUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = pkmSkema();

    $draft = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Draft PkM belum lengkap',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => pkmFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Draft',
        'biaya' => 10000000,
        'file_path' => 'proposal_files/draft.pdf',
    ]);

    $response = $this->actingAs($pengaju)->post(route('proposal.kirim', $draft->id));

    $response->assertSessionHas('error', 'Lengkapi data PkM (jalur koordinasi, mitra, surat kesediaan mitra, SDG, tema unggulan, dan mahasiswa) sebelum mengirim pengajuan.');
    expect($draft->fresh()->status)->toBe('Draft');
});

// --- Dropdown form create: skema PkM tampil dengan penanda DRAF ---

test('pkm: skema PkM muncul di form create dengan penanda DRAF saat periode penelitian, submit tetap ditolak gate', function () {
    pkmPeriode('penelitian');
    $user = pkmUser('pengaju');
    $skema = pkmSkema();
    pkmSkemaPenelitian();
    $fakultas = pkmFakultas();

    $response = $this->actingAs($user)->get(route('proposal.create'));

    $response->assertOk();
    $response->assertSee('Pembinaan Kesehatan');
    // Perubahan perilaku yang disengaja (T2 uji manual regresi #12):
    // sebelumnya skema PkM dibuang dari dropdown saat periode
    // penelitian, sehingga form PkM (9 field) tidak pernah terjangkau
    // dan draf PkM tidak bisa dibuat dari form. Kini PkM tetap tampil
    // dengan penanda DRAF agar draf PkM bisa disimpan; gate submit
    // tidak berubah (lihat di bawah).
    $response->assertSee('PkM – Jalur Fakultas/Sekolah Pascasarjana');
    $response->assertSee('(DRAF — belum dibuka)');

    // Submit PkM tetap ditolak gate track periode.
    Storage::fake('public');
    $response = $this->actingAs($user)->post(route('proposal.store'), pkmPayloadSubmit($skema, $fakultas));

    $response->assertSessionHas('error', 'Skema PkM belum dibuka pada periode ini.');
    expect(Proposal::count())->toBe(0);
});

// --- Review PkM (rubrik Tugas A) ---

test('pkm: review memakai rubrik 7 aspek skala 100 + rekomendasi wajib', function () {
    (new RubrikSeeder)->run();
    $periode = pkmPeriode('pkm');
    $ketua = pkmUser('pengaju');
    $reviewer = pkmUser('reviewer');
    $skema = pkmSkema();

    $proposal = pkmProposal($ketua, $skema, $periode, [
        'status' => 'Sedang Direview',
        'review_deadline' => now()->addDays(7),
    ]);
    $proposal->reviewers()->attach($reviewer->id);

    $rubrik = Rubrik::where('track', 'pkm')->firstOrFail();
    expect($rubrik->kriteriaAktif()->count())->toBe(7);

    $nilai = [];
    foreach ($rubrik->kriteriaAktif()->get() as $kriteria) {
        $nilai[$kriteria->id] = 4;
    }

    $response = $this->actingAs($reviewer)->post(route('review.simpan', $proposal->id), [
        'nilai' => $nilai,
        'rekomendasi' => 'Layak',
        'rekomendasi_biaya' => 12000000,
        'catatan' => 'Proposal PkM sangat baik.',
        // G3 (Batch 1): komentar reviewer wajib, minimal 20 karakter.
        'komentar' => 'Proposal PkM sangat baik dan layak didanai.',
    ]);

    $response->assertSessionHas('success');

    $review = Review::where('proposal_id', $proposal->id)->firstOrFail();
    expect($review->total_score)->toBe(100);
    expect($review->rekomendasi)->toBe('Layak');
    expect($review->rubrik_snapshot['track'])->toBe('pkm');
});

test('pkm: review PkM tanpa rekomendasi ditolak', function () {
    (new RubrikSeeder)->run();
    $periode = pkmPeriode('pkm');
    $ketua = pkmUser('pengaju');
    $reviewer = pkmUser('reviewer');
    $skema = pkmSkema();

    $proposal = pkmProposal($ketua, $skema, $periode, [
        'status' => 'Sedang Direview',
        'review_deadline' => now()->addDays(7),
    ]);
    $proposal->reviewers()->attach($reviewer->id);

    $rubrik = Rubrik::where('track', 'pkm')->firstOrFail();
    $nilai = [];
    foreach ($rubrik->kriteriaAktif()->get() as $kriteria) {
        $nilai[$kriteria->id] = 4;
    }

    $response = $this->actingAs($reviewer)->post(route('review.simpan', $proposal->id), [
        'nilai' => $nilai,
        'catatan' => 'Tanpa rekomendasi.',
    ]);

    $response->assertSessionHasErrors(['rekomendasi']);
    expect(Review::count())->toBe(0);
});

// --- Luaran PkM ---

test('pkm: jenis luaran baru bisa dicatat pada proposal PkM yang didanai', function () {
    $periode = pkmPeriode('pkm');
    $pengaju = pkmUser('pengaju');
    $skema = pkmSkema();

    $proposal = pkmProposal($pengaju, $skema, $periode, [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
    ]);

    foreach (['Berita Media', 'Video', 'Produk/Intervensi', 'Outcome Mitra'] as $jenis) {
        $response = $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
            'jenis' => $jenis,
            'judul' => 'Luaran '.$jenis,
            'status' => 'Draft',
        ]);
        $response->assertSessionHas('success');
    }

    expect(Luaran::where('proposal_id', $proposal->id)->count())->toBe(4);
    expect(Luaran::JENIS)->toContain('Berita Media', 'Video', 'Produk/Intervensi', 'Outcome Mitra');
});

// --- Monev Penilaian PkM ---

test('pkm: Monev I menghitung total dan kategori', function () {
    $periode = pkmPeriode('pkm');
    $pengaju = pkmUser('pengaju');
    $lppm = pkmUser('lppm');
    $skema = pkmSkema();

    $proposalSempurna = pkmProposal($pengaju, $skema, $periode, [
        'judul' => 'PkM sempurna',
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
    ]);
    $proposalPerlu = pkmProposal($pengaju, $skema, $periode, [
        'judul' => 'PkM perlu perbaikan',
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
    ]);

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposalSempurna),
        array_merge(['jenis' => 'Monev I', 'rekomendasi' => 'Lanjutkan pelaksanaan kegiatan.'], pkmSkorMonev(4))
    );
    $response->assertSessionHas('success');

    $penilaian = MonevPenilaian::where('proposal_id', $proposalSempurna->id)->firstOrFail();
    expect((float) $penilaian->total)->toBe(100.0);
    expect($penilaian->kategori)->toBe('Sesuai Rencana');

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposalPerlu),
        array_merge(['jenis' => 'Monev I', 'rekomendasi' => 'Perbaiki luaran dan lengkapi dokumen.'], pkmSkorMonev(2))
    );
    $response->assertSessionHas('success');

    $penilaian = MonevPenilaian::where('proposal_id', $proposalPerlu->id)->firstOrFail();
    expect((float) $penilaian->total)->toBe(50.0);
    expect($penilaian->kategori)->toBe('Perlu Perbaikan');
});

test('pkm: Monev II ditolak bila belum ada Monev I', function () {
    $periode = pkmPeriode('pkm');
    $pengaju = pkmUser('pengaju');
    $lppm = pkmUser('lppm');
    $skema = pkmSkema();

    $proposal = pkmProposal($pengaju, $skema, $periode, [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
    ]);

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev II', 'rekomendasi' => 'Tindak lanjut sesuai rekomendasi LPPM.'], pkmSkorMonev(3))
    );

    $response->assertSessionHas('error', 'Monev II hanya bisa dibuat setelah ada penilaian Monev I.');
    expect(MonevPenilaian::count())->toBe(0);
});

test('pkm: Monev II lolos bila total Monev I di bawah 65', function () {
    $periode = pkmPeriode('pkm');
    $pengaju = pkmUser('pengaju');
    $lppm = pkmUser('lppm');
    $skema = pkmSkema();

    $proposal = pkmProposal($pengaju, $skema, $periode, [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
    ]);

    $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev I', 'rekomendasi' => 'Tindak lanjut sesuai rekomendasi LPPM.'], pkmSkorMonev(2))
    );

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev II', 'rekomendasi' => 'Verifikasi perbaikan.'], pkmSkorMonev(3))
    );

    $response->assertSessionHas('success');
    expect(MonevPenilaian::where('proposal_id', $proposal->id)->count())->toBe(2);
});

test('pkm: Monev II ditolak bila total Monev I >= 65 tanpa keputusan selektif LPPM', function () {
    $periode = pkmPeriode('pkm');
    $pengaju = pkmUser('pengaju');
    $lppm = pkmUser('lppm');
    $skema = pkmSkema();

    $proposal = pkmProposal($pengaju, $skema, $periode, [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
    ]);

    $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev I', 'rekomendasi' => 'Tindak lanjut sesuai rekomendasi LPPM.'], pkmSkorMonev(4))
    );

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev II', 'rekomendasi' => 'Tindak lanjut sesuai rekomendasi LPPM.'], pkmSkorMonev(3))
    );

    $response->assertSessionHas('error');
    expect(MonevPenilaian::where('proposal_id', $proposal->id)->where('jenis', 'Monev II')->count())->toBe(0);

    // Dengan keputusan selektif LPPM (dicentang di form) → lolos.
    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev II', 'seleksi_manual' => '1', 'rekomendasi' => 'Tindak lanjut sesuai rekomendasi LPPM.'], pkmSkorMonev(3))
    );

    $response->assertSessionHas('success');
    $monevII = MonevPenilaian::where('proposal_id', $proposal->id)->where('jenis', 'Monev II')->firstOrFail();
    expect($monevII->seleksi_manual)->toBeTrue();
});

test('pkm: penilaian Monev ditolak untuk proposal penelitian dan yang belum didanai', function () {
    $periode = pkmPeriode('semua');
    $pengaju = pkmUser('pengaju');
    $lppm = pkmUser('lppm');

    $proposalPenelitian = pkmProposal($pengaju, pkmSkemaPenelitian(), $periode, [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
    ]);

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposalPenelitian),
        array_merge(['jenis' => 'Monev I'], pkmSkorMonev(4))
    );
    $response->assertSessionHas('error', 'Penilaian Monev PkM hanya bisa dibuat untuk proposal skema PkM.');

    // "Belum didanai" = status_pendanaan default 'Proses', BUKAN
    // null: kolom ini NOT NULL (default 'Proses' di migrasi), jadi
    // null eksplisit gagal constraint saat insert. isDidanai()
    // tetap false untuk 'Proses' (butuh 'Disetujui' di kedua kolom).
    $proposalBelumDidanai = pkmProposal($pengaju, pkmSkema(), $periode, [
        'status' => 'Dikirim',
        'status_pendanaan' => 'Proses',
    ]);

    $response = $this->actingAs($lppm)->post(
        route('monev-penilaian.store', $proposalBelumDidanai),
        array_merge(['jenis' => 'Monev I'], pkmSkorMonev(4))
    );
    $response->assertSessionHas('error');
    expect(MonevPenilaian::count())->toBe(0);
});

test('pkm: hanya LPPM yang bisa membuat penilaian Monev', function () {
    $periode = pkmPeriode('pkm');
    $pengaju = pkmUser('pengaju');
    $skema = pkmSkema();

    $proposal = pkmProposal($pengaju, $skema, $periode, [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
    ]);

    $response = $this->actingAs($pengaju)->post(
        route('monev-penilaian.store', $proposal),
        array_merge(['jenis' => 'Monev I'], pkmSkorMonev(4))
    );

    // Route memakai middleware role:lppm — pengaju ditolak 403.
    $response->assertForbidden();
    expect(MonevPenilaian::count())->toBe(0);
});
