@extends('layouts.app')

@php
    $role = Auth::user()->role ?? null;
@endphp

@section('content')

<style>
    .page-title {
        font-weight: 700;
        font-size: 22px;
        color: #2d2d2d;
    }
    .page-subtitle {
        font-size: 15px;
        color: #6c757d;
    }
    .table thead th {
        background: #f8f9fa !important;
        font-weight: 600;
    }
    .btn-action {
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 13px;
    }
    /* TABEL (revisi uji ke-3): TANPA table-layout: fixed — kolom
       menyesuaikan isi (lebar minimum di <th>). Lebar konten
       efektif ~990px (viewport 1341 - sidebar 220 - padding). */
    .col-aksi {
        min-width: 150px;
    }
    .table-responsive .table {
        width: 100%;
    }
    /* Sel email (uji regresi 29 Nov 2026): JANGAN pakai .text-break —
       `word-break: break-word !important` berperilaku seperti
       `overflow-wrap: anywhere` sehingga kolom Email memampat lalu
       memecah alamat di tengah kata ("reviewer@yarsi.ac.i d").
       `overflow-wrap: break-word` + `word-break: normal` hanya
       memecah bila kata utuh tidak muat, tanpa break-all. */
    .email-wrap {
        overflow-wrap: break-word;
        word-break: normal;
    }

/* =====================================
   TEMA E-HIBAH - MANAJEMEN REVIEWER
   ===================================== */

/* Judul halaman */
.page-title {
    color: #176b3a;
    font-weight: 800;
    font-size: 23px;
}

.page-subtitle {
    color: #6b7280;
    font-size: 14px;
    line-height: 1.6;
}

/* Area utama */
.container.mt-4 {
    padding-bottom: 30px;
}

/* Form pencarian */
form[action*="reviewer"] .input-group {
    border-radius: 10px;
}

form[action*="reviewer"] .input-group-text {
    background: #e8f5ec;
    color: #176b3a;
    border: 1px solid #d5e9da;
    border-radius: 10px 0 0 10px;
}

form[action*="reviewer"] input[type="search"] {
    border: 1px solid #d5e9da;
    font-size: 13px;
    min-width: 0;
}

form[action*="reviewer"] input[type="search"]:focus {
    border-color: #26834b;
    box-shadow: 0 0 0 3px rgba(38, 131, 75, 0.12);
}

form[action*="reviewer"] .btn-primary {
    background: #176b3a;
    border-color: #176b3a;
    font-size: 13px;
    font-weight: 600;
}

form[action*="reviewer"] .btn-primary:hover {
    background: #10552d;
    border-color: #10552d;
}

form[action*="reviewer"] .btn-outline-secondary {
    border-color: #cbd5ce;
    color: #526158;
    font-size: 13px;
}

/* Pembungkus tabel */
.table-responsive {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e2eee5;
    border-radius: 12px;
    box-shadow: 0 5px 16px rgba(23, 107, 58, 0.06);
    background: white;
    -webkit-overflow-scrolling: touch;
}

/* Tabel */
.table-responsive .table {
    margin-bottom: 0;
    min-width: 900px;
    background: white;
}

.table thead th {
    background: #e8f5ec !important;
    color: #176b3a;
    font-size: 12px;
    font-weight: 700;
    border-bottom: 1px solid #d5e9da;
    padding: 14px 12px;
    vertical-align: middle;
    white-space: nowrap;
}

.table tbody td {
    padding: 13px 12px;
    font-size: 13px;
    color: #374151;
    border-bottom: 1px solid #edf3ee;
    vertical-align: middle;
}

.table tbody tr {
    transition: background 0.2s ease;
}

.table tbody tr:hover {
    background: #f2faf4;
}

/* Email */
.email-wrap {
    overflow-wrap: break-word;
    word-break: normal;
    color: #526158;
}

