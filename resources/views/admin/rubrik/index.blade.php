
@extends('layouts.app')

@section('title', 'Rubrik Penilaian')

@section('content')

<style>
/* =====================================
   RUBRIK PENILAIAN - E-HIBAH STYLE
===================================== */

body {
    background-color: #f0fdf4;
}

.master-rubrik {
    width: 100%;
    min-width: 0;
    color: #374151;
}

/* Kartu utama halaman */
.master-rubrik .main-card {
    background: #ffffff;
    border: 1px solid #e5eee7;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
}

/* Judul halaman */
.master-rubrik .page-title {
    color: #1f2937;
    font-size: 22px;
    font-weight: 750;
    letter-spacing: -0.3px;
    margin-bottom: 7px;
}

/* Deskripsi */
.master-rubrik .page-description {
    color: #6b7280;
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 20px;
}

/* Tombol tambah */
.master-rubrik .btn-tambah {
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

.master-rubrik .btn-tambah:hover {
    background: #157347;
    border-color: #157347;
    color: #ffffff;
    transform: translateY(-1px);
}

/* Alert */
.master-rubrik .alert {
    border: none;
    border-radius: 10px;
    padding: 12px 15px;
    font-size: 13px;
}

/* Kartu setiap rubrik */
.master-rubrik .rubrik-card {
    background: #ffffff;
    border: 1px solid #e5eee7;
    border-radius: 13px;
    overflow: hidden;
    margin-bottom: 20px;
    box-shadow: 0 3px 12px rgba(22, 101, 52, 0.045);
}

/* Header kartu rubrik */
.master-rubrik .rubrik-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding: 17px 18px;
    background: #ffffff;
    border-bottom: 1px solid #edf0f2;
}

/* Nama rubrik */
.master-rubrik .rubrik-name {
    color: #1f2937;
    font-size: 16px;
    font-weight: 700;
    margin: 0;
    line-height: 1.5;
}

/* Informasi rubrik */
.master-rubrik .rubrik-info {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px;
    margin-top: 10px;
}

/* Badge informasi */
.master-rubrik .info-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 9px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    white-space: normal;
    line-height: 1.4;
}

/* Warna badge */
.master-rubrik .badge-track {
    background: #e8f5e9;
    color: #198754;
}

.master-rubrik .badge-active {
    background: #d1e7dd;
    color: #146c43;
}

.master-rubrik .badge-inactive {
    background: #f8d7da;
    color: #b02a37;
}

.master-rubrik .badge-scale {
    background: #f1f3f5;
    color: #495057;
}

/* Aksi rubrik */
.master-rubrik .rubrik-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 6px;
    flex-shrink: 0;
}

.master-rubrik .rubrik-actions form {
    margin: 0;
}

/* Tombol umum */
.master-rubrik .btn {
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
    padding: 7px 10px;
    transition: all 0.2s ease;
    white-space: nowrap;
}

/* Tombol Ubah */
.master-rubrik .btn-warning {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffe69c;
}

.master-rubrik .btn-warning:hover {
    background: #ffdf80;
    color: #664d03;
}

/* Tombol Nonaktifkan */
.master-rubrik .btn-outline-warning {
    background: #ffffff;
    color: #a66b00;
    border: 1px solid #e7bd62;
}

.master-rubrik .btn-outline-warning:hover {
    background: #fff3cd;
    color: #856404;
}

/* Tombol Aktifkan */
.master-rubrik .btn-outline-success {
    background: #ffffff;
    color: #198754;
    border: 1px solid #198754;
}

.master-rubrik .btn-outline-success:hover {
    background: #198754;
    color: #ffffff;
}

/* Tombol Hapus */
.master-rubrik .btn-danger,
.master-rubrik .btn-outline-danger {
    background: #fce8e8;
    color: #b02a37;
    border: 1px solid #f5c2c7;
}

.master-rubrik .btn-danger:hover,
.master-rubrik .btn-outline-danger:hover {
    background: #f1c5c8;
    color: #842029;
    border-color: #f1c5c8;
}

/* Pembungkus tabel */
.master-rubrik .table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

/* Tabel kriteria */
.master-rubrik .table {
    width: 100%;
    min-width: 580px;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
}

/* Header tabel */
.master-rubrik .table thead th {
    background: #f8f9fa !important;
    color: #343a40 !important;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
    padding: 12px 10px;
    border: none;
    border-bottom: 1px solid #dee2e6;
    vertical-align: middle;
    white-space: nowrap;
}

/* Isi tabel */
.master-rubrik .table tbody td {
    background: #ffffff;
    color: #495057;
    font-size: 12px;
    padding: 11px 10px;
    border: none;
    border-bottom: 1px solid #edf0f2;
    vertical-align: middle;
}

