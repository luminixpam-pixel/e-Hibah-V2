<?php

// Perbaikan temuan bimbingan 17 Des 2026.
// CATATAN: test ini BELUM dijalankan (tidak ada PHP di VM) —
// jalankan `php artisan test --filter=PerbaikanBimbingan17Des`
// di Herd sebelum menyatakan lolos.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Luaran;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pb17Skema(string $kategori): Skema
{
    return Skema::create([
        'kategori' => $kategori,
        'plafon' => 25000000,
        'kuota' => 0,
        'deskripsi' => 'Skema uji.',
        'syarat' => 'Dosen aktif.',
    ]);
}

function pb17Proposal(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal uji perbaikan 17 Des',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Draft',
        'biaya' => 1000000,
        'file_path' => 'proposal_files/draft.pdf',
        'anggota' => [],
    ], $attrs));
}

function pb17Periode(): void
{
    HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

test('pb17: Kompetisi tanpa anggota ditolak saat kirim, Pembinaan boleh sendirian', function () {
    pb17Periode();
    $pengaju = User::factory()->create(['role' => 'pengaju']);

    $kompetisi = pb17Proposal($pengaju, pb17Skema('Kompetisi'));
    $this->actingAs($pengaju)->post(route('proposal.kirim', $kompetisi->id))
        ->assertSessionHas('error', 'Skema Kompetisi wajib menyertakan minimal 1 anggota tim (ketua + 1 atau 2 anggota). Tambahkan anggota sebelum mengirim pengajuan.');
    expect($kompetisi->fresh()->status)->toBe('Draft');

    $kompetisiBeranggota = pb17Proposal($pengaju, pb17Skema('Kompetisi'), ['anggota' => ['Dr. Anggota']]);
    $this->actingAs($pengaju)->post(route('proposal.kirim', $kompetisiBeranggota->id))
        ->assertSessionHas('success');
    expect($kompetisiBeranggota->fresh()->status)->toBe('Dikirim');

    $pembinaan = pb17Proposal($pengaju, pb17Skema('Pembinaan'));
    $this->actingAs($pengaju)->post(route('proposal.kirim', $pembinaan->id))
        ->assertSessionHas('success');
    expect($pembinaan->fresh()->status)->toBe('Dikirim');
});

test('pb17: navigasi ganda hilang dan label Menunggu Keputusan Yayasan tampil', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    pb17Proposal($pengaju, pb17Skema('Pembinaan'), ['status' => 'Menunggu Keputusan']);

    $this->actingAs($pengaju)->get(route('proposal.index'))
        ->assertOk()
        ->assertSee('Status Proposal')
        ->assertDontSee('Database Proposal')
        ->assertSee('MENUNGGU KEPUTUSAN YAYASAN');
});

test('pb17: luaran menyimpan tautan jurnal dan menolak URL tidak valid', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $proposal = pb17Proposal($pengaju, pb17Skema('Pembinaan'), [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
    ]);

    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => 'Artikel uji',
        'status' => 'Published',
        'tautan_jurnal' => 'bukan-url',
    ])->assertSessionHasErrors('tautan_jurnal');

    $this->actingAs($pengaju)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => 'Artikel uji',
        'status' => 'Submitted',
        'tautan_jurnal' => 'https://jurnal.example.ac.id/article/view/1',
    ])->assertSessionHas('success');

    expect(Luaran::first()->tautan_jurnal)->toBe('https://jurnal.example.ac.id/article/view/1');
});

test('pb17: halaman Monev menampilkan pratinjau laporan kemajuan dan akhir', function () {
    $lppm = User::factory()->create(['role' => 'lppm']);
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $proposal = pb17Proposal($pengaju, pb17Skema('Pembinaan'), [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'file_laporan' => 'laporan/kemajuan.pdf',
        'file_laporan_akhir' => 'laporan/akhir.pdf',
    ]);

    $this->actingAs($lppm)->get(route('monev.show', $proposal))
        ->assertOk()
        ->assertSee('Preview Laporan Kemajuan')
        ->assertSee('Preview Laporan Akhir')
        ->assertSee('Logbook (0 entri)');
});
