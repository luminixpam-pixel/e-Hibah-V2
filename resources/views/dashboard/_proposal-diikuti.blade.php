{{-- resources/views/dashboard/_proposal-diikuti.blade.php --}}
{{-- Seksi "Proposal yang Saya Ikuti" — dipakai semua dashboard peran
     SELAIN pengaju (T3 uji manual regresi #12): keanggotaan dicek
     lewat proposal_members, bukan lewat role, jadi anggota tim
     ber-role apa pun (reviewer, lppm, dekan, kepala_lppm, admin)
     melihat proposal yang diikutinya di dashboardnya sendiri.
     Tampilan disamakan dengan dashboard pengaju (16 Des 2026):
     panel, badge, dan empty state yang sama. Variabel
     $proposalDiikuti diisi RoleDashboardController::proposalDiikutiUntuk(). --}}
<div class="diikuti-panel">
    <div class="diikuti-header">
        <div>
            <h5 class="fw-bold mb-1">Proposal yang Saya Ikuti</h5>
            <p class="text-muted small mb-0">
                Proposal yang Anda ikuti sebagai anggota tim
            </p>
        </div>
        <a href="{{ route('anggota.undangan') }}" class="diikuti-link">
            Undangan <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="diikuti-list">
        @forelse ($proposalDiikuti ?? [] as $p)
            @php $keanggotaanSaya = $p->members->first(); @endphp
            <div class="diikuti-item">
                <div class="diikuti-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="diikuti-detail">
                    <h6 class="fw-bold mb-2">{{ $p->judul }}</h6>
                    <small class="diikuti-no">
                        <i class="bi bi-person me-1"></i>Ketua: {{ $p->nama_ketua }}
                        @if ($p->skema)
                            · {{ $p->skema->label() }}
                        @endif
                        @if ($p->no_pengajuan)
                            · {{ $p->no_pengajuan }}
                        @endif
                    </small>
                    <div class="diikuti-meta">
                        <span class="diikuti-status">{{ $p->labelStatus() }}</span>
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
                    <small class="diikuti-date">
                        <i class="bi bi-calendar3 me-1"></i>{{ $p->created_at?->format('d M Y') }}
                    </small>
                </div>
            </div>
        @empty
            <div class="diikuti-empty">
                <div class="diikuti-empty-icon">
                    <i class="bi bi-people"></i>
                </div>
                <h6 class="fw-bold">Belum Ada Proposal yang Diikuti</h6>
                <p class="text-muted small">
                    Anda belum terdaftar sebagai anggota tim di proposal mana pun.
                </p>
            </div>
        @endforelse
    </div>
</div>

<style>
.diikuti-panel {
    background: #fff;
    border: 1px solid #e3ece5;
    border-radius: 18px;
    margin-top: 24px;
    margin-bottom: 24px;
    overflow: hidden;
}
.diikuti-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid #eef2ef;
}
.diikuti-link {
    color: #216b45;
    font-weight: 600;
    text-decoration: none;
    font-size: 14px;
    white-space: nowrap;
}
.diikuti-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 13px 18px;
    border-bottom: 1px solid #eef2ef;
}
.diikuti-item:last-child { border-bottom: none; }
.diikuti-item:hover { background: #f9fbf9; }
.diikuti-icon {
    width: 38px;
    height: 38px;
    min-width: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e8f3ec;
    color: #246b4b;
    border-radius: 12px;
    font-size: 18px;
}
.diikuti-detail { flex: 1; min-width: 0; }
.diikuti-no { color: #5b7a68; display: block; }
.diikuti-meta { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; align-items: center; }
.diikuti-status {
    background: #eef2ef;
    color: #4a5d50;
    border-radius: 999px;
    padding: 2px 10px;
    font-size: 11px;
    font-weight: 600;
}
.diikuti-date { color: #8a978d; display: block; margin-top: 6px; }
.diikuti-empty { text-align: center; padding: 44px 20px; }
.diikuti-empty-icon { font-size: 40px; color: #b9d2c2; margin-bottom: 10px; }
</style>
