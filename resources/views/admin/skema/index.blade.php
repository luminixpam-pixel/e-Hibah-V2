@extends('layouts.app')

@section('title','Master Skema')

@section('content')
{{-- L3 (uji manual #21): tabel memakai table-layout: fixed + colgroup
     (Deskripsi mengambil sisa lebar dan melipat) supaya total lebar
     TERKUNCI 100% wadah — layout otomatis sebelumnya memberi
     Deskripsi lebar sebesar kontennya sehingga Aksi terdorong keluar
     kartu. Deskripsi dipangkas 2 baris + ellipsis (teks utuh di
     title); tombol Aksi ditumpuk vertikal supaya kolomnya ramping. --}}
<style>

/* =====================================
   MASTER SKEMA - E-HIBAH DESIGN
===================================== */

body {
    background-color: #f0fdf4;
}

/* Area halaman */
.container-fluid {
    min-width: 0;
}

/* Judul */
h4 {
    color: #1f2937;
    font-size: 22px;
    font-weight: 750;
    letter-spacing: -0.3px;
}

/* Deskripsi halaman */
.text-muted {
    color: #6b7280 !important;
    line-height: 1.6;
}

/* Kartu tabel */
.table-responsive {
    background: #ffffff;
    border-radius: 14px;
    padding: 4px;
    box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
    border: 1px solid #e5eee7;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

/* Tabel */
.table-skema {
    width: 100%;
    min-width: 700px;
    table-layout: fixed;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
}

/* Header tabel */
.table-skema thead th {
    background: #f8f9fa !important;
    color: #343a40 !important;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
    padding: 13px 8px;
    border: none;
    border-bottom: 1px solid #e5e7eb;
    vertical-align: middle;
}

/* Isi tabel */
.table-skema tbody td {
    background: #ffffff;
    color: #374151;
    font-size: 13px;
    padding: 12px 8px;
    border: none;
    border-bottom: 1px solid #edf2ee;
    vertical-align: middle;
    overflow-wrap: break-word;
}

/* Hover baris */
.table-skema tbody tr:hover td {
    background-color: #f0fdf4;
}

/* Baris terakhir */
.table-skema tbody tr:last-child td {
    border-bottom: none;
}

/* Deskripsi */
.skema-deskripsi {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    overflow-wrap: anywhere;
    line-height: 1.5;
    color: #6b7280;
}

/* Tombol Tambah */
a.btn.btn-success {
    background: #198754;
    border-color: #198754;
    color: #ffffff;
    border-radius: 8px;
    padding: 9px 16px;
    font-size: 13px;
    font-weight: 600;
    box-shadow: 0 3px 8px rgba(25, 135, 84, 0.15);
    transition: all 0.2s ease;
}

a.btn.btn-success:hover {
    background: #157347;
    border-color: #157347;
    transform: translateY(-1px);
}

/* Tombol Ubah dan Hapus */
.table-skema .btn {
    width: 32px !important;
    height: 32px;
    padding: 0;
    border-radius: 7px;
    flex-shrink: 0;
    transition: all 0.2s ease;
}

.table-skema .btn-warning {
    background: #fff3cd;
    border-color: #ffe69c;
    color: #856404;
}

.table-skema .btn-warning:hover {
    background: #ffdf80;
    color: #664d03;
}

.table-skema .btn-danger {
    background: #fce8e8;
    border-color: #f5c2c7;
    color: #b02a37;
}

.table-skema .btn-danger:hover {
    background: #f1c5c8;
    color: #842029;
}

/* Alert */
.alert {
    border-radius: 10px;
    border: none;
    font-size: 13px;
}

/* TABLET */
@media (max-width: 991.98px) {
    .table-skema {
        min-width: 760px;
    }

    h4 {
        font-size: 20px;
    }
}

/* HP */
@media (max-width: 767.98px) {
    .container-fluid.px-0.mt-4 {
        margin-top: 12px !important;
        padding-left: 8px !important;
        padding-right: 8px !important;
    }

    h4 {
        font-size: 18px;
    }

    .table-responsive {
        border-radius: 10px;
        padding: 2px;
    }

    .table-skema {
        min-width: 700px;
    }

    .table-skema thead th {
        font-size: 11px;
        padding: 10px 6px;
    }

    .table-skema tbody td {
        font-size: 11px;
        padding: 9px 6px;
    }

    .table-skema .btn {
        width: 30px !important;
        height: 30px;
        font-size: 11px;
    }

    a.btn.btn-success {
        font-size: 12px;
        padding: 8px 13px;
    }
}

</style>
<h4>Master Skema</h4>
<p class="text-muted small">Plafon dan kuota per skema dipakai validasi pengajuan proposal (Fase 2). Plafon mengikuti angka resmi LPPM; kuota 0 berarti belum ditetapkan LPPM.</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<a href="{{ route('admin.skema.create') }}" class="btn btn-success mb-3">Tambah Skema</a>

{{-- L3 (uji manual #20): tabel dibungkus .table-responsive supaya
     kolom Aksi tidak terpotong / kolom "Skema" tidak terjepit
     ("an/n") di lebar normal; sebelumnya tabel tanpa pembungkus dan
     hanya mengandalkan aturan global display:block di layout. --}}
<div class="table-responsive">
<table class="table table-bordered table-compact table-skema">
<colgroup>
    <col style="width: 135px;">
    <col style="width: 85px;">
    <col style="width: 75px;">
    <col style="width: 100px;">
    <col style="width: 55px;">
    <col>
    <col style="width: 70px;">
</colgroup>
<thead>
<tr>
    <th>Skema</th>
    <th>Bidang</th>
    <th>Jalur</th>
    <th>Plafon (Rp)</th>
    <th>Kuota</th>
    <th>Deskripsi</th>
    <th>Aksi</th>
</tr>
</thead>
<tbody>
@forelse($skemas as $skema)
<tr>
    <td>{{ $skema->label() }}</td>
    <td>{{ $skema->bidang ?? '—' }}</td>
    <td>{{ $skema->jalur ?? '—' }}</td>
    <td>{{ number_format($skema->plafon, 0, ',', '.') }}</td>
    <td>{{ $skema->kuota }}</td>
    <td><div class="skema-deskripsi" title="{{ $skema->deskripsi }}">{{ $skema->deskripsi }}</div></td>
   <td>
    <div class="d-flex flex-column gap-1">

        {{-- TOMBOL UBAH --}}
        <a href="{{ route('admin.skema.edit', $skema) }}"
           class="btn btn-sm btn-warning d-flex align-items-center justify-content-center"
           style="width: 32px; height: 32px;"
           title="Ubah Skema">
            <i class="bi bi-pencil-square"></i>
        </a>

        {{-- TOMBOL HAPUS --}}
        <form action="{{ route('admin.skema.destroy', $skema) }}"
              method="POST"
              data-ehibah-confirm="Hapus skema {{ $skema->kategori }}? Proposal yang memakai skema ini akan kehilangan skemanya."
              data-ehibah-confirm-title="Hapus Skema"
              data-ehibah-confirm-label="Hapus"
              data-ehibah-confirm-btn="btn-danger">
            @csrf
            @method('DELETE')

            <button type="submit"
                    class="btn btn-sm btn-danger d-flex align-items-center justify-content-center"
                    style="width: 32px; height: 32px;"
                    title="Hapus Skema">
                <i class="bi bi-trash3-fill"></i>
            </button>
        </form>

    </div>
</td>
</tr>
@empty
<tr>
    <td colspan="7" class="text-center text-muted">Belum ada skema. Tambahkan lima skema: Pembinaan Kesehatan, Pembinaan Humaniora, Kompetisi Kesehatan, Kompetisi Humaniora, Khusus.</td>
</tr>
@endforelse
</tbody>
</table>
</div>
@endsection