/* Badge role */
.table .badge {
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.table .badge.bg-success {
    background: #e5f5e9 !important;
    color: #176b3a;
    border: 1px solid #c8e8d0;
}

.table .badge.bg-primary {
    background: #e8f1ff !important;
    color: #245a9b;
}

.table .badge.bg-secondary {
    background: #edf0ee !important;
    color: #59645d;
}

/* Tombol aksi */
.btn-action {
    padding: 7px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s ease;
    white-space: nowrap;
}

.btn-action.btn-success {
    background: #198754;
    border-color: #198754;
}

.btn-action.btn-success:hover {
    background: #146c43;
    transform: translateY(-1px);
}

.btn-action.btn-danger {
    background: #dc3545;
    border-color: #dc3545;
}

.btn-action.btn-danger:hover {
    background: #bb2d3b;
    transform: translateY(-1px);
}

/* Pagination */
.pagination {
    gap: 4px;
}

.pagination .page-link {
    color: #176b3a;
    border-color: #dcebe0;
    border-radius: 7px;
    font-size: 13px;
}

.pagination .page-item.active .page-link {
    background: #176b3a;
    border-color: #176b3a;
    color: white;
}

.pagination .page-link:hover {
    background: #e8f5ec;
    color: #176b3a;
}

/* Scrollbar */
.table-responsive::-webkit-scrollbar {
    height: 7px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #b8d9c1;
    border-radius: 10px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f7f2;
}

/* Tampilan tablet dan HP */
@media (max-width: 767.98px) {
    .page-title {
        font-size: 19px;
    }

    .page-subtitle {
        font-size: 13px;
    }

    form[action*="reviewer"] {
        justify-content: flex-start !important;
    }

    form[action*="reviewer"] .input-group {
        max-width: 100% !important;
        width: 100%;
    }

    .table-responsive .table {
        min-width: 900px;
    }
}

/* =====================================
   RESPONSIVE MANajemen REVIEWER
   ===================================== */

/* Mencegah halaman melebar */
.container.mt-4 {
    width: 100%;
    max-width: 100%;
    min-width: 0;
}

/* Area tabel dapat digeser pada layar kecil */
.table-responsive {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
}

/* Laptop dan desktop */
@media (min-width: 992px) {
    .table-responsive .table {
        min-width: 900px;
    }

    .page-title {
        font-size: 23px;
    }
}

/* Tablet */
@media (max-width: 991.98px) {
    .container.mt-4 {
        padding-left: 16px;
        padding-right: 16px;
    }

    .page-title {
        font-size: 21px;
    }

    .page-subtitle {
        font-size: 13px;
        line-height: 1.5;
    }

    .table-responsive .table {
        min-width: 900px;
    }

    .col-aksi {
        min-width: 150px;
    }
}

/* HP */
@media (max-width: 767.98px) {
    .container.mt-4 {
        margin-top: 15px !important;
        padding-left: 10px;
        padding-right: 10px;
    }

    .page-title {
        font-size: 18px;
        line-height: 1.4;
    }

    .page-subtitle {
        font-size: 12px;
        margin-bottom: 15px !important;
    }

    /* Form pencarian memenuhi lebar layar */
    form[action*="reviewer"] {
        width: 100%;
        margin-bottom: 15px !important;
    }

    form[action*="reviewer"] .input-group {
        width: 100%;
        max-width: 100% !important;
        display: flex;
        flex-wrap: nowrap;
    }

    form[action*="reviewer"] .input-group-text {
        padding: 8px 10px;
    }

    form[action*="reviewer"] input[type="search"] {
        width: 100%;
        min-width: 0;
        font-size: 12px;
    }

    form[action*="reviewer"] .input-group .btn {
        padding: 7px 10px;
        font-size: 12px;
        white-space: nowrap;
    }

    /* Tabel tetap terbaca, geser ke samping */
    .table-responsive {
        border-radius: 10px;
    }

    .table-responsive .table {
        min-width: 900px;
    }

    .table thead th {
        padding: 11px 10px;
        font-size: 11px;
    }

    .table tbody td {
        padding: 10px;
        font-size: 12px;
    }

    .btn-action {
        padding: 6px 9px;
        font-size: 11px;
    }

    /* Pagination */
    .pagination {
        flex-wrap: wrap;
        justify-content: center;
        gap: 3px;
    }

    .pagination .page-link {
        padding: 6px 10px;
        font-size: 11px;
    }
}

/* HP kecil */
@media (max-width: 380px) {
    .page-title {
        font-size: 16px;
    }

    .page-subtitle {
        font-size: 11px;
    }

    form[action*="reviewer"] .input-group .btn {
        padding: 6px 8px;
        font-size: 11px;
    }

    .container.mt-4 {
        padding-left: 8px;
        padding-right: 8px;
    }
}

</style>

<div class="container mt-4">

    <h4 class="page-title mb-1">Manajemen Reviewer — Universitas YARSI</h4>
    <p class="page-subtitle mb-4">
        Admin dapat menentukan user menjadi reviewer. Gunakan kolom pencarian untuk mempermudah.
    </p>

    {{-- 🔍 SEARCH (server-side, defect D6): form GET ke route yang sama;
         nilai pencarian dipertahankan di input dan di tautan pagination
         (withQueryString di controller). Filter klien (JS keyup) yang
         dulu ada di sini dihapus — filter itu hanya menyembunyikan
         baris halaman aktif dan membuat ?search= diabaikan. --}}
    <form method="GET" action="{{ route('admin.reviewer.index') }}" class="d-flex justify-content-end mb-3">
        <div class="input-group" style="max-width: 360px;">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="search" value="{{ $search ?? '' }}" class="form-control" placeholder="Cari nama / email / NIDN / NIP">
            <button type="submit" class="btn btn-primary">Cari</button>
            @if (! empty($search ?? null))
                <a href="{{ route('admin.reviewer.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle shadow-sm">
            <thead>
                <tr>
                    <th style="width: 36px;">No</th>
                    <th style="min-width: 130px;">Nama</th>
                    <th style="min-width: 160px;">Email</th>
                    <th style="min-width: 100px;">NIDN / NIP</th>
                    <th style="min-width: 110px;">Fakultas</th>
                    <th style="min-width: 120px;">Program Studi</th>
                    <th style="min-width: 80px;">Role</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>

            <tbody>
            @forelse($users as $index => $u)
                @php
                    $roleUser = $u->role ?? '-';
                    $roleLabel = $roleUser === 'reviewer' ? 'Reviewer' : ($roleUser === 'pengaju' ? 'Pengaju' : ucfirst($roleUser));
                @endphp

                <tr>
                    <td>{{ ($users->firstItem() ?? 0) + $index }}</td>
                    <td>{{ $u->name ?? '-' }}</td>
                    <td class="email-wrap">{{ $u->email ?? '-' }}</td>
                    <td>{{ $u->nidn ?? '-' }}</td>
                    {{-- F12 (uji manual 29 Nov 2026): JANGAN pakai
                         $u->fakultas / $u->program_studi langsung.
                         Kolom string `fakultas` berisi penempatan
                         ('S1 - Kedokteran') dan kolom `program_studi`
                         berisi konstanta seeder 'Teknik Informatika'
                         untuk semua dosen. Nilai tampil yang benar
                         dihitung controller (ReviewerController@index):
                         fakultas_tampil = nama fakultas dari relasi
                         fakultas_id, program_studi_tampil = penempatan
                         prodi pengguna. Fallback ke kolom mentah bila
                         atribut tampil tidak ada. --}}
                    <td>{{ $u->fakultas_tampil ?? $u->fakultas ?? '-' }}</td>
                    <td>{{ $u->program_studi_tampil ?? $u->program_studi ?? '-' }}</td>
                    <td>
                        @if($roleUser === 'reviewer')
                            <span class="badge bg-success">{{ $roleLabel }}</span>
                        @elseif($roleUser === 'pengaju')
                            <span class="badge bg-primary">{{ $roleLabel }}</span>
                        @else
                            <span class="badge bg-secondary">{{ $roleLabel }}</span>
                        @endif
                    </td>

                    <td class="col-aksi">
                        @if($roleUser === 'reviewer')
                            {{-- ✅ reviewer -> pengaju --}}
                            <form action="{{ route('admin.reviewer.remove', $u->id) }}"
                                  method="POST"
                                  data-ehibah-confirm="Yakin hentikan {{ $u->name }} sebagai reviewer? Role akan dikembalikan jadi Pengaju."
                                  data-ehibah-confirm-title="Hentikan Reviewer"
                                  data-ehibah-confirm-label="Hentikan"
                                  data-ehibah-confirm-btn="btn-danger"
                                  class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm btn-action">
                                    Hapus Reviewer
                                </button>
                            </form>
                        @else
                            {{-- ✅ pengaju -> reviewer --}}
                            <form action="{{ route('admin.reviewer.set', $u->id) }}"
                                  method="POST"
                                  data-ehibah-confirm="Yakin jadikan {{ $u->name }} sebagai reviewer?"
                                  data-ehibah-confirm-title="Jadikan Reviewer"
                                  data-ehibah-confirm-label="Jadikan Reviewer"
                                  data-ehibah-confirm-btn="btn-success"
                                  class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm btn-action">
                                    Jadikan Reviewer
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-3">
                        Tidak ada data user.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination 20/halaman (uji ke-5 butir 10), pola yang sama
         dengan /admin/users. --}}
    <div class="d-flex justify-content-center mt-3">
        {{ $users->links('pagination.e-hibah') }}
    </div>

</div>

@endsection
