
@extends('layouts.app')

@section('title', 'Logbook Pasca-Hibah')

@section('content')
<style>
    .halaman-logbook {
        color: #26352c;
    }

    .halaman-logbook .main-card {
        background: #fff;
        border: 1px solid #e5eee7;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
        transition: box-shadow .25s ease;
    }

    .halaman-logbook .main-card:hover {
        box-shadow: 0 8px 25px rgba(22, 101, 52, 0.10);
    }

    .halaman-logbook .page-title {
        font-weight: 750;
        color: #26352c;
    }

    .halaman-logbook .table-responsive {
        border-radius: 10px;
    }

    .halaman-logbook .table {
        width: 100%;
        margin-bottom: 0;
    }

    .halaman-logbook .table thead th {
        background: #f8f9fa;
        color: #343a40;
        border-bottom: 1px solid #e5e7eb;
        border-top: none;
        font-size: 13px;
        font-weight: 600;
        padding: 14px 12px;
        text-align: center;
        white-space: nowrap;
    }

    .halaman-logbook .table tbody td {
        padding: 14px 12px;
        vertical-align: middle;
        font-size: 13px;
        border-bottom: 1px solid #edf1ee;
    }

    .halaman-logbook .table tbody tr {
        transition: background-color .2s ease;
    }

    .halaman-logbook .table tbody tr:hover {
        background-color: #f0fdf4;
    }

    .halaman-logbook .badge-empty {
        display: inline-block;
        background: #f8f9fa;
        color: #8b949e;
        border: 1px dashed #dee2e6;
        padding: 6px 10px;
        border-radius: 8px;
        font-size: 11px;
        white-space: nowrap;
    }

    .halaman-logbook .badge.bg-success {
        background-color: #e8f5ed !important;
        color: #198754 !important;
        padding: 6px 10px;
        border-radius: 8px;
        font-weight: 600;
    }

    .halaman-logbook .btn-lihat {
        background: #e8f5ed;
        color: #198754;
        border: 1px solid #cce8d7;
        border-radius: 8px;
        font-weight: 600;
        padding: 6px 12px;
        transition: all .2s ease;
        white-space: nowrap;
    }

    .halaman-logbook .btn-lihat:hover {
        background: #198754;
        color: #fff;
        border-color: #198754;
        transform: translateY(-1px);
    }

    .halaman-logbook .alert {
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        .halaman-logbook .main-card {
            padding: 14px;
            border-radius: 12px;
        }

        .halaman-logbook .page-header {
            align-items: flex-start !important;
            gap: 12px;
        }

        .halaman-logbook .page-description {
            line-height: 1.5;
        }

        .halaman-logbook .table {
            min-width: 600px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .halaman-logbook *,
        .halaman-logbook *::before,
        .halaman-logbook *::after {
            transition-duration: .01ms !important;
            animation-duration: .01ms !important;
        }
    }
</style>

<div class="container py-4 halaman-logbook">
    <div class="main-card">

        {{-- HEADER --}}
        <div class="page-header d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="page-title mb-1">Logbook Pasca-Hibah</h4>
                <p class="text-muted small page-description mb-0">
                    Proposal yang disetujui pendanaannya. Pilih proposal untuk melihat dan mencatat logbook kegiatan.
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
                        <th style="min-width: 96px;">Entri Logbook</th>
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
                                        {{ $jumlah[$proposal->id] }} entri
                                    </span>
                                @else
                                    <span class="badge-empty">
                                        Belum ada entri
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">
                                <a href="{{ route('logbook.show', $proposal) }}"
                                   class="btn btn-sm btn-lihat">
                                    <i class="bi bi-journal-text me-1"></i>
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
