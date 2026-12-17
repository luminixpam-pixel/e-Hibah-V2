<?php

// Notifikasi tenggat laporan (17 Des 2026).
// CATATAN: test ini BELUM dijalankan (tidak ada PHP di VM) —
// jalankan `php artisan test --filter=TenggatLaporan`
// di Herd sebelum menyatakan lolos.

use App\Helpers\TenggatLaporan;
use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Notification;
use App\Models\Proposal;
use App\Models\ProposalMember;
use App\Models\Skema;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function tlPeriode(array $attrs = []): HibahPeriod
{
    return HibahPeriod::create(array_merge([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ], $attrs));
}

function tlProposal(User $user, HibahPeriod $periode, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $skema = Skema::create([
        'kategori' => 'Pembinaan',
        'plafon' => 15000000,
        'kuota' => 0,
        'deskripsi' => 'Skema uji.',
        'syarat' => 'Dosen aktif.',
    ]);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal uji tenggat laporan',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'periode_id' => $periode->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 1000000,
        'file_path' => 'proposal_files/draft.pdf',
        'anggota' => [],
    ], $attrs));
}

test('tl: admin dan lppm mengatur tenggat per periode, pengaju ditolak', function () {
    $periode = tlPeriode();
    $admin = User::factory()->create(['role' => 'admin']);
    $lppm = User::factory()->create(['role' => 'lppm']);
    $pengaju = User::factory()->create(['role' => 'pengaju']);

    $this->actingAs($lppm)->post(route('monitoring.kalender.tenggat-laporan'), [
        'period_id' => $periode->id,
        'tenggat_laporan_kemajuan' => '2027-03-15',
        'tenggat_laporan_akhir' => '2027-07-15',
    ])->assertSessionHas('success');

    expect($periode->fresh()->tenggat_laporan_kemajuan->format('Y-m-d'))->toBe('2027-03-15')
        ->and($periode->fresh()->tenggat_laporan_akhir->format('Y-m-d'))->toBe('2027-07-15');

    // Tenggat akhir sebelum kemajuan ditolak.
    $this->actingAs($admin)->post(route('monitoring.kalender.tenggat-laporan'), [
        'period_id' => $periode->id,
        'tenggat_laporan_kemajuan' => '2027-07-15',
        'tenggat_laporan_akhir' => '2027-03-15',
    ])->assertSessionHasErrors('tenggat_laporan_akhir');

    $this->actingAs($pengaju)->post(route('monitoring.kalender.tenggat-laporan'), [
        'period_id' => $periode->id,
        'tenggat_laporan_kemajuan' => '2027-03-15',
    ])->assertForbidden();
});

test('tl: perpanjangan per proposal oleh admin mengalahkan tenggat periode', function () {
    $periode = tlPeriode(['tenggat_laporan_kemajuan' => now('Asia/Jakarta')->addDays(3)->toDateString()]);
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $admin = User::factory()->create(['role' => 'admin']);
    $proposal = tlProposal($pengaju, $periode);

    $this->actingAs($admin)->patch(route('proposal.tenggat-laporan', $proposal->id), [
        'tenggat_laporan_kemajuan' => now('Asia/Jakarta')->addDays(30)->toDateString(),
    ])->assertSessionHas('success');

    $daftar = TenggatLaporan::daftarUntukUser($pengaju);
    expect($daftar)->toHaveCount(1)
        ->and($daftar->first()['sisa_hari'])->toBe(30);

    $this->actingAs($pengaju)->patch(route('proposal.tenggat-laporan', $proposal->id), [
        'tenggat_laporan_kemajuan' => now('Asia/Jakarta')->addDays(60)->toDateString(),
    ])->assertForbidden();
});

