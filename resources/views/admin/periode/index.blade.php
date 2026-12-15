
@extends('layouts.app')

@section('title', 'Master Periode')

@section('content')

<style>
/* =====================================
   MASTER PERIODE - E-HIBAH
===================================== */

.master-periode {
    width: 100%;
    min-width: 0;
    color: #374151;
}

/* Kartu utama */
.master-periode .main-card {
    background: #ffffff;
    border: 1px solid #e5eee7;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
}

/* Judul */
.master-periode .page-title {
    color: #1f2937;
    font-size: 22px;
    font-weight: 750;
    letter-spacing: -0.3px;
    margin-bottom: 6px;
}

/* Deskripsi */
.master-periode .page-description {
    color: #6b7280;
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 20px;
}

/* Tombol tambah */
.master-periode .btn-tambah {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    background: #198754;
    color: #ffffff;
    border: 1px solid #198754;
    border-radius: 8px;
    padding: 9px 16px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
}

.master-periode .btn-tambah:hover {
    background: #157347;
    border-color: #157347;
    color: #ffffff;
    transform: translateY(-1px);
}

/* Alert */
.master-periode .alert {
    border: none;
    border-radius: 10px;
    padding: 12px 15px;
    font-size: 13px;
}

/* Pembungkus tabel */
.master-periode .table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border: 1px solid #e9eee9;
    border-radius: 10px;
}

/* Tabel */
.master-periode .table {
    width: 100%;
    min-width: 650px;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
}

/* Header tabel */
.master-periode .table thead th {
    background: #f8f9fa !important;
    color: #343a40 !important;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
    padding: 13px 10px;
    border: none;
    border-bottom: 1px solid #dee2e6;
    white-space: nowrap;
    vertical-align: middle;
}

/* Isi tabel */
.master-periode .table tbody td {
    background: #ffffff;
    color: #495057;
    font-size: 13px;
    padding: 12px 10px;
    border: none;
    border-bottom: 1px solid #edf0f2;
    vertical-align: middle;
}

/* Hover tabel */
.master-periode .table tbody tr:hover td {
    background: #f0fdf4;
}

/* Baris terakhir */
.master-periode .table tbody tr:last-child td {
    border-bottom: none;
}

/* Tombol Ubah */
.master-periode .btn-warning {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffe69c;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
    padding: 6px 11px;
    transition: 0.2s ease;
}

.master-periode .btn-warning:hover {
    background: #ffdf80;
    color: #664d03;
    border-color: #ffdf80;
}

/* Tombol Hapus */
.master-periode .btn-danger {
    background: #fce8e8;
    color: #b02a37;
    border: 1px solid #f5c2c7;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
    padding: 6px 11px;
    transition: 0.2s ease;
}

.master-periode .btn-danger:hover {
    background: #f1c5c8;
    color: #842029;
    border-color: #f1c5c8;
}

/* Kolom aksi */
.master-periode .aksi-buttons {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    white-space: nowrap;
}

/* TABLET */
@media (max-width: 991.98px) {
    .master-periode .main-card {
        padding: 18px;
    }

    .master-periode .page-title {
        font-size: 20px;
    }

    .master-periode .table {
        min-width: 650px;
    }
}

/* HP */
@media (max-width: 767.98px) {
    .master-periode .main-card {
        padding: 14px;
        border-radius: 12px;
    }

    .master-periode .page-title {
        font-size: 18px;
    }

    .master-periode .page-description {
        font-size: 12px;
        margin-bottom: 16px;
    }

    .master-periode .btn-tambah {
        font-size: 12px;
        padding: 8px 13px;
    }

    .master-periode .table-responsive {
        border-radius: 8px;
    }

    .master-periode .table {
        min-width: 650px;
    }

    .master-periode .table thead th {
        font-size: 11px;
        padding: 10px 8px;
    }

    .master-periode .table tbody td {
        font-size: 11px;
        padding: 9px 8px;
    }

    .master-periode .btn-warning,
    .master-periode .btn-danger {
        font-size: 10px;
        padding: 5px 8px;
    }

    .master-periode .alert {
        font-size: 12px;
        padding: 10px 12px;
    }
}

/* HP KECIL */
@media (max-width: 400px) {
    .master-periode .main-card {
        padding: 11px;
    }

    .master-periode .page-title {
        font-size: 17px;
    }
}
</style>

<div class="container-fluid px-0 py-3 master-periode">
    <div class="main-card">

        {{-- HEADER --}}
        <div class="mb-3">
            <h4 class="page-title">Master Periode</h4>

            <p class="page-description">
                Periode pengajuan hibah. Catatan: halaman kalender
                (Jadwal &amp; Kalender) masih memakai periode pertama
                di tabel ini — ubah tanggal lewat halaman kalender
                hanya mengubah periode pertama.
            </p>
        </div>

        {{-- ALERT --}}
        @if(session('success'))
            <div class="alert alert-success mb-3">
                <i class="bi bi-check-circle-fill me-2"></i>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger mb-3">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                {{ session('error') }}
            </div>
        @endif

        {{-- TOMBOL TAMBAH --}}
        <div class="mb-3">
            <a href="{{ route('admin.periode.create') }}" class="btn-tambah">
                <i class="bi bi-plus-circle-fill"></i>
                Tambah Periode
            </a>
        </div>

        {{-- TABEL PERIODE --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Nama Periode</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Selesai</th>
                        <th>Track</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($periodes as $periode)
                        <tr>
                            <td class="fw-semibold">
                                {{ $periode->nama }}
                            </td>

                            <td class="text-center text-nowrap">
                                {{ $periode->start_date ? $periode->start_date->format('d M Y') : '-' }}
                            </td>

                            <td class="text-center text-nowrap">
                                {{ $periode->end_date ? $periode->end_date->format('d M Y') : '-' }}
                            </td>

                            <td class="text-center">
                                {{ $periode->labelTrack() }}
                            </td>

                            <td>
                                <div class="aksi-buttons">

                                    {{-- UBAH --}}
                                    <a href="{{ route('admin.periode.edit', $periode) }}"
                                       class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil-square me-1"></i>
                                        Ubah
                                    </a>

                                    {{-- HAPUS --}}
                                    <form action="{{ route('admin.periode.destroy', $periode) }}"
                                          method="POST"
                                          class="d-inline"
                                          data-ehibah-confirm="Hapus periode {{ $periode->nama }}? Proposal yang memakai periode ini akan kehilangan periodenya."
                                          data-ehibah-confirm-title="Hapus Periode"
                                          data-ehibah-confirm-label="Hapus"
                                          data-ehibah-confirm-btn="btn-danger">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash3-fill me-1"></i>
                                            Hapus
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                <i class="bi bi-calendar-x fs-3 d-block mb-2"></i>
                                Belum ada periode.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

    </div>
</div>

@endsection
