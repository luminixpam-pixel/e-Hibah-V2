@extends('layouts.app')

@section('title', 'Temuan Monev')

@section('content')
<style>

/* ===== STANDAR TABEL E-HIBAH ===== */

.table-responsive {
    width: 100%;
    overflow-x: auto;
    border-radius: 14px;
    border: 1px solid #dcebe1;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
}

.table-responsive .table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
    table-layout: auto;
}

/* HEADER */
.table-responsive .table thead th {
    background-color: #e8f5ed !important;
    color: #216b45 !important;
    font-size: 14px;
    font-weight: 700;
    text-align: center;
    vertical-align: middle;
    padding: 13px 12px;
    border: none;
    border-right: 1px solid #d9e9df;
    border-bottom: 1px solid #d9e9df;
    white-space: nowrap;
}

.table-responsive .table thead th:last-child {
    border-right: none;
}

/* ISI TABEL */
.table-responsive .table tbody td {
    background-color: #ffffff !important;
    color: #495057;
    font-size: 13px;
    padding: 13px 12px;
    vertical-align: middle;
    border: none;
    border-right: 1px solid #edf1ee;
    border-bottom: 1px solid #edf1ee;
}

.table-responsive .table tbody td:last-child {
    border-right: none;
}

.table-responsive .table tbody tr:last-child td {
    border-bottom: none;
}

/* HOVER */
.table-responsive .table.table-hover tbody tr:hover td {
    background-color: #f5fbf7 !important;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .table-responsive .table thead th {
        font-size: 12px;
        padding: 11px 9px;
    }

    .table-responsive .table tbody td {
        font-size: 12px;
        padding: 11px 9px;
    }
}

</style>

