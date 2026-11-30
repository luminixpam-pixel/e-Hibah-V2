{{-- resources/views/dashboard/_proposal-diikuti.blade.php --}}
{{-- Seksi "Proposal yang Saya Ikuti" — dipakai semua dashboard peran
     SELAIN pengaju (T3 uji manual regresi #12): keanggotaan dicek
     lewat proposal_members, bukan lewat role, jadi anggota tim
     ber-role apa pun (reviewer, verifikator, lppm, dekan,
     kepala_lppm, admin) melihat proposal yang diikutinya di
     dashboardnya sendiri. Dashboard pengaju punya seksi yang sama
     dengan gaya sendiri (dashboard/pengaju.blade.php) dan tidak
     memakai partial ini. Variabel $proposalDiikuti diisi
     RoleDashboardController::proposalDiikutiUntuk(). --}}
<div class="card mb-4 mt-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-1">Proposal yang Saya Ikuti</h5>
                <p class="text-muted small mb-0">
                    Proposal yang Anda ikuti sebagai anggota tim
                </p>
            </div>
            <a href="{{ route('anggota.undangan') }}" class="btn btn-sm btn-outline-primary">
                Undangan <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        @forelse ($proposalDiikuti ?? [] as $p)
            @php $keanggotaanSaya = $p->members->first(); @endphp
            <div class="border rounded p-3 mb-2">
                <h6 class="fw-bold mb-1">{{ $p->judul }}</h6>
                <small class="text-muted">
                    <i class="bi bi-person me-1"></i>Ketua: {{ $p->nama_ketua }}
                    @if ($p->skema)
                        · {{ $p->skema->label() }}
                    @endif
                    @if ($p->no_pengajuan)
                        · {{ $p->no_pengajuan }}
                    @endif
                </small>
                <div class="mt-1">
                    <span class="badge bg-light text-dark border">{{ $p->status }}</span>
                    @if ($keanggotaanSaya && $keanggotaanSaya->status_konfirmasi === 'Diterima')
                        <span class="badge bg-success">Anggota — Diterima</span>
                    @elseif ($keanggotaanSaya)
                        <span class="badge bg-warning text-dark">Menunggu konfirmasi</span>
                    @endif
                </div>
                <div class="d-flex gap-2 mt-2">
                    <a href="{{ route('anggota.proposal.show', $p->id) }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-eye me-1"></i>Lihat Detail
                    </a>
                    @if ($keanggotaanSaya && $keanggotaanSaya->status_konfirmasi === 'Menunggu')
                        <a href="{{ route('anggota.undangan') }}" class="btn btn-outline-secondary btn-sm">
                            Jawab Undangan
                        </a>
                    @endif
                </div>
                <small class="text-muted">
                    <i class="bi bi-calendar3 me-1"></i>{{ $p->created_at?->format('d M Y') }}
                </small>
            </div>
        @empty
            <p class="text-muted small mb-0">
                Anda belum terdaftar sebagai anggota tim di proposal mana pun.
            </p>
        @endforelse
    </div>
</div>