/* Hover tabel */
.master-rubrik .table tbody tr:hover td {
    background: #f0fdf4;
}

/* Baris terakhir */
.master-rubrik .table tbody tr:last-child td {
    border-bottom: none;
}

/* Alert kosong */
.master-rubrik .empty-alert {
    background: #fff8e5;
    color: #856404;
    border: 1px solid #ffe69c;
    border-radius: 10px;
    padding: 15px;
    font-size: 13px;
}

/* TABLET */
@media (max-width: 991.98px) {
    .master-rubrik .main-card {
        padding: 18px;
    }

    .master-rubrik .page-title {
        font-size: 20px;
    }

    .master-rubrik .rubrik-header {
        flex-wrap: wrap;
    }

    .master-rubrik .rubrik-actions {
        justify-content: flex-start;
    }
}

/* HP */
@media (max-width: 767.98px) {
    .master-rubrik .main-card {
        padding: 14px;
        border-radius: 12px;
    }

    .master-rubrik .page-title {
        font-size: 18px;
    }

    .master-rubrik .page-description {
        font-size: 12px;
        margin-bottom: 16px;
    }

    .master-rubrik .btn-tambah {
        font-size: 12px;
        padding: 8px 13px;
    }

    .master-rubrik .rubrik-card {
        border-radius: 10px;
        margin-bottom: 15px;
    }

    .master-rubrik .rubrik-header {
        flex-direction: column;
        align-items: stretch;
        gap: 13px;
        padding: 14px;
    }

    .master-rubrik .rubrik-name {
        font-size: 15px;
    }

    .master-rubrik .rubrik-info {
        gap: 6px;
    }

    .master-rubrik .info-badge {
        font-size: 10px;
        padding: 5px 8px;
    }

    .master-rubrik .rubrik-actions {
        justify-content: flex-start;
        gap: 6px;
    }

    .master-rubrik .btn {
        font-size: 10px;
        padding: 6px 8px;
    }

    .master-rubrik .table {
        min-width: 550px;
    }

    .master-rubrik .table thead th {
        font-size: 11px;
        padding: 10px 8px;
    }

    .master-rubrik .table tbody td {
        font-size: 11px;
        padding: 9px 8px;
    }

    .master-rubrik .alert {
        font-size: 12px;
        padding: 10px 12px;
    }
}

/* HP KECIL */
@media (max-width: 400px) {
    .master-rubrik .main-card {
        padding: 11px;
    }

    .master-rubrik .page-title {
        font-size: 17px;
    }

    .master-rubrik .rubrik-header {
        padding: 11px;
    }
}
</style>