<div class="container-fluid px-0 py-4">
    <div class="main-card">
        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-extrabold text-dark mb-1">Temuan Monitoring &amp; Evaluasi</h4>
                <p class="text-muted small">Temuan monev pada proposal yang sudah Disetujui, beserta tindak lanjut RTL.</p>
            </div>
            <div class="text-end">
                <div class="text-success small fw-bold">
                    <i class="bi bi-calendar-check me-1"></i> {{ now()->translatedFormat('d F Y') }}
                </div>
            </div>
        </div>

        {{-- ALERT MESSAGES --}}
        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            </div>
        @endif

        {{-- TABEL TEMUAN --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle table-compact table-padat">
                <thead>
                    <tr>
                        <th style="width: 32px; border-top-left-radius: 15px;">No</th>
                        <th class="text-start" style="min-width: 120px;">Judul Proposal &amp; Pengusul</th>
                        <th class="text-start" style="min-width: 120px;">Uraian Temuan</th>
                        <th style="min-width: 84px;">Status Temuan</th>
                        <th style="min-width: 72px;">Diperbarui</th>
                        <th style="min-width: 112px; border-top-right-radius: 15px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($findings as $index => $finding)
                        <tr>
                            <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>
                            <td>
                                <div class="fw-bold text-dark mb-1">{{ Str::limit($finding->proposal->judul ?? '-', 70) }}</div>
                                <div class="text-primary small">
                                    <i class="bi bi-person-circle me-1"></i> {{ $finding->proposal->user->name ?? '-' }}
                                </div>
                            </td>
                            <td>{{ Str::limit($finding->uraian_temuan, 120) }}</td>
                            <td class="text-center">
                                @if ($finding->status_temuan === 'Open')
                                    <span class="badge-status badge-open">Open</span>
                                @elseif ($finding->status_temuan === 'In_Review')
                                    <span class="badge-status badge-in-review">In Review</span>
                                @else
                                    <span class="badge-status badge-closed">Closed</span>
                                @endif
                            </td>
                            <td class="text-center small text-muted text-nowrap">{{ $finding->updated_at->format('d/m/Y') }}</td>
                            <td class="text-center">
                                <div class="aksi-monev">
                                    <a href="{{ route('monev.show', $finding->proposal_id) }}" class="btn-lihat shadow-sm">
                                        <i class="bi bi-eye-fill"></i>
                                        <span>Lihat</span>
                                    </a>
                                    {{-- Berkas RTL & bukti perbaikan (UB5, butir 6):
                                         tombol Preview + Unduh mengikuti pola
                                         ehibahPreview yang sama dengan halaman
                                         lain (atribut data-preview-*; handler
                                         global di layouts/app.blade.php yang
                                         membuka modal bersama). Hanya tampil
                                         bila berkasnya ada; route download/
                                         preview sudah ada (monev.download /
                                         monev.preview) dengan otorisasi yang
                                         sama seperti "Lihat" (canViewProposal
                                         di MonevController). --}}
                                    @if ($finding->file_rtl)
                                        <a href="{{ route('monev.download', [$finding, 'rtl']) }}" class="btn-monev-file shadow-sm">
                                            <i class="bi bi-file-earmark-arrow-down-fill"></i>
                                            <span>Unduh RTL</span>
                                        </a>
                                        <button type="button" class="btn-monev-file shadow-sm" data-preview-url="{{ route('monev.preview', [$finding, 'rtl']) }}" data-previewable="{{ in_array(strtolower(pathinfo($finding->file_rtl ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? '1' : '0' }}" data-preview-title="RTL - {{ $finding->proposal->judul ?? '' }}" data-download-url="{{ route('monev.download', [$finding, 'rtl']) }}">
                                            <i class="bi bi-eye-fill"></i>
                                            <span>Preview RTL</span>
                                        </button>
                                    @endif
                                    @if ($finding->bukti_perbaikan)
                                        <a href="{{ route('monev.download', [$finding, 'bukti']) }}" class="btn-monev-file shadow-sm">
                                            <i class="bi bi-file-earmark-arrow-down-fill"></i>
                                            <span>Unduh Bukti</span>
                                        </a>
                                        <button type="button" class="btn-monev-file shadow-sm" data-preview-url="{{ route('monev.preview', [$finding, 'bukti']) }}" data-previewable="{{ in_array(strtolower(pathinfo($finding->bukti_perbaikan ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? '1' : '0' }}" data-preview-title="Bukti Perbaikan - {{ $finding->proposal->judul ?? '' }}" data-download-url="{{ route('monev.download', [$finding, 'bukti']) }}">
                                            <i class="bi bi-eye-fill"></i>
                                            <span>Preview Bukti</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                Belum ada temuan monev.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Batch 1b: proposal yang sudah didanai tapi BELUM punya
             temuan monev — sebelumnya tidak ada jalan masuk ke form
             "Catat Temuan Monev Baru" selain mengetik URL manual.
             Tombol membuka monev.show (form buat temuan ada di sana
             untuk LPPM); peran lain hanya melihat ("Lihat"). --}}
        @if ($proposalTanpaTemuan->isNotEmpty())
            <div class="mt-5">
                <h5 class="fw-extrabold text-dark mb-1">Proposal Didanai Tanpa Temuan</h5>
                <p class="text-muted small mb-3">Proposal yang sudah Disetujui pendanaannya dan belum memiliki temuan monev.</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-compact table-padat">
                        <thead>
                            <tr>
                                <th style="width: 32px; border-top-left-radius: 15px;">No</th>
                                <th class="text-start" style="min-width: 120px;">Judul Proposal &amp; Pengusul</th>
                                <th style="min-width: 112px; border-top-right-radius: 15px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($proposalTanpaTemuan as $index => $proposal)
                                <tr>
                                    <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark mb-1">{{ Str::limit($proposal->judul ?? '-', 70) }}</div>
                                        <div class="text-primary small">
                                            <i class="bi bi-person-circle me-1"></i> {{ $proposal->user->name ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('monev.show', $proposal->id) }}" class="btn-lihat shadow-sm">
                                            <i class="bi bi-clipboard-plus-fill"></i>
                                            <span>{{ $user->role === 'lppm' ? 'Catat Temuan' : 'Lihat' }}</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
