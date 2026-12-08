<?php

use App\Models\ActivityLog;
use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\RabItem;
use App\Models\Setting;
use App\Models\Skema;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

function dgUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function dgSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 15000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function dgProposal(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Pengembangan Sistem E-Hibah Terpadu',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Dikirim',
        'status_pendanaan' => 'Proses',
        'biaya' => 1500000,
        'no_pengajuan' => 'EH-2026-0042',
        'file_path' => 'proposal/substansi-uji.pdf',
    ], $attrs));
}

function dgRabItem(Proposal $proposal, array $attrs = []): RabItem
{
    return RabItem::create(array_merge([
        'proposal_id' => $proposal->id,
        'nama_komponen' => 'Honorarium',
        'satuan' => 'Orang',
        'volume' => 2,
        'harga_satuan' => 500000,
        'jumlah' => 1000000,
    ], $attrs));
}

/**
 * Susun data view yang sama dengan
 * ProposalController::downloadDokumenGabungan() (memakai API publik
 * yang sama: Setting::batasRab + kategoriKomponenRab + query
 * ActivityLog). Dipakai merender Blade-nya sebagai HTML agar isi
 * dokumen bisa diasersi — byte PDF DomPDF terkompresi (Flate),
 * jadi teks judul/RAB tidak bisa dicari di $response->getContent().
 */
function dgData(Proposal $proposal): array
{
    $proposal->load(['user', 'fakultas', 'skema', 'periode', 'rabItems', 'members.user']);

    $track = Setting::trackSkema($proposal->skema);
    $batasRab = Setting::batasRab($track);

    $rabPerBucket = [];
    foreach ($batasRab['aturan'] as $aturan) {
        $rabPerBucket[$aturan['bucket']] = ['label' => $aturan['label'], 'items' => [], 'subtotal' => 0.0];
    }

    $grandTotal = 0.0;

    foreach ($proposal->rabItems as $item) {
        $jumlah = $item->jumlah !== null
            ? (float) $item->jumlah
            : ((float) ($item->volume ?? 0) * (float) ($item->harga_satuan ?? 0));
        $bucket = Setting::kategoriKomponenRab((string) $item->nama_komponen, $track);

        if (! isset($rabPerBucket[$bucket])) {
            $rabPerBucket[$bucket] = ['label' => $bucket, 'items' => [], 'subtotal' => 0.0];
        }

        $rabPerBucket[$bucket]['items'][] = ['item' => $item, 'jumlah' => $jumlah];
        $rabPerBucket[$bucket]['subtotal'] += $jumlah;
        $grandTotal += $jumlah;
    }

    if ($proposal->rabItems->isEmpty()) {
        $grandTotal = (float) ($proposal->biaya ?? 0);
    }

    $logKeputusan = ActivityLog::where('activity', 'like', '%proposal ID '.$proposal->id.' menjadi:%')
        ->with('user')
        ->latest()
        ->first();

    $keputusanTercatat = null;
    if ($logKeputusan !== null && preg_match('/menjadi:\s*(.+?)\s*$/', (string) $logKeputusan->activity, $cocok)) {
        $keputusanTercatat = trim($cocok[1]);
    }

    $periodeLabel = $proposal->getRelation('periode')?->nama
        ?? $proposal->getAttribute('periode')
        ?? '-';

    return [
        'proposal' => $proposal,
        'is_pdf' => true,
        'track' => $track,
        'periodeLabel' => $periodeLabel,
        'rabPerBucket' => $rabPerBucket,
        'rabGrandTotal' => $grandTotal,
        'logKeputusan' => $logKeputusan,
        'keputusanTercatat' => $keputusanTercatat,
    ];
}

function dgRender(Proposal $proposal): string
{
    return view('proposal.dokumen-gabungan', dgData($proposal))->render();
}

function dgProposalDisetujui(User $user, Skema $skema, User $admin): Proposal
{
    $proposal = dgProposal($user, $skema, [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'dana_disetujui' => 1500000,
    ]);

    dgRabItem($proposal);
    dgRabItem($proposal, [
        'nama_komponen' => 'ATK',
        'satuan' => 'Paket',
        'volume' => 5,
        'harga_satuan' => 100000,
        'jumlah' => 500000,
    ]);

    $log = ActivityLog::create([
        'user_id' => $admin->id,
        'activity' => 'Admin mengubah status proposal ID '.$proposal->id.' menjadi: Disetujui',
    ]);
    $log->created_at = Carbon::parse('2026-12-08 10:00:00');
    $log->save();

    return $proposal;
}

