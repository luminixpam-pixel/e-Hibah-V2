
{{-- resources/views/proposal/cek-kuota.blade.php --}}
{{-- Halaman cek kuota dosen (Route GET /cek-kuota-dosen) --}}

@extends('layouts.app')

@section('title', 'Cek Kuota Dosen')

@section('content')
<style>
    .halaman-cek-kuota {
        color: #26352c;
    }

    .halaman-cek-kuota .page-title {
        color: #26352c;
        font-weight: 750;
    }

    .halaman-cek-kuota .page-description {
        line-height: 1.6;
        max-width: 950px;
    }

    .halaman-cek-kuota .main-card {
        background: #fff;
        border: 1px solid #e5eee7;
        border-radius: 15px;
        box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
        overflow: hidden;
        transition: box-shadow .25s ease;
    }

    .halaman-cek-kuota .main-card:hover {
        box-shadow: 0 8px 25px rgba(22, 101, 52, 0.10);
    }

    .halaman-cek-kuota .table-responsive {
        border-radius: 15px;
    }

    .halaman-cek-kuota .table {
        width: 100%;
        margin-bottom: 0;
    }

    .halaman-cek-kuota .table thead th {
        background: #f8f9fa;
        color: #343a40;
        border-top: none;
        border-bottom: 1px solid #e5e7eb;
        font-size: 13px;
        font-weight: 600;
        padding: 14px 10px;
        text-align: center;
        white-space: nowrap;
    }

    .halaman-cek-kuota .table tbody td {
        padding: 14px 10px;
        vertical-align: middle;
        font-size: 13px;
        border-bottom: 1px solid #edf1ee;
    }

    .halaman-cek-kuota .table tbody tr {
        transition: background-color .2s ease;
    }

    .halaman-cek-kuota .table tbody tr:hover {
        background: #f0fdf4;
    }

    .halaman-cek-kuota .table-padat {
        table-layout: auto;
    }

    .halaman-cek-kuota .table-padat td,
    .halaman-cek-kuota .table-padat th {
        white-space: nowrap;
    }

    .halaman-cek-kuota .table-padat td:first-child,
    .halaman-cek-kuota .table-padat th:first-child {
        white-space: normal;
    }

    .halaman-cek-kuota .badge {
        padding: 6px 10px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
    }

    .halaman-cek-kuota .badge.bg-success {
        background: #e8f5ed !important;
        color: #198754 !important;
    }

    .halaman-cek-kuota .badge.bg-secondary {
        background: #f1f3f5 !important;
        color: #6c757d !important;
    }

    .halaman-cek-kuota .badge.bg-danger {
        background: #fdecec !important;
        color: #dc3545 !important;
    }

    .halaman-cek-kuota .info-note {
        background: #f8faf9;
        border-left: 3px solid #198754;
        border-radius: 8px;
        padding: 12px 15px;
        line-height: 1.6;
    }

    .halaman-cek-kuota .btn {
        border-radius: 9px;
        padding: 9px 15px;
        font-size: 13px;
        font-weight: 600;
        transition: all .2s ease;
    }

    .halaman-cek-kuota .btn-success {
        background: #198754;
        border-color: #198754;
    }

    .halaman-cek-kuota .btn-success:hover {
        background: #146c43;
        border-color: #146c43;
        transform: translateY(-1px);
    }

    .halaman-cek-kuota .btn-outline-primary {
        color: #198754;
        border-color: #198754;
    }

    .halaman-cek-kuota .btn-outline-primary:hover {
        color: #fff;
        background: #198754;
        border-color: #198754;
        transform: translateY(-1px);
    }

    @media (max-width: 768px) {
        .halaman-cek-kuota .table {
            min-width: 650px;
        }

        .halaman-cek-kuota .page-title {
            font-size: 20px;
        }

        .halaman-cek-kuota .action-buttons {
            flex-direction: column;
            align-items: stretch;
        }

        .halaman-cek-kuota .action-buttons .btn {
            width: 100%;
            text-align: center;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .halaman-cek-kuota *,
        .halaman-cek-kuota *::before,
        .halaman-cek-kuota *::after {
            transition-duration: .01ms !important;
            animation-duration: .01ms !important;
        }
    }

/* ==========================================
   TABEL STANDAR E-HIBAH
   Mengikuti tampilan Daftar Proposal
   ========================================== */

.halaman-cek-kuota .main-card {
    background: #fff;
    border: 1px solid #e5eee7;
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.07);
    overflow: hidden;
}

.halaman-cek-kuota .table-responsive {
    width: 100%;
    overflow-x: auto;
    border-radius: 14px;
}

.halaman-cek-kuota .table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
    table-layout: auto;
}

/* HEADER TABEL */
.halaman-cek-kuota .table thead th {
    background: #e7f5ec !important;
    color: #216b45 !important;
    font-size: 14px;
    font-weight: 700;
    text-align: center;
    vertical-align: middle;
    padding: 13px 12px;
    border-top: 1px solid #dcebe1;
    border-bottom: 1px solid #dcebe1;
    border-right: 1px solid #dcebe1;
    white-space: nowrap;
}