<div class="container-fluid px-0 py-3 master-rubrik">
    <div class="main-card">

        {{-- HEADER HALAMAN --}}
        <div class="mb-3">
            <h4 class="page-title">Rubrik Penilaian</h4>

            <p class="page-description">
                Rubrik penilaian reviewer per track, dikelola dari database
                (Tier 2, 30 Nov 2026). Total nilai dihitung dari rubrik ini —
                bukan dari konstanta di kode. Review yang sudah tersimpan
                memakai snapshot rubrik saat submit, jadi perubahan di sini
                tidak mengubah rincian review lama. Rubrik baru memakai track =
                nama kategori skema huruf kecil (mis. kompetisi, pembinaan)
                dan langsung dipakai proposal berkategori itu; bila suatu
                kategori belum punya rubrik sendiri, dipakai rubrik penelitian.
            </p>
        </div>

        {{-- TOMBOL TAMBAH --}}
        <div class="mb-3">
            <a href="{{ route('admin.rubrik.create') }}" class="btn-tambah">
                <i class="bi bi-plus-circle-fill"></i>
                Tambah Rubrik
            </a>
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

        {{-- DAFTAR RUBRIK --}}
        @forelse($rubriks as $rubrik)

            <div class="rubrik-card">

                {{-- HEADER RUBRIK --}}
                <div class="rubrik-header">

                    <div class="flex-grow-1">
                        <h5 class="rubrik-name">
                            {{ $rubrik->nama }}
                        </h5>

                        <div class="rubrik-info">

                            <span class="info-badge badge-track">
                                <i class="bi bi-diagram-3"></i>
                                Track: {{ $rubrik->track }}
                            </span>

                            <span class="info-badge {{ $rubrik->aktif ? 'badge-active' : 'badge-inactive' }}">
                                <i class="bi {{ $rubrik->aktif ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}"></i>
                                {{ $rubrik->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>

                            <span class="info-badge badge-scale">
                                Skala 0–{{ $rubrik->skala }}
                            </span>

                            <span class="info-badge badge-scale">
                                Skor maks {{ $rubrik->skor_maks }}
                            </span>

                            <span class="info-badge badge-scale">
                                Skor diizinkan:
                                {{ implode(', ', $rubrik->skor_diizinkan ?? []) }}
                            </span>

                        </div>
                    </div>

                    {{-- TOMBOL AKSI RUBRIK --}}
                    <div class="rubrik-actions">

                        {{-- UBAH --}}
                        <a href="{{ route('admin.rubrik.edit', $rubrik) }}"
                           class="btn btn-sm btn-warning">
                            <i class="bi bi-pencil-square me-1"></i>
                            Ubah
                        </a>

                        {{-- AKTIF / NONAKTIF --}}
                        <form action="{{ route('admin.rubrik.toggle', $rubrik) }}"
                              method="POST"
                              data-ehibah-confirm="{{ $rubrik->aktif ? ($rubrik->track === 'penelitian' ? 'Nonaktifkan rubrik Penelitian (Umum)? Rubrik ini adalah fallback untuk semua proposal yang tidak punya rubrik track sendiri — form review proposal penelitian akan menolak penilaian sampai rubrik diaktifkan lagi.' : 'Nonaktifkan rubrik '.$rubrik->nama.'? Form review untuk track '.$rubrik->track.' akan menolak penilaian sampai rubrik diaktifkan lagi.') : 'Aktifkan rubrik '.$rubrik->nama.'? Penilaian track '.$rubrik->track.' bisa dipakai lagi.' }}"
                              data-ehibah-confirm-title="{{ $rubrik->aktif ? 'Nonaktifkan Rubrik' : 'Aktifkan Rubrik' }}"
                              data-ehibah-confirm-label="{{ $rubrik->aktif ? 'Nonaktifkan' : 'Aktifkan' }}"
                              data-ehibah-confirm-btn="btn-warning">

                            @csrf
                            @method('PATCH')

                            <button type="submit"
                                    class="btn btn-sm {{ $rubrik->aktif ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                <i class="bi {{ $rubrik->aktif ? 'bi-toggle-on' : 'bi-toggle-off' }} me-1"></i>
                                {{ $rubrik->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>

                        {{-- HAPUS RUBRIK --}}
                        @if ($rubrik->track !== 'penelitian')
                            <form action="{{ route('admin.rubrik.destroy', $rubrik) }}"
                                  method="POST"
                                  data-ehibah-confirm="Hapus rubrik {{ $rubrik->nama }} beserta seluruh kriterianya? Tindakan ini tidak bisa dibatalkan. Rubrik yang masih dirujuk review tidak bisa dihapus."
                                  data-ehibah-confirm-title="Hapus Rubrik"
                                  data-ehibah-confirm-label="Hapus"
                                  data-ehibah-confirm-btn="btn-danger">

                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="bi bi-trash3-fill me-1"></i>
                                    Hapus
                                </button>
                            </form>
                        @endif

                    </div>
                </div>

                {{-- TABEL KRITERIA --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle">

                        <thead>
                            <tr>
                                <th style="width: 65px;">No</th>
                                <th class="text-start">Kriteria</th>
                                <th style="width: 120px;">Bobot (%)</th>
                                <th style="width: 100px;">Aktif</th>
                                <th style="width: 90px;">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($rubrik->kriterias as $kriteria)

                                <tr>
                                    <td class="text-center fw-semibold">
                                        {{ $kriteria->urutan }}
                                    </td>

                                    <td>
                                        {{ $kriteria->nama }}
                                    </td>

                                    <td class="text-center text-nowrap">
                                        {{ number_format($kriteria->bobot, 2, ',', '.') }}
                                    </td>

                                    <td class="text-center">
                                        @if($kriteria->aktif)
                                            <span class="info-badge badge-active">Ya</span>
                                        @else
                                            <span class="info-badge badge-inactive">Tidak</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        @if (! $kriteria->aktif)

                                            <form action="{{ route('admin.rubrik.kriteria.destroy', $kriteria) }}"
                                                  method="POST"
                                                  class="d-inline"
                                                  data-ehibah-confirm="Hapus kriteria {{ $kriteria->nama }} dari rubrik {{ $rubrik->nama }}? Tindakan ini tidak bisa dibatalkan."
                                                  data-ehibah-confirm-title="Hapus Kriteria"
                                                  data-ehibah-confirm-label="Hapus"
                                                  data-ehibah-confirm-btn="btn-danger">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash3-fill me-1"></i>
                                                    Hapus
                                                </button>
                                            </form>

                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>

                            @empty

                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="bi bi-list-ul fs-4 d-block mb-2"></i>
                                        Belum ada kriteria.
                                    </td>
                                </tr>

                            @endforelse
                        </tbody>

                    </table>
                </div>

            </div>

        @empty

            <div class="empty-alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i>
                Belum ada rubrik. Jalankan
                <code>php artisan db:seed --class=RubrikSeeder</code>.
            </div>

        @endforelse

    </div>
</div>

@endsection
