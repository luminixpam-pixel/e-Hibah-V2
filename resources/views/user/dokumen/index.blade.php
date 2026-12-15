
@extends('layouts.app')

@section('title', 'Dokumen Penting')

@section('content')

<style>
/* =====================================
   DOKUMEN & PEDOMAN - E-HIBAH STYLE
===================================== */

body {
    background-color: #f0fdf4;
}

.halaman-dokumen {
    width: 100%;
    min-width: 0;
    color: #374151;
}

/* KARTU UTAMA */
.halaman-dokumen .main-card {
    background: #ffffff;
    border: 1px solid #e5eee7;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
}

/* HEADER */
.halaman-dokumen .page-title {
    color: #1f2937;
    font-size: 22px;
    font-weight: 750;
    letter-spacing: -0.3px;
    margin-bottom: 6px;
}

.halaman-dokumen .page-description {
    color: #6b7280;
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 0;
}

.halaman-dokumen .header-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e8f5e9;
    color: #198754;
    border-radius: 12px;
    flex-shrink: 0;
}

/* JUDUL BAGIAN */
.halaman-dokumen .section-title {
    color: #1f2937;
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 15px;
}

/* ALERT */
.halaman-dokumen .alert {
    border: none;
    border-radius: 10px;
    padding: 12px 15px;
    font-size: 13px;
}

/* FORM ADMIN */
.halaman-dokumen .admin-setting-card {
    background: #f0fdf4;
    border: 1px solid #d1e7dd;
    border-radius: 13px;
    padding: 20px;
    margin-bottom: 28px;
}

.halaman-dokumen .form-title {
    color: #1f2937;
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 16px;
}

.halaman-dokumen .form-label {
    color: #495057;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 7px;
}

.halaman-dokumen .form-control {
    min-height: 42px;
    border: 1px solid #dce5df;
    border-radius: 8px;
    font-size: 13px;
    color: #374151;
    background: #ffffff;
    box-shadow: none;
}

.halaman-dokumen .form-control:focus {
    border-color: #198754;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.10);
}

/* TOMBOL PUBLIKASIKAN */
.halaman-dokumen .btn-publikasikan {
    width: 100%;
    min-height: 42px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    background: #198754;
    color: #ffffff;
    border: 1px solid #198754;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    transition: all 0.2s ease;
}

.halaman-dokumen .btn-publikasikan:hover {
    background: #157347;
    border-color: #157347;
    color: #ffffff;
    transform: translateY(-1px);
}

/* PEMBUNGKUS TABEL */
.halaman-dokumen .table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border: 1px solid #e9eee9;
    border-radius: 10px;
}

/* TABEL */
.halaman-dokumen .table {
    width: 100%;
    min-width: 700px;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
}

