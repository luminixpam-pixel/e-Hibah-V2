
@extends('layouts.app')

@section('title', 'Luaran Pasca-Hibah')

@section('content')
<style>

/* ==========================================
   TABEL LUARAN - STANDAR E-HIBAH
   ========================================== */

.halaman-luaran .table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 14px;
    border: 1px solid #dcebe1;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
}

.halaman-luaran .table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
    table-layout: auto;
}

/* HEADER HIJAU PASTEL */
.halaman-luaran .table thead th {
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

.halaman-luaran .table thead th:last-child {
    border-right: none;
}

/* ISI TABEL PUTIH */
.halaman-luaran .table tbody td {
    background-color: #fff !important;
    color: #495057;
    font-size: 13px;
    padding: 13px 12px;
    vertical-align: middle;
    border: none;
    border-right: 1px solid #edf1ee;
    border-bottom: 1px solid #edf1ee;
}

.halaman-luaran .table tbody td:last-child {
    border-right: none;
}

.halaman-luaran .table tbody tr:last-child td {
    border-bottom: none;
}

/* EFEK HOVER */
.halaman-luaran .table.table-hover tbody tr:hover td {
    background-color: #f5fbf7 !important;
}

/* BADGE JUMLAH LUARAN */
.halaman-luaran .badge.bg-success {
    background-color: #d9f2e2 !important;
    color: #198754 !important;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

/* BADGE BELUM ADA LUARAN */
.halaman-luaran .badge-empty {
    background: #f8f9fa;
    color: #8b949e;
    border: 1px dashed #dee2e6;
    padding: 6px 10px;
    border-radius: 8px;
    font-size: 11px;
    white-space: nowrap;
}

/* TOMBOL LIHAT */
.halaman-luaran .btn-lihat {
    background: #e8f5ed;
    color: #198754;
    border: 1px solid #cce8d7;
    border-radius: 8px;
    font-weight: 600;
    padding: 6px 12px;
    transition: all .2s ease;
    white-space: nowrap;
}

.halaman-luaran .btn-lihat:hover {
    background: #198754;
    color: #fff;
    border-color: #198754;
    transform: translateY(-1px);
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .halaman-luaran .table {
        min-width: 650px;
    }

    .halaman-luaran .table thead th {
        font-size: 12px;
        padding: 11px 9px;
    }

    .halaman-luaran .table tbody td {
        font-size: 12px;
        padding: 11px 9px;
    }
}

</style>

<div class="container py-4 halaman-luaran">
    <div class="main-card">

        {{-- HEADER --}}
        <div class="page-header d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="page-title mb-1">Luaran Pasca-Hibah</h4>
                <p class="text-muted small page-description mb-0">
                    Proposal yang disetujui pendanaannya. Pilih proposal untuk melihat dan mencatat luarannya (jurnal, prosiding, HKI, paten, buku; untuk PkM: berita media, video, produk/intervensi, outcome mitra).
                </p>
            </div>

            <div class="text-end">
                <div class="text-success small fw-bold">
                    <i class="bi bi-calendar-check me-1"></i>
                    {{ now()->translatedFormat('d F Y') }}
                </div>
            </div>
        </div>

        {{-- ALERT MESSAGES --}}
        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i>
                {{ session('error') }}
            </div>
        @endif

        {{-- TABEL PROPOSAL --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle table-compact">
                <thead>
                    <tr>
                        <th style="width: 36px; border-top-left-radius: 10px;">No</th>
                        <th class="text-start" style="min-width: 170px;">Judul & Pengusul</th>
                        <th style="min-width: 104px;">No. Pengajuan</th>
                        <th style="min-width: 96px;">Jumlah Luaran</th>
                        <th style="min-width: 96px; border-top-right-radius: 10px;">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($proposals as $index => $proposal)
                        <tr>
                            <td class="text-center fw-bold text-muted">
                                {{ $index + 1 }}
                            </td>

                            <td>
                                <div class="fw-bold text-dark mb-1">
                                    {{ Str::limit($proposal->judul, 70) }}
                                </div>

                                <div class="text-primary small">
                                    <i class="bi bi-person-circle me-1"></i>
                                    {{ $proposal->user->name ?? '-' }}
                                </div>
                            </td>

                            <td class="text-center">
                                {{ $proposal->no_pengajuan ?? '-' }}
                            </td>

                            <td class="text-center">
                                @if (($jumlah[$proposal->id] ?? 0) > 0)
                                    <span class="badge bg-success">
                                        {{ $jumlah[$proposal->id] }} luaran
                                    </span>
                                @else
                                    <span class="badge-empty">
                                        Belum ada luaran
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">
                                <a href="{{ route('luaran.show', $proposal) }}"
                                   class="btn btn-sm btn-lihat">
                                    <i class="bi bi-award me-1"></i>
                                    Lihat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada proposal yang disetujui.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
</div>
@endsection