test('tl: notifikasi H-7/H-3/H-1/hari-H dan terlambat, tanpa duplikat, berhenti setelah laporan masuk', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $anggota = User::factory()->create(['role' => 'pengaju']);
    $periode = tlPeriode(['tenggat_laporan_kemajuan' => '2027-03-15']);
    $proposal = tlProposal($pengaju, $periode);
    ProposalMember::create([
        'proposal_id' => $proposal->id,
        'user_id' => $anggota->id,
        'peran' => 'Anggota',
        'status_konfirmasi' => 'Diterima',
    ]);

    // H-7: ketua dan anggota Diterima sama-sama dapat notifikasi.
    Carbon::setTestNow('2027-03-08 08:00:00');
    TenggatLaporan::generateNotifikasiUntukUser($pengaju);
    TenggatLaporan::generateNotifikasiUntukUser($anggota);
    // Polling berulang tidak menggandakan.
    TenggatLaporan::generateNotifikasiUntukUser($pengaju);

    expect(Notification::where('user_id', $pengaju->id)->where('title', 'Tenggat Laporan Kemajuan 7 hari lagi')->count())->toBe(1)
        ->and(Notification::where('user_id', $anggota->id)->where('title', 'Tenggat Laporan Kemajuan 7 hari lagi')->count())->toBe(1);

    // H-6 di luar jendela pengingat: notifikasi lama dibersihkan.
    Carbon::setTestNow('2027-03-09 08:00:00');
    TenggatLaporan::generateNotifikasiUntukUser($pengaju);
    expect(Notification::where('user_id', $pengaju->id)->count())->toBe(0);

    // H-3, H-1, hari-H: judul mengikuti levelnya, tetap satu baris.
    foreach (['2027-03-12' => 3, '2027-03-14' => 1] as $tanggal => $hari) {
        Carbon::setTestNow($tanggal.' 08:00:00');
        TenggatLaporan::generateNotifikasiUntukUser($pengaju);
        expect(Notification::where('user_id', $pengaju->id)->pluck('title')->all())
            ->toBe(['Tenggat Laporan Kemajuan '.$hari.' hari lagi']);
    }

    Carbon::setTestNow('2027-03-15 07:00:00');
    TenggatLaporan::generateNotifikasiUntukUser($pengaju);
    expect(Notification::where('user_id', $pengaju->id)->pluck('title')->all())
        ->toBe(['Tenggat Laporan Kemajuan hari ini']);

    // Lewat tenggat: peringatan keterlambatan.
    Carbon::setTestNow('2027-03-17 08:00:00');
    TenggatLaporan::generateNotifikasiUntukUser($pengaju);
    expect(Notification::where('user_id', $pengaju->id)->pluck('title')->all())
        ->toBe(['Laporan Kemajuan terlambat'])
        ->and(TenggatLaporan::terlambat($proposal->fresh(), 'kemajuan'))->toBeTrue();

    // Laporan masuk: notifikasi berhenti dan dibersihkan.
    $proposal->update(['file_laporan' => 'laporan_kemajuan/uji.pdf']);
    TenggatLaporan::generateNotifikasiUntukUser($pengaju);
    expect(Notification::where('user_id', $pengaju->id)->count())->toBe(0)
        ->and(TenggatLaporan::daftarUntukUser($pengaju))->toBeEmpty();

    Carbon::setTestNow();
});

test('tl: kartu tenggat terdekat tampil di dasbor pengaju dan badge terlambat di daftar laporan lppm', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $lppm = User::factory()->create(['role' => 'lppm']);
    $periode = tlPeriode([
        'tenggat_laporan_kemajuan' => now('Asia/Jakarta')->subDays(2)->toDateString(),
        'tenggat_laporan_akhir' => now('Asia/Jakarta')->addDays(10)->toDateString(),
    ]);
    tlProposal($pengaju, $periode);

    $this->actingAs($pengaju)->get(route('dashboard.pengaju'))
        ->assertOk()
        ->assertSee('TENGGAT LAPORAN TERDEKAT')
        ->assertSee('Laporan Kemajuan')
        ->assertSee('terlambat 2 hari');

    $this->actingAs($lppm)->get(route('laporan.kemajuan.index'))
        ->assertOk()
        ->assertSee('Terlambat');

    // Pengaju tidak melihat badge terlambat versi pengelola.
    $this->actingAs($pengaju)->get(route('laporan.kemajuan.index'))
        ->assertOk()
        ->assertDontSee('>Terlambat<', false);
});