test('ketua pengusul mengunduh dokumen gabungan sebagai PDF', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema());
    dgRabItem($proposal);

    $response = $this->actingAs($pengaju)
        ->get(route('proposal.dokumenGabungan', $proposal->id));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))
        ->toContain('Dokumen-Gabungan-EH-2026-0042.pdf');
    expect($response->getContent())->toStartWith('%PDF-');
});

test('pengaju lain tidak bisa mengunduh dokumen gabungan', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema());
    $pengajuLain = dgUser('pengaju');

    $this->actingAs($pengajuLain)
        ->get(route('proposal.dokumenGabungan', $proposal->id))
        ->assertForbidden();
});

test('reviewer yang ditugaskan tidak bisa mengunduh dokumen gabungan', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema());
    $reviewer = dgUser('reviewer');
    $proposal->reviewers()->sync([$reviewer->id]);

    $this->actingAs($reviewer)
        ->get(route('proposal.dokumenGabungan', $proposal->id))
        ->assertForbidden();
});

test('admin dan lppm bisa mengunduh dokumen gabungan', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema());
    dgRabItem($proposal);

    foreach (['admin', 'lppm'] as $role) {
        $staf = dgUser($role);

        $this->actingAs($staf)
            ->get(route('proposal.dokumenGabungan', $proposal->id))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }
});

test('tamu dialihkan ke login saat mengunduh dokumen gabungan', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema());

    $this->get(route('proposal.dokumenGabungan', $proposal->id))
        ->assertRedirect(route('login'));
});

test('dokumen gabungan memuat judul, ketua, RAB per item, luaran, dan status keputusan', function () {
    $pengaju = dgUser('pengaju', ['name' => 'Budi Santoso']);
    $admin = dgUser('admin', ['name' => 'Admin LPPM']);
    $proposal = dgProposalDisetujui($pengaju, dgSkema(), $admin);

    $html = dgRender($proposal);

    expect($html)
        ->toContain('Pengembangan Sistem E-Hibah Terpadu')
        ->toContain('Budi Santoso')
        ->toContain('Honorarium')
        ->toContain('Orang')
        ->toContain('<td class="tengah">2</td>')
        ->toContain('Rp 500.000')
        ->toContain('Rp 1.500.000')
        ->toContain('Buku ajar')
        ->toContain('Disetujui')
        ->toContain('Tanggal Keputusan')
        ->toContain('Admin LPPM')
        ->toContain('substansi-uji.pdf')
        ->toContain('tidak ikut tercetak');
});

test('dokumen gabungan proposal belum diputuskan menampilkan status menunggu', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema(), [
        'status' => 'Review Selesai',
        'status_pendanaan' => 'Proses',
    ]);
    dgRabItem($proposal);

    $html = dgRender($proposal);

    expect($html)
        ->toContain('Menunggu Keputusan / Belum diputuskan')
        ->not->toContain('Tanggal Keputusan');
});

// Butir 16 uji manual ulang 8 Des 2026: frasa 'keputusan pendanaan'
// diganti wording rangkuman/ranking (keputusan Batch 1) — Bagian C
// memakai 'Status Keputusan' + 'menunggu keputusan Yayasan'.
test('dokumen gabungan Bagian C tidak lagi memakai frasa keputusan pendanaan', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema(), [
        'status' => 'Menunggu Keputusan',
        'status_pendanaan' => 'Proses',
    ]);
    dgRabItem($proposal);

    $html = dgRender($proposal);

    expect($html)
        ->toContain('Status Keputusan')
        ->toContain('Menunggu Keputusan Yayasan')
        ->toContain('menunggu keputusan Yayasan')
        ->not->toContain('keputusan pendanaan');
});

