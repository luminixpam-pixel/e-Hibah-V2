
{{-- resources/views/admin/daftar_review.blade.php --}}
@extends('layouts.app')

@section('title', 'Daftar Review')

@section('content')
<div class="container mt-4 mb-5 halaman-daftar-review">

    <h4 class="fw-bold mb-4">Daftar Proposal dalam Review</h4>

    <div class="card card-review">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th>Judul</th>
                            <th>Ketua</th>
                            <th>Status</th>
                            <th>Reviewer</th>
                            <th style="width: 12%;">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($proposals as $index => $p)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>

                                <td>
                                    <strong>{{ $p->judul }}</strong>
                                </td>

                                {{-- Anonimitas pengusul dari reviewer --}}
                                <td>
                                    {{ $p->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $p->nama_ketua }}
                                </td>

                                <td>
                                    <span class="badge badge-status" @if($p->status === 'Lolos Verifikasi Fakultas') style="background: #0f766e; color: #fff;" @endif>
                                        {{ $p->labelStatus() }}
                                    </span>
                                </td>

                                <td>
                                    @php
                                        $bolehLihatNamaReviewer = in_array(
                                            auth()->user()?->role,
                                            ['admin', 'lppm', 'kepala_lppm'],
                                            true
                                        );
                                    @endphp

                                    @forelse ($p->reviewers as $rv)
                                        <div class="nama-reviewer">
                                            {{ $bolehLihatNamaReviewer ? ($rv->name ?? '-') : 'Reviewer' }}
                                        </div>
                                    @empty
                                        <span class="text-muted">Belum ditugaskan</span>
                                    @endforelse
                                </td>

                                <td class="text-center">
                                    <a href="{{ route('proposal.tinjau', $p->id) }}"
                                       class="btn btn-sm btn-tinjau">
                                        <i class="bi bi-eye me-1"></i> Tinjau
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Tidak ada proposal dalam tahap review.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
/* =====================================
   HALAMAN DAFTAR REVIEW E-HIBAH
===================================== */

.halaman-daftar-review h4 {
    color: #216b45;
    font-size: 22px;
}

/* CARD */
.halaman-daftar-review .card-review {
    background: #fff;
    border: 1px solid #e5eee7;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
}

.halaman-daftar-review .card-body {
    padding: 20px;
}

/* STANDAR TABEL E-HIBAH */
.halaman-daftar-review .table-responsive {
    width: 100%;
    overflow-x: auto;
    border-radius: 14px;
    border: 1px solid #dcebe1;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
}

.halaman-daftar-review .table-responsive .table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
    table-layout: auto;
}

/* HEADER */
.halaman-daftar-review .table-responsive .table thead th {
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

.halaman-daftar-review .table-responsive .table thead th:last-child {
    border-right: none;
}

/* ISI TABEL */
.halaman-daftar-review .table-responsive .table tbody td {
    background-color: #fff !important;
    color: #495057;
    font-size: 13px;
    padding: 13px 12px;
    vertical-align: middle;
    border: none;
    border-right: 1px solid #edf1ee;
    border-bottom: 1px solid #edf1ee;
}

.halaman-daftar-review .table-responsive .table tbody td:last-child {
    border-right: none;
}

.halaman-daftar-review .table-responsive .table tbody tr:last-child td {
    border-bottom: none;
}

/* HOVER */
.halaman-daftar-review .table-responsive .table.table-hover tbody tr:hover td {
    background-color: #f5fbf7 !important;
}

/* BADGE STATUS */
.halaman-daftar-review .badge-status {
    display: inline-block;
    background: #d9f2e2;
    color: #198754;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

/* NAMA REVIEWER */
.halaman-daftar-review .nama-reviewer {
    margin-bottom: 4px;
}

.halaman-daftar-review .nama-reviewer:last-child {
    margin-bottom: 0;
}

/* TOMBOL TINJAU */
.halaman-daftar-review .btn-tinjau {
    background: #198754;
    border: 1px solid #198754;
    color: #fff;
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.halaman-daftar-review .btn-tinjau:hover {
    background: #146c43;
    border-color: #146c43;
    color: #fff;
}

/* TOMBOL KEMBALI */
.halaman-daftar-review .btn-kembali {
    background: #fff;
    color: #198754;
    border: 1px solid #198754;
    border-radius: 9px;
    padding: 9px 15px;
    font-size: 13px;
    font-weight: 600;
}

.halaman-daftar-review .btn-kembali:hover {
    background: #198754;
    color: #fff;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .halaman-daftar-review h4 {
        font-size: 19px;
    }

    .halaman-daftar-review .card-body {
        padding: 12px;
    }

    .halaman-daftar-review .table-responsive .table thead th {
        font-size: 12px;
        padding: 11px 9px;
    }

    .halaman-daftar-review .table-responsive .table tbody td {
        font-size: 12px;
        padding: 11px 9px;
    }
}
</style>
@endpush
