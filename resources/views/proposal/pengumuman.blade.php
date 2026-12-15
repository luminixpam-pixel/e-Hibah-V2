
@extends('layouts.app')

@section('title', 'Pengumuman Proposal Lolos Pendanaan')

@section('content')
<style>
    .halaman-pengumuman {
        color: #26352c;
    }

    /* KARTU UTAMA */
    .halaman-pengumuman .main-card {
        background: #fff;
        border: 1px solid #e5eee7;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
        transition: box-shadow .25s ease;
    }

    .halaman-pengumuman .main-card:hover {
        box-shadow: 0 8px 25px rgba(22, 101, 52, 0.10);
    }

    /* HEADER HALAMAN */
    .halaman-pengumuman .page-title {
        color: #26352c;
        font-weight: 750;
    }

    .halaman-pengumuman .title-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        background: #e8f5ed;
        color: #198754;
        border-radius: 12px;
        margin-right: 10px;
    }

    /* TABEL STANDAR E-HIBAH */
    .halaman-pengumuman .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 14px;
        border: 1px solid #dcebe1;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
    }

    .halaman-pengumuman .table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
        table-layout: auto;
    }

    /* HEADER HIJAU PASTEL */
    .halaman-pengumuman .table thead th {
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

    .halaman-pengumuman .table thead th:last-child {
        border-right: none;
    }

    /* ISI TABEL PUTIH */
    .halaman-pengumuman .table tbody td {
        background-color: #fff !important;
        color: #495057;
        font-size: 13px;
        padding: 13px 12px;
        vertical-align: middle;
        border: none;
        border-right: 1px solid #edf1ee;
        border-bottom: 1px solid #edf1ee;
    }

    .halaman-pengumuman .table tbody td:last-child {
        border-right: none;
    }

    .halaman-pengumuman .table tbody tr:last-child td {
        border-bottom: none;
    }

    /* HOVER */
    .halaman-pengumuman .table.table-hover tbody tr:hover td {
        background-color: #f5fbf7 !important;
    }

    /* NOMOR */
    .halaman-pengumuman .nomor {
        color: #6b7280;
        font-weight: 600;
        text-align: center;
        width: 55px;
    }

    /* JUDUL PROPOSAL */
    .halaman-pengumuman .judul-proposal {
        color: #26352c;
        font-weight: 600;
        line-height: 1.5;
    }

    /* NAMA PENGUSUL */
    .halaman-pengumuman .nama-pengusul {
        color: #198754;
        font-weight: 500;
        white-space: nowrap;
    }

    /* TANGGAL DISETUJUI */
    .halaman-pengumuman .tanggal-disetujui {
        display: inline-block;
        background: #e8f5ed;
        color: #198754;
        padding: 6px 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* KONDISI KOSONG */
    .halaman-pengumuman .empty-state {
        background: #f8faf9;
        border: 1px dashed #dce7df;
        border-radius: 12px;
        padding: 35px 20px;
        text-align: center;
        color: #6b7280;
    }

    .halaman-pengumuman .empty-state i {
        display: block;
        font-size: 35px;
        color: #9ca3af;
        margin-bottom: 10px;
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
        .halaman-pengumuman .main-card {
            padding: 14px;
            border-radius: 12px;
        }

        .halaman-pengumuman .table {
            min-width: 650px;
        }

        .halaman-pengumuman .table thead th {
            font-size: 12px;
            padding: 11px 9px;
        }

        .halaman-pengumuman .table tbody td {
            font-size: 12px;
            padding: 11px 9px;
        }

        .halaman-pengumuman .page-title {
            font-size: 18px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .halaman-pengumuman *,
        .halaman-pengumuman *::before,
        .halaman-pengumuman *::after {
            transition-duration: .01ms !important;
            animation-duration: .01ms !important;
        }
    }
</style>

<div class="container py-4 halaman-pengumuman">
    <div class="main-card">

        {{-- HEADER --}}
        <div class="d-flex align-items-center mb-4">


            <div>
                <h4 class="page-title mb-1">
                    Pengumuman Proposal Lolos Pendanaan
                </h4>
                <p class="text-muted small mb-0">
                    Daftar proposal yang telah disetujui untuk mendapatkan pendanaan.
                </p>
            </div>
        </div>

        {{-- TABEL PROPOSAL --}}
        @if($proposals->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th style="width: 55px;">No</th>
                            <th class="text-start" style="min-width: 250px;">
                                Judul Proposal
                            </th>
                            <th style="min-width: 170px;">
                                Pengusul
                            </th>
                            <th style="min-width: 150px;">
                                Tanggal Disetujui
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($proposals as $index => $proposal)
                            <tr>
                                <td class="nomor">
                                    {{ $index + 1 }}
                                </td>

                                <td>
                                    <div class="judul-proposal">
                                        {{ $proposal->judul }}
                                    </div>
                                </td>

                                <td>
                                    <div class="nama-pengusul">
                                        <i class="bi bi-person-circle me-1"></i>
                                        {{ $proposal->user->name ?? '-' }}
                                    </div>
                                </td>

                                <td class="text-center">
                                    <span class="tanggal-disetujui">
                                        <i class="bi bi-calendar-check me-1"></i>
                                        {{ $proposal->updated_at->format('d M Y') }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <div class="fw-semibold mb-1">
                    Belum Ada Proposal Lolos Pendanaan
                </div>
                <div class="small">
                    Daftar proposal yang disetujui akan ditampilkan di halaman ini.
                </div>
            </div>
        @endif

    </div>
</div>
@endsection