/* HEADER TABEL */
.halaman-dokumen .table thead th {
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

/* ISI TABEL */
.halaman-dokumen .table tbody td {
    background: #ffffff;
    color: #495057;
    font-size: 13px;
    padding: 12px 10px;
    border: none;
    border-bottom: 1px solid #edf0f2;
    vertical-align: middle;
}

/* HOVER */
.halaman-dokumen .table tbody tr:hover td {
    background: #f0fdf4;
}

.halaman-dokumen .table tbody tr:last-child td {
    border-bottom: none;
}

/* BARIS DOKUMEN TERSEMBUNYI */
.halaman-dokumen .table tbody tr.row-hidden td {
    background: #f8f9fa;
    color: #6b7280;
}

.halaman-dokumen .table tbody tr.row-hidden {
    opacity: 0.8;
}

/* NAMA DOKUMEN */
.halaman-dokumen .document-name {
    color: #343a40;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.halaman-dokumen .document-id {
    display: inline-block;
    color: #8a929a;
    font-size: 11px;
    margin-top: 3px;
}

/* BADGE STATUS */
.halaman-dokumen .status-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.halaman-dokumen .status-visible {
    background: #d1e7dd;
    color: #146c43;
}

.halaman-dokumen .status-hidden {
    background: #e9ecef;
    color: #495057;
}

/* TOMBOL UNDUH DAN PREVIEW */
.halaman-dokumen .btn-download-doc {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 34px;
    padding: 7px 11px;
    background: #e3f2fd;
    color: #1565c0;
    border: 1px solid transparent;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    transition: all 0.2s ease;
}

.halaman-dokumen .btn-download-doc:hover {
    background: #bbdefb;
    color: #0d47a1;
    transform: translateY(-1px);
}

/* TOMBOL TAMPIL/SEMBUNYIKAN */
.halaman-dokumen .btn-visibility {
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 7px;
    font-size: 13px;
}

/* TOMBOL HAPUS */
.halaman-dokumen .btn-delete {
    min-height: 34px;
    padding: 6px 10px;
    background: #fce8e8;
    color: #b02a37;
    border: 1px solid #f5c2c7;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    transition: all 0.2s ease;
}

.halaman-dokumen .btn-delete:hover {
    background: #f1c5c8;
    color: #842029;
}

/* KOLOM AKSI */
.halaman-dokumen .action-buttons {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}

.halaman-dokumen .action-buttons form {
    margin: 0;
}

/* KONDISI KOSONG */
.halaman-dokumen .empty-state {
    padding: 35px 15px !important;
    color: #8a929a !important;
    font-size: 13px !important;
    text-align: center;
}

/* TABLET */
@media (max-width: 991.98px) {
    .halaman-dokumen .main-card {
        padding: 18px;
    }

    .halaman-dokumen .page-title {
        font-size: 20px;
    }

    .halaman-dokumen .table {
        min-width: 700px;
    }
}

/* HP */
@media (max-width: 767.98px) {
    .halaman-dokumen .main-card {
        padding: 14px;
        border-radius: 12px;
    }

    .halaman-dokumen .page-title {
        font-size: 18px;
    }

    .halaman-dokumen .page-description {
        font-size: 12px;
    }

    .halaman-dokumen .header-icon {
        width: 40px;
        height: 40px;
    }

    .halaman-dokumen .header-icon i {
        font-size: 25px !important;
    }

    /* Header */
    .halaman-dokumen .page-header {
        align-items: flex-start !important;
        gap: 10px;
        margin-bottom: 20px !important;
    }

    /* Form unggah */
    .halaman-dokumen .admin-setting-card {
        padding: 14px;
        margin-bottom: 22px;
    }

    .halaman-dokumen .form-title {
        font-size: 13px;
    }

    .halaman-dokumen .form-control {
        font-size: 12px;
    }

    .halaman-dokumen .btn-publikasikan {
        font-size: 12px;
    }

    /* Tabel */
    .halaman-dokumen .table {
        min-width: 700px;
    }

    .halaman-dokumen .table thead th {
        font-size: 11px;
        padding: 10px 8px;
    }

    .halaman-dokumen .table tbody td {
        font-size: 11px;
        padding: 9px 8px;
    }

    .halaman-dokumen .document-name {
        font-size: 12px;
    }

    .halaman-dokumen .btn-download-doc {
        min-height: 31px;
        font-size: 10px;
        padding: 6px 8px;
    }

    .halaman-dokumen .btn-visibility {
        width: 31px;
        height: 31px;
    }

    .halaman-dokumen .btn-delete {
        min-height: 31px;
        font-size: 10px;
        padding: 5px 8px;
    }

    .halaman-dokumen .status-badge {
        font-size: 10px;
        padding: 5px 8px;
    }

    .halaman-dokumen .section-title {
        font-size: 15px;
    }

    .halaman-dokumen .alert {
        font-size: 12px;
        padding: 10px 12px;
    }
}

/* HP KECIL */
@media (max-width: 400px) {
    .halaman-dokumen .main-card {
        padding: 11px;
    }

    .halaman-dokumen .page-title {
        font-size: 17px;
    }

    .halaman-dokumen .admin-setting-card {
        padding: 11px;
    }
}
.halaman-dokumen .btn-icon {
    width: 34px;
    height: 34px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    border: 1px solid transparent;
    font-size: 16px;
    transition: all .2s ease;
}

.halaman-dokumen .btn-preview {
    color: #198754;
    background: #e8f5ec;
}

.halaman-dokumen .btn-download {
    color: #2563eb;
    background: #eff6ff;
}

.halaman-dokumen .btn-toggle {
    color: #b7791f;
    background: #fff7df;
}

.halaman-dokumen .btn-delete {
    color: #dc3545;
    background: #fff0f0;
}

.halaman-dokumen .btn-icon:hover {
    transform: translateY(-2px);
    filter: brightness(.95);
}
.halaman-dokumen .action-buttons {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: nowrap;
    gap: 7px;
}

.halaman-dokumen .action-buttons form {
    margin: 0;
}

.halaman-dokumen .btn-icon {
    width: 34px;
    height: 34px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid transparent;
    border-radius: 8px;
    font-size: 15px;
    transition: all .2s ease;
}

.halaman-dokumen .btn-preview {
    background: #e8f5ec;
    color: #198754;
}

.halaman-dokumen .btn-download {
    background: #eff6ff;
    color: #2563eb;
}

.halaman-dokumen .btn-toggle {
    background: #fff7df;
    color: #b7791f;
}

.halaman-dokumen .btn-delete {
    background: #fff0f0;
    color: #dc3545;
    min-height: 34px;
    padding: 0;
}

.halaman-dokumen .btn-icon:hover {
    transform: translateY(-2px);
    filter: brightness(.95);
}
</style>

<div class="container-fluid px-0 py-3 halaman-dokumen">
    <div class="main-card">

        {{-- HEADER --}}
        <div class="page-header d-flex justify-content-between align-items-center mb-4">

            <div>
                <h4 class="page-title">Dokumen &amp; Pedoman</h4>

                <p class="page-description">
                    Unduh berkas penting, panduan, dan regulasi
                    penelitian/pengabdian.
                </p>
            </div>

            <div class="header-icon">
                <i class="bi bi-file-earmark-check-fill fs-2"></i>
            </div>

        </div>

        {{-- ALERT --}}
        @if(session('success'))
            <div class="alert alert-success mb-4">
                <i class="bi bi-check-circle-fill me-2"></i>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                {{ session('error') }}
            </div>
        @endif

        {{-- KHUSUS ADMIN: FORM UPLOAD --}}
        @if(Auth::user()->role === 'admin')

            <div class="admin-setting-card">

                <h6 class="form-title">
                    <i class="bi bi-cloud-arrow-up-fill me-2 text-success"></i>
                    Unggah Dokumen Baru
                </h6>

                <form action="{{ route('admin.dokumen.store') }}"
                      method="POST"
                      enctype="multipart/form-data">

                    @csrf

                    <div class="row align-items-end">

                        {{-- JUDUL --}}
                        <div class="col-md-4 mb-3 mb-md-2">
                            <label class="form-label">
                                Judul Dokumen
                            </label>

                            <input type="text"
                                   name="judul"
                                   class="form-control"
                                   placeholder="Contoh: Panduan Hibah 2024"
                                   required>
                        </div>

                        {{-- FILE --}}
                        <div class="col-md-4 mb-3 mb-md-2">
                            <label class="form-label">
                                Pilih File (PDF/DOCX)
                            </label>

                            <input type="file"
                                   name="file"
                                   class="form-control"
                                   accept=".pdf,.doc,.docx"
                                   required>
                        </div>

                        {{-- PUBLIKASIKAN --}}
                        <div class="col-md-4 mb-2">
                            <button type="submit" class="btn-publikasikan">
                                <i class="bi bi-upload"></i>
                                Publikasikan
                            </button>
                        </div>

                    </div>
                </form>
            </div>

        @endif

        {{-- DAFTAR DOKUMEN --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0">
                <i class="bi bi-folder2-open me-2 text-success"></i>
                Daftar Dokumen Tersedia
            </h5>
        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th style="width: 55px;">No</th>

                        <th class="text-start">
                            Nama Dokumen
                        </th>

                        <th style="width: 140px;">
                            Tanggal Unggah
                        </th>

                        @if(Auth::user()->role === 'admin')
                            <th style="width: 110px;">
                                Status
                            </th>
                        @endif

                        <th style="width: 230px;">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($docs as $index => $doc)

                        <tr class="{{ !$doc->is_visible ? 'row-hidden' : '' }}">

                            {{-- NOMOR --}}
                            <td class="text-center fw-bold text-muted">
                                {{ $index + 1 }}
                            </td>

                            {{-- NAMA DOKUMEN --}}
                            <td class="text-start">
                                <div class="document-name">
                                    <i class="bi bi-file-earmark-text me-1 text-success"></i>
                                    {{ $doc->judul }}
                                </div>

                                <small class="document-id">
                                    ID: #DOC-{{ $doc->id }}
                                </small>
                            </td>

                            {{-- TANGGAL --}}
                            <td class="text-center text-nowrap">
                                {{ $doc->created_at->translatedFormat('d M Y') }}
                            </td>

                            {{-- STATUS ADMIN --}}
                            @if(Auth::user()->role === 'admin')
                                <td class="text-center">

                                    @if($doc->is_visible)
                                        <span class="status-badge status-visible">
                                            <i class="bi bi-eye-fill me-1"></i>
                                            Tampil
                                        </span>
                                    @else
                                        <span class="status-badge status-hidden">
                                            <i class="bi bi-eye-slash-fill me-1"></i>
                                            Sembunyi
                                        </span>
                                    @endif

                                </td>
                            @endif

                            {{-- AKSI --}}

                    <td class="text-center">
                        <div class="action-buttons">

                            {{-- Preview --}}
                            <button type="button"
                                class="btn btn-icon btn-preview"
                                data-preview-url="{{ route('dokumen.preview', $doc->id) }}"
                                data-previewable="true"
                                data-preview-title="{{ $doc->judul }}"
                                data-download-url="{{ route('dokumen.download', $doc->id) }}"
                                title="Preview">
                                <i class="bi bi-eye"></i>
                            </button>

                            {{-- Unduh --}}
                            <a href="{{ route('dokumen.download', $doc->id) }}"
                                class="btn btn-icon btn-download"
                                title="Unduh">
                                <i class="bi bi-download"></i>
                            </a>

                            @if(Auth::user()->role === 'admin')

                                {{-- Tampilkan / Sembunyikan --}}
                                <form action="{{ route('admin.dokumen.toggle', $doc->id) }}"
                                    method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                        class="btn btn-icon btn-toggle"
                                        title="{{ $doc->is_visible ? 'Sembunyikan' : 'Tampilkan' }}">
                                        <i class="bi {{ $doc->is_visible ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                    </button>
                                </form>

                                {{-- Hapus --}}
                                <form action="{{ route('admin.dokumen.destroy', $doc->id) }}"
                                    method="POST"
                                    class="d-inline"
                                    data-ehibah-confirm="Hapus dokumen {{ $doc->judul }}?">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                        class="btn btn-icon btn-delete"
                                        title="Hapus">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>

                            @endif

                        </div>
                    </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="{{ Auth::user()->role === 'admin' ? '5' : '4' }}"
                                class="empty-state">

                                <i class="bi bi-folder2-open fs-2 d-block mb-2"></i>
                                Belum ada dokumen yang tersedia.

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

    </div>
</div>

@endsection