test('dokumen gabungan PkM memuat mitra dan SDG', function () {
    $pengaju = dgUser('pengaju');
    $skemaPkm = dgSkema([
        'kategori' => 'PkM',
        'jalur' => Skema::JALUR_FAKULTAS,
        'plafon' => 15000000,
    ]);
    $proposal = dgProposal($pengaju, $skemaPkm, [
        'mitra_nama' => 'Mitra Desa Binaan',
        'mitra_kontribusi' => 'Lahan dan peserta pelatihan',
        'sdg' => 'SDG 3: Kehidupan Sehat dan Sejahtera',
        'sdg_target' => '3.4',
        'tema_unggulan' => 'Urban Community Health & Disease Prevention',
        'jalur_koordinasi' => 'Fakultas/SPS',
        'mahasiswa_jumlah' => 5,
        'mahasiswa_peran' => 'Pendamping lapangan',
    ]);
    dgRabItem($proposal, [
        'nama_komponen' => 'Teknologi dan Intervensi',
        'satuan' => 'Paket',
        'volume' => 1,
        'harga_satuan' => 1000000,
        'jumlah' => 1000000,
    ]);

    $this->actingAs($pengaju)
        ->get(route('proposal.dokumenGabungan', $proposal->id))
        ->assertStatus(200)
        ->assertHeader('Content-Type', 'application/pdf');

    $html = dgRender($proposal);

    expect($html)
        ->toContain('Mitra Desa Binaan')
        ->toContain('SDG 3: Kehidupan Sehat dan Sejahtera')
        ->toContain('Urban Community Health &amp; Disease Prevention')
        ->toContain('Fakultas/SPS')
        ->toContain('5 orang');
});

test('tombol dokumen gabungan hanya tampil untuk ketua, admin, dan lppm di halaman tinjau', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema());
    $reviewer = dgUser('reviewer');
    $proposal->reviewers()->sync([$reviewer->id]);

    $this->actingAs($pengaju)
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertStatus(200)
        ->assertSee('Unduh Dokumen Gabungan')
        ->assertSee('Preview Dokumen Gabungan');

    $this->actingAs($reviewer)
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertStatus(200)
        ->assertDontSee('Unduh Dokumen Gabungan')
        ->assertDontSee('Preview Dokumen Gabungan');
});

test('dokumen gabungan memakai logo resmi Universitas YARSI bila berkasnya ada', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema());
    dgRabItem($proposal);

    $logoYarsi = public_path('image/logo-universitas-yarsi.png');

    // JANGAN hapus berkas logo asli tanpa mengembalikannya: versi
    // lama tes ini selalu File::delete() di finally, sehingga setiap
    // full suite menghapus logo-universitas-yarsi.png dari working
    // tree dan dokumen gabungan jatuh ke logo E-Hibah lama (8 Des
    // 2026). Simpan isi aslinya dulu, kembalikan di finally.
    $logoAsli = File::exists($logoYarsi) ? File::get($logoYarsi) : null;

    try {
        File::copy(public_path('image/logo-e-hibah.png'), $logoYarsi);

        $html = dgRender($proposal);

        // Logo resmi sudah memuat teks "UNIVERSITAS YARSI", jadi kop
        // tidak lagi mencetak nama universitas sebagai teks.
        expect($html)
            ->toContain('logo-universitas-yarsi.png')
            ->not->toContain('<h2>UNIVERSITAS YARSI</h2>');

        File::delete($logoYarsi);

        // Tanpa berkas logo resmi, kop kembali ke logo E-Hibah + teks.
        expect(dgRender($proposal))
            ->toContain('<h2>UNIVERSITAS YARSI</h2>')
            ->not->toContain('logo-universitas-yarsi.png');
    } finally {
        if ($logoAsli !== null) {
            File::put($logoYarsi, $logoAsli);
        } else {
            File::delete($logoYarsi);
        }
    }
});



test('dokumen gabungan Bagian B menampilkan Belum ada berkas diunggah bila belum ada berkas', function () {
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema(), ['file_path' => null]);
    dgRabItem($proposal);

    $html = dgRender($proposal);

    expect($html)
        ->toContain('Belum ada berkas diunggah')
        ->not->toContain('Unduh Berkas Substansi');
});

test('dokumen gabungan memulai Bagian B dan C di halaman baru lewat judul bagian, bukan div kosong', function () {
    // FAIL 23 (uji manual ulang 8 Des 2026): dokumen gabungan
    // EH-2026-0015 menampilkan halaman Bagian B yang kosong. Isi
    // Bagian B tidak bersyarat (selalu di-render) dan sumber nama
    // berkasnya sama dengan route download ($proposal->file_path),
    // jadi halaman kosong itu berasal dari pagination DomPDF: div
    // kosong dengan page-break-before: always memicu halaman kosong
    // bila konten sebelumnya berakhir tepat di batas halaman.
    // Karena itu page-break ditempel pada judul bagian (h4), bukan
    // pada div kosong.
    $pengaju = dgUser('pengaju');
    $proposal = dgProposal($pengaju, dgSkema());
    dgRabItem($proposal);

    $html = dgRender($proposal);

    expect($html)
        ->not->toContain('<div class="halaman-baru"></div>')
        ->toContain('<h4 class="halaman-baru">Bagian B')
        ->toContain('<h4 class="halaman-baru">Bagian C');
});