.halaman-cek-kuota .table thead th:first-child {
    border-left: 1px solid #dcebe1;
    border-top-left-radius: 13px;
}

.halaman-cek-kuota .table thead th:last-child {
    border-top-right-radius: 13px;
}

/* ISI TABEL PUTIH */
.halaman-cek-kuota .table tbody td {
    background: #fff !important;
    color: #495057;
    font-size: 13px;
    padding: 13px 12px;
    vertical-align: middle;
    border-bottom: 1px solid #e9efeb;
    border-right: 1px solid #e9efeb;
}

.halaman-cek-kuota .table tbody td:first-child {
    border-left: 1px solid #e9efeb;
}

/* HOVER HIJAU MUDA */
.halaman-cek-kuota .table tbody tr:hover td {
    background: #f5fbf7 !important;
}

/* KOLOM SKEMA */
.halaman-cek-kuota .table tbody td:first-child {
    color: #26352c;
    font-weight: 600;
}

/* BADGE STATUS */
.halaman-cek-kuota .table .badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.halaman-cek-kuota .table .badge.bg-success {
    background: #d9f2e2 !important;
    color: #198754 !important;
}

.halaman-cek-kuota .table .badge.bg-secondary {
    background: #e9ecef !important;
    color: #6c757d !important;
}

.halaman-cek-kuota .table .badge.bg-danger {
    background: #fde2e2 !important;
    color: #c62828 !important;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .halaman-cek-kuota .table {
        min-width: 700px;
    }
}

</style>

<div class="container-fluid px-0 mt-4 mb-5 halaman-cek-kuota">

    {{-- HEADER --}}
    <div class="mb-4">
        <h4 class="page-title mb-1">Cek Kuota Dosen</h4>
        <p class="text-muted page-description mb-0">
            Kuota keikutsertaan dihitung <strong>per kategori skema</strong>
            (sebagai ketua atau anggota). Hanya proposal yang sudah dikirim
            yang dihitung; draft tidak menghabiskan kuota.
        </p>
    </div>

    {{-- TABEL KUOTA --}}
    <div class="main-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-compact table-padat">
                <thead>
                    <tr>
                        <th style="min-width: 100px;">Skema</th>
                        <th class="text-center" style="min-width: 104px;">Plafon</th>
                        <th class="text-center" style="min-width: 44px;">Ketua</th>
                        <th class="text-center" style="min-width: 48px;">Anggota</th>
                        <th class="text-center" style="min-width: 44px;">Total</th>
                        <th class="text-center" style="min-width: 80px;">Kuota</th>
                        <th class="text-center" style="min-width: 104px;">Sisa</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($kuotaPerSkema as $row)
                        <tr>
                            <td class="fw-bold">
                                {{ $row['skema']->label() }}
                            </td>

                            {{-- Plafon 0 berarti belum ditetapkan --}}
                            <td class="text-center">
                                {{ $row['skema']->plafon > 0
                                    ? 'Rp '.number_format($row['skema']->plafon, 0, ',', '.')
                                    : 'Belum ditetapkan' }}
                            </td>

                            <td class="text-center">
                                {{ $row['sebagaiKetua'] }}
                            </td>

                            <td class="text-center">
                                {{ $row['sebagaiAnggota'] }}
                            </td>

                            <td class="text-center fw-bold">
                                {{ $row['total'] }}
                            </td>

                            <td class="text-center">
                                {{ $row['kuota'] > 0
                                    ? $row['kuota']
                                    : 'Belum ditetapkan' }}
                            </td>

                            <td class="text-center">
                                @if ($row['kuota'] <= 0)
                                    <span class="badge bg-secondary">
                                        Belum ditetapkan
                                    </span>
                                @elseif ($row['sisa'] > 0)
                                    <span class="badge bg-success">
                                        {{ $row['sisa'] }} lagi
                                    </span>
                                @else
                                    <span class="badge bg-danger">
                                        Penuh
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada data skema. Hubungi admin LPPM.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- INFORMASI --}}
    <div class="info-note text-muted small mt-3 mb-4">
        <i class="bi bi-info-circle text-success me-1"></i>
        Proposal yang dibuat sebelum sistem skema diberlakukan
        (tanpa skema) tidak masuk hitungan per skema di atas.
    </div>

    {{-- TOMBOL AKSI --}}
    <div class="d-flex flex-wrap gap-2 action-buttons">
        <a href="{{ route('proposal.create') }}" class="btn btn-success">
            <i class="bi bi-plus-circle me-1"></i>
            Ajukan Proposal Baru
        </a>

        <a href="{{ route('proposal.index') }}" class="btn btn-outline-primary">
            <i class="bi bi-list-ul me-1"></i>
            Lihat Daftar Proposal
        </a>
    </div>

</div>
@endsection
