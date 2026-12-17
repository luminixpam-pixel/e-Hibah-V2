@extends('layouts.app')

@section('content')
<style>
    body { background-color: #f0fdf4; } /* Latar belakang hijau lembut tema YARSI */

    .main-card {
        background: white;
        border-radius: 20px;
        padding: 20px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        margin-top: 20px;
        border: none;
    }

    .page-title { font-weight: 800; font-size: 24px; color: #333; }
    .page-subtitle { color: #777; font-size: 14px; }

    /* Search Box styling */
    .search-wrapper {
        position: relative;
        max-width: 350px;
        float: right;
        margin-bottom: 25px;
    }
    .search-wrapper input {
        border-radius: 12px;
        padding-left: 45px;
        height: 45px;
        border: 1px solid #e0e0e0;
        background: #fff;
    }
    .search-wrapper i {
        position: absolute;
        left: 15px;
        top: 13px;
        color: #aaa;
        font-size: 18px;
    }

    /* Table styling - Identik dengan halaman Sedang Direview */
    .table thead th {
        border: none;
        color: #888;
        font-size: 12px;
        text-transform: none; /* ✅ dulu uppercase, sekarang normal */
        letter-spacing: 1px;
        padding: 15px;
        text-align: center;
    }
    .table tbody td {
        padding: 15px;
        vertical-align: middle;
        border-bottom: 1px solid #f2f2f2;
    }

    /* Skor styling */
    .skor-akhir {
        color: #007bff;
        font-weight: 800;
        font-size: 17px;
        margin-bottom: 0;
        line-height: 1;
    }
    .skor-label {
        font-size: 9px;
        color: #999;
        font-weight: 600;
        text-transform: none; /* ✅ dulu uppercase, sekarang normal */
    }

    /* Action buttons PDF */
    .btn-pdf {
        border: 1px solid #ffcccc;
        color: #ff5b5b;
        background: white;
        font-size: 11px;
        font-weight: 700;
        padding: 5px 9px;
        border-radius: 8px;
        margin-bottom: 5px;
        display: flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: 0.3s;
    }
    .btn-pdf:hover {
        background: #fff5f5;
        color: #d94545;
    }

    /* Custom select pendanaan */
    .select-pendanaan {
        border-radius: 10px;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 8px;
        cursor: pointer;
        width: 100%;
        min-width: 0;
    }

    /* TABEL (BUG #1 uji ke-4, 28 Nov): TANPA table-layout: fixed —
       kolom menyesuaikan isi (lebar minimum di <th>). Anggaran lebar
       minimum total ~735px di konten efektif ~950px (viewport 1341
       - sidebar 220 - padding konten & .main-card 20px).
       Perbaikan utama: placeholder select "Status Pendanaan"
       dipersingkat "-- Pilih Keputusan --" → "-- Pilih --" karena
       teks placeholder itulah yang menentukan lebar minimum select
       (~180px, paling lebar di tabel); "Disetujui"/"Ditolak"
       tetap tampil utuh. Skor akhir 20px→17px supaya
       "453.00" muat di 76px; Judul 220→170px, Reviewer 130→104px,
       Hasil Review 150→132px; tombol Hasil Review boleh melipat. */
    .table-responsive .table {
        width: 100%;
    }
    #mainContent .table .btn-pdf {
        white-space: normal;
        line-height: 1.35;
    }

    .nav-btn {
        font-size: 12px;
        font-weight: 600;
        border-radius: 10px;
        padding: 8px 16px;
        transition: 0.3s;
    }

    .badge-status-selesai {
        background-color: #e0f2ff;
        color: #007bff;
        font-size: 10px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        text-transform: none; /* ✅ dulu uppercase, sekarang normal */
    }

/* =====================================
   TEMA E-HIBAH - DAFTAR REVIEW SELESAI
   ===================================== */

/* Judul halaman */
.page-title {
    color: #176b3a !important;
    font-weight: 800;
}

.page-subtitle {
    color: #6b7280;
    line-height: 1.6;
}

/* Card utama */
.main-card {
    border: 1px solid #e2eee5;
    box-shadow: 0 8px 24px rgba(23, 107, 58, 0.07);
}

/* Search */
.search-wrapper input {
    border: 1px solid #d8e8dc;
    border-radius: 10px;
    transition: 0.2s ease;
}

.search-wrapper input:focus {
    border-color: #26834b;
    box-shadow: 0 0 0 3px rgba(38, 131, 75, 0.12) !important;
}

.search-wrapper i {
    color: #26834b;
}

/* Tabel */
.table-responsive {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e2eee5;
    border-radius: 12px;
    box-shadow: 0 4px 14px rgba(23, 107, 58, 0.05);
}

.table-responsive .table {
    min-width: 735px;
    margin-bottom: 0;
}

.table thead th {
    background: #e8f5ec !important;
    color: #176b3a !important;
    font-weight: 700;
    font-size: 12px;
    border-bottom: 1px solid #d5e9da;
    white-space: normal;
    vertical-align: middle;
}

.table tbody td {
    color: #374151;
    border-bottom: 1px solid #edf3ee;
    font-size: 13px;
}

.table tbody tr {
    transition: background 0.2s ease;
}

.table tbody tr:hover {
    background: #f2faf4;
}

/* Nama pengusul dan reviewer */
.table tbody .text-primary {
    color: #26834b !important;
}

.table tbody .text-dark {
    color: #374151 !important;
}

/* Skor akhir */
.skor-akhir {
    color: #176b3a !important;
    font-weight: 800;
}

.skor-label {
    color: #84918a;
}

/* Badge status selesai */
.badge-status-selesai {
    background: #e5f5e9;
    color: #176b3a;
    border: 1px solid #c8e8d0;
    border-radius: 20px;
}

/* Badge keputusan */
.badge.bg-success {
    background: #198754 !important;
}

.badge.bg-danger {
    background: #dc3545 !important;
}

.badge.bg-secondary {
    background: #6b7280 !important;
}

/* Select keputusan pendanaan */
.keputusan-select,
.select-pendanaan {
    border: 1px solid #d5e5d9;
    border-radius: 9px;
    color: #374151;
    transition: 0.2s ease;
}

.keputusan-select:focus,
.select-pendanaan:focus {
    border-color: #26834b;
    box-shadow: 0 0 0 3px rgba(38, 131, 75, 0.12);
}

/* Tombol PDF dan Preview */
.btn-pdf {
    border: 1px solid #cce5d3;
    color: #176b3a;
    background: #f4fbf5;
    border-radius: 8px;
    transition: 0.2s ease;
}

.btn-pdf:hover {
    background: #176b3a;
    border-color: #176b3a;
    color: white;
    transform: translateY(-1px);
}

/* Tombol mulai putaran kedua */
.btn-warning {
    background: #e9a23b;
    border-color: #e9a23b;
    color: white;
    border-radius: 8px;
    font-weight: 600;
}

.btn-warning:hover {
    background: #d99025;
    border-color: #d99025;
    color: white;
}

/* Alert */
.alert {
    border-radius: 10px;
}

/* Scrollbar tabel */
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

/* Tampilan HP */
@media (max-width: 767.98px) {
    .main-card {
        padding: 14px;
        border-radius: 14px;
    }

    .page-title {
        font-size: 19px;
    }

    .page-subtitle {
        font-size: 13px;
    }

    .search-wrapper {
        float: none;
        max-width: 100%;
        margin-top: 12px;
        margin-bottom: 12px;
    }

    .table-responsive .table {
        min-width: 735px;
    }
}
/* =====================================
   TEMA E-HIBAH - REVIEW SELESAI
   ===================================== */

.halaman-review-selesai .main-card {
    background: #ffffff !important;
    border: 1px solid #dcebe1 !important;
    border-radius: 14px !important;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06) !important;
}

/* Judul halaman */
.halaman-review-selesai .page-title {
    color: #216b45 !important;
    font-weight: 800;
}

.halaman-review-selesai .page-subtitle {
    color: #6b7280 !important;
    line-height: 1.6;
}

/* Pencarian */
.halaman-review-selesai .search-wrapper input {
    background: #ffffff !important;
    border: 1px solid #d5e5d9 !important;
    border-radius: 10px !important;
}

.halaman-review-selesai .search-wrapper input:focus {
    border-color: #198754 !important;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.12) !important;
}

.halaman-review-selesai .search-wrapper i {
    color: #198754 !important;
}

/* Pembungkus tabel */
.halaman-review-selesai .table-responsive {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #dcebe1 !important;
    border-radius: 14px !important;
    background: #ffffff !important;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06) !important;
}

/* Tabel */
.halaman-review-selesai .table-responsive .table {
    width: 100%;
    min-width: 735px;
    margin-bottom: 0;
    background: #ffffff !important;
    border-collapse: separate;
    border-spacing: 0;
}

/* Header hijau pastel */
.halaman-review-selesai .table thead th {
    background: #e8f5ed !important;
    background-color: #e8f5ed !important;
    color: #216b45 !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    text-align: center;
    vertical-align: middle;
    padding: 13px 12px !important;
    border: none !important;
    border-right: 1px solid #d9e9df !important;
    border-bottom: 1px solid #d9e9df !important;
}

/* Isi tabel putih bersih */
.halaman-review-selesai .table tbody td {
    background: #ffffff !important;
    background-color: #ffffff !important;
    color: #495057 !important;
    font-size: 13px;
    padding: 13px 12px !important;
    vertical-align: middle;
    border: none !important;
    border-right: 1px solid #edf1ee !important;
    border-bottom: 1px solid #edf1ee !important;
}

/* Hilangkan warna abu-abu selang-seling */
.halaman-review-selesai .table tbody tr:nth-of-type(odd) td,
.halaman-review-selesai .table tbody tr:nth-of-type(even) td {
    background: #ffffff !important;
    background-color: #ffffff !important;
    box-shadow: none !important;
}

/* Hover lembut */
.halaman-review-selesai .table tbody tr:hover td {
    background: #f5fbf7 !important;
    background-color: #f5fbf7 !important;
}

/* Garis tabel */
.halaman-review-selesai .table thead th:last-child,
.halaman-review-selesai .table tbody td:last-child {
    border-right: none !important;
}

.halaman-review-selesai .table tbody tr:last-child td {
    border-bottom: none !important;
}

/* Nama pengusul dan reviewer */
.halaman-review-selesai .table tbody .text-primary {
    color: #198754 !important;
}

/* Skor akhir */
.halaman-review-selesai .skor-akhir {
    color: #198754 !important;
    font-weight: 800;
}

/* Badge selesai */
.halaman-review-selesai .badge-status-selesai {
    background: #e5f6e9 !important;
    color: #16723b !important;
    border: 1px solid #cce8d4 !important;
    border-radius: 20px;
}

/* Tombol PDF dan Preview */
.halaman-review-selesai .btn-pdf {
    background: #f4fbf5 !important;
    color: #216b45 !important;
    border: 1px solid #cce5d3 !important;
    border-radius: 8px;
}

.halaman-review-selesai .btn-pdf:hover {
    background: #198754 !important;
    color: #ffffff !important;
    border-color: #198754 !important;
}

/* Select keputusan */
.halaman-review-selesai .keputusan-select {
    background-color: #ffffff !important;
    border: 1px solid #d5e5d9 !important;
    border-radius: 9px;
}

.halaman-review-selesai .keputusan-select:focus {
    border-color: #198754 !important;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.12) !important;
}

/* Tombol putaran kedua */
.halaman-review-selesai .btn-warning {
    background: #e9a23b !important;
    border-color: #e9a23b !important;
    color: #ffffff !important;
    border-radius: 8px;
}

/* Alert */
.halaman-review-selesai .alert {
    border-radius: 10px;
}

/* Tampilan HP */
@media (max-width: 767.98px) {
    .halaman-review-selesai .main-card {
        padding: 14px;
        border-radius: 14px;
    }

    .halaman-review-selesai .page-title {
        font-size: 19px;
    }

    .halaman-review-selesai .page-subtitle {
        font-size: 13px;
    }

    .halaman-review-selesai .table thead th {
        font-size: 11px !important;
        padding: 10px 8px !important;
    }

    .halaman-review-selesai .table tbody td {
        font-size: 11px !important;
        padding: 10px 8px !important;
    }
}

</style>

<div class="container pb-5 halaman-review-selesai">
    <div class="main-card">
        {{-- B6: pesan hasil keputusan harus terlihat menetap di halaman ini.
             Sebelumnya satu-satunya umpan balik adalah toast JS di layout
             yang menutup sendiri setelah 5 detik, sehingga keputusan yang
             tersimpan tampak tanpa konfirmasi. --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
        {{-- Validasi keputusan: kegagalan validasi kembali ke halaman
             ini dengan $errors, jadi harus ditampilkan di sini (bukan
             hanya lewat toast). --}}
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        {{-- HEADER --}}
        <div class="row align-items-center mb-2">
            <div class="col-md-8">
                <h4 class="page-title">Daftar Review Selesai — Universitas YARSI</h4>
                <p class="page-subtitle">Rangkuman hasil penilaian dan pendanaan dicatat di sini — Kepala LPPM meranking proposal yang selesai direview (sekaligus mengesahkan), dan admin mencatat keputusan akhir berdasarkan keputusan Yayasan, dengan mempertimbangkan hasil penilaian reviewer dan kebijakan pendanaan yang berlaku.</p>
            </div>
            <div class="col-md-4">
                <div class="search-wrapper w-100">
                    <i class="bi bi-search"></i>
                    <input type="text" id="table-search" class="form-control shadow-sm" placeholder="Cari judul atau pengusul...">
                </div>
            </div>
        </div>

        {{-- TABLE --}}
        <div class="table-responsive mt-3">
            <table class="table table-compact align-middle">
                <thead>
                    <tr>
                        <th style="width: 36px;">No</th>
                        <th class="text-start" style="min-width: 150px;">Judul Proposal & Pengusul</th>
                        <th class="text-start" style="min-width: 90px;">Reviewer</th>
                        <th style="min-width: 76px;">Skor Akhir</th>
                        <th style="min-width: 120px;">Keputusan Akhir (dari Yayasan)</th>
                        <th style="min-width: 120px;">Hasil Review</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($proposals as $index => $proposal)
                    @php
                        // Skor rata-rata dari review PUTARAN BERJALAN
                        // saja (F2) — review putaran lama adalah riwayat
                        // dan tidak boleh mengencerkan rata-rata
                        // penilaian ulang.
                        $proposalReviews = ($proposal->reviews ?? collect())->where('putaran', $proposal->putaran_review);
                        $avgScore = $proposalReviews->avg('total_score') ?? 0;
                        $isDone = !is_null($proposal->status_pendanaan);
                    @endphp
                    <tr>
                        <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>

                        {{-- JUDUL & PENGUSUL
                             G2 (Batch 2, anonimitas pengusul dari
                             reviewer — WAJIB per konfirmasi LPPM
                             8 Des 2026): reviewer hanya melihat label
                             netral "Pengusul". --}}
                        <td>
                            <div class="fw-bold text-dark" style="font-size: 14px; line-height: 1.4;">{{ $proposal->judul }}</div>
                            <div class="text-primary small mt-1" style="font-size: 12px;">
                                <i class="bi bi-person me-1"></i>{{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : ($proposal->user->name ?? $proposal->nama_ketua) }}
                            </div>
                            <span class="badge badge-status-selesai mt-2">Selesai</span>
                        </td>

                        {{-- REVIEWER LIST
                             G1 (Batch 1): nama reviewer disembunyikan dari
                             pengusul — hanya label netral "Reviewer".
                             Batch 1b: diperluas — identitas reviewer hanya
                             untuk LPPM/admin; sesama reviewer juga hanya
                             melihat label netral. --}}
                        <td>
                            @forelse($proposalReviews as $rev)
                                <div class="small text-dark mb-2 d-flex align-items-center">
                                    <i class="bi bi-person-circle me-2 text-primary"></i>
                                    {{ in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true) ? ($rev->reviewer->name ?? 'Reviewer') : 'Reviewer' }}
                                </div>
                            @empty
                                <span class="text-muted small">-</span>
                            @endforelse
                        </td>

                        {{-- SKOR AKHIR --}}
                        <td class="text-center">
                            <p class="skor-akhir">{{ number_format($avgScore, 2) }}</p>
                            <span class="skor-label">Rata-rata</span>
                        </td>

                        {{-- STATUS PENDANAAN --}}
                         <td>
                            {{-- 1. Definisikan variabel di paling atas baris <td> --}}
                            @php
                                $isDone = in_array($proposal->status, ['Disetujui', 'Ditolak', 'Direvisi']);
                                // H4 (Batch 2): proposal yang sudah diranking
                                // LPPM menunggu keputusan Yayasan — bukan
                                // keputusan akhir, tapi juga bukan "belum
                                // dipilih" (placeholder tidak boleh terpilih
                                // bersamanya).
                                $isMenungguKeputusan = $proposal->status === 'Menunggu Keputusan';
                            @endphp

                            {{-- Batch 3: 'Direvisi' dihapus dari pilihan
                                 keputusan akhir (final hanya Disetujui /
                                 Ditolak). Kepala LPPM hanya meranking
                                 (Menunggu Keputusan) — saat itulah ia
                                 mengesahkan; keputusan akhir dicatat admin.
                                 Form ranking Kepala LPPM hanya tampil saat
                                 proposal masih 'Review Selesai'. --}}
                            @php
                                $bisaPutusan = Auth::user()->role === 'admin'
                                    || ($proposal->status === 'Review Selesai' && Auth::user()->role === 'kepala_lppm');
                            @endphp
                            @if($bisaPutusan)
                                {{-- Keputusan tidak bisa langsung diedit
                                     (17 Des 2026): dropdown nonaktif secara
                                     bawaan, klik ikon edit dulu baru aktif,
                                     supaya tidak salah pencet/berubah
                                     tidak sengaja. --}}
                                <form action="{{ route('proposal.keputusan', $proposal->id) }}" method="POST" class="form-keputusan">
                                    @csrf
                                    @method('PATCH')
                                    <div class="d-flex align-items-start gap-1">
                                    <select name="status_pendanaan" aria-label="Keputusan Akhir (dari Yayasan)" disabled
                                            class="form-select keputusan-select shadow-sm border-{{ $proposal->status == 'Disetujui' ? 'success' : ($proposal->status == 'Ditolak' ? 'danger' : 'primary') }}">

                                        <option value="" disabled {{ ! $isDone && ! $isMenungguKeputusan ? 'selected' : '' }}>-- Pilih --</option>
                                        <option value="Menunggu Keputusan" {{ $isMenungguKeputusan ? 'selected' : '' }}>Menunggu Keputusan Yayasan</option>
                                        @if(Auth::user()->role === 'admin')
                                        <option value="Disetujui" {{ $proposal->status == 'Disetujui' ? 'selected' : '' }}>Disetujui</option>
                                        <option value="Ditolak" {{ $proposal->status == 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
                                        @endif
                                    </select>
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-edit-keputusan" title="Edit keputusan" aria-label="Edit keputusan proposal {{ $proposal->judul }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    </div>
                                    <div class="d-none gap-1 mt-1 aksi-keputusan">
                                        <button type="submit" class="btn btn-success btn-sm flex-fill btn-simpan-keputusan">Simpan</button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm flex-fill btn-batal-keputusan">Batal</button>
                                    </div>
                                </form>
                            @else
                                {{-- Tampilan untuk User --}}
                                <div class="text-center">
                                    <span class="badge {{ $isDone ? ($proposal->status == 'Disetujui' ? 'bg-success' : 'bg-danger') : 'bg-secondary' }} p-2 shadow-sm">
                                        {{ $proposal->labelStatus() ?: 'PROSES' }}
                                    </span>
                                </div>
                            @endif
                        </td>

                        {{-- BERKAS PDF --}}
                       <td>
                            @foreach($proposalReviews as $rev)
                                <a href="{{ route('review.pdf', $rev->id) }}" class="btn-pdf shadow-sm" target="_blank">
                                    <i class="bi bi-file-earmark-pdf-fill"></i> PDF Rev {{ $loop->iteration }}
                                </a>
                                <button type="button" class="btn-pdf shadow-sm" data-preview-url="{{ route('review.preview', $rev->id) }}" data-previewable="1" data-preview-title="Hasil Review {{ $loop->iteration }} - {{ $proposal->judul }}" data-download-url="{{ route('review.pdf', $rev->id) }}">
                                    <i class="bi bi-eye"></i> Preview Rev {{ $loop->iteration }}
                                </button>
                            @endforeach
                            {{-- Putaran 2 PkM (Batch 3, butir 4): hanya untuk
                                 proposal PkM yang selesai putaran 1 dengan
                                 skor rata-rata di bawah 6,5 atau tanpa
                                 laporan kemajuan. Tombol hanya untuk LPPM/admin;
                                 kelayakan dicek ulang di controller. --}}
                            @if(in_array(auth()->user()?->role, ['lppm', 'admin'], true) && $proposal->butuhPutaranKeduaPkm())
                                <form action="{{ route('proposal.putaranKeduaPkm', $proposal->id) }}" method="POST" class="mt-2">
                                    @csrf
                                    <div class="small text-muted mb-1">
                                        Putaran 2 PkM: skor rata-rata putaran 1 {{ number_format($avgScore, 2) }} (ambang 6,5)@if(empty($proposal->laporan_kemajuan)) · belum ada laporan kemajuan @endif
                                    </div>
                                    <input type="datetime-local" name="review_deadline" class="form-control form-control-sm mb-1" required aria-label="Tenggat penilaian putaran 2">
                                    <button type="submit" class="btn btn-warning btn-sm w-100">Mulai Putaran 2</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted small">Belum ada data review selesai.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- NAVIGATION BOTTOM --}}

    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('table-search').addEventListener('keyup', function() {
        let term = this.value.toLowerCase();
        document.querySelectorAll('tbody tr').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(term) ? '' : 'none';
        });
    });

    // Keputusan pendanaan tidak bisa langsung diedit (17 Des 2026):
    // dropdown nonaktif secara bawaan; klik ikon edit untuk
    // mengaktifkan, Simpan mengirim (dengan modal konfirmasi bersama),
    // Batal mengembalikan nilai semula dan menonaktifkan lagi.
    document.querySelectorAll('.form-keputusan').forEach(function (form) {
        var select = form.querySelector('.keputusan-select');
        var btnEdit = form.querySelector('.btn-edit-keputusan');
        var aksi = form.querySelector('.aksi-keputusan');
        var btnBatal = form.querySelector('.btn-batal-keputusan');
        if (!select || !btnEdit || !aksi || !btnBatal) return;
        select.dataset.nilaiSebelumnya = select.value;

        function setModeEdit(aktif) {
            select.disabled = !aktif;
            btnEdit.classList.toggle('d-none', aktif);
            aksi.classList.toggle('d-none', !aktif);
            aksi.classList.toggle('d-flex', aktif);
            if (aktif) select.focus();
        }

        btnEdit.addEventListener('click', function () {
            select.dataset.nilaiSebelumnya = select.value;
            setModeEdit(true);
        });

        btnBatal.addEventListener('click', function () {
            select.value = select.dataset.nilaiSebelumnya || '';
            setModeEdit(false);
        });

        form.addEventListener('submit', function (event) {
            var pilihan = select.value;
            // Nilai kosong ("-- Pilih --") bukan keputusan: jangan kirim.
            if (!pilihan) {
                event.preventDefault();
                select.value = select.dataset.nilaiSebelumnya || '';
                setModeEdit(false);
                return;
            }
            if (pilihan === (select.dataset.nilaiSebelumnya || '')) {
                event.preventDefault();
                setModeEdit(false);
                return;
            }
            var label = select.options[select.selectedIndex]
                ? select.options[select.selectedIndex].textContent.trim()
                : pilihan;
            // Bila ehibahConfirm tidak tersedia, kirim langsung:
            // pilihan + klik Simpan sudah niat yang jelas.
            if (typeof window.ehibahConfirm !== 'function') return;
            event.preventDefault();
            ehibahConfirm({
                title: 'Simpan Keputusan Akhir',
                message: 'Simpan keputusan "' + label + '" untuk proposal ini?',
                okLabel: 'Simpan Keputusan',
                okClass: 'btn-success',
                focusOk: true
            }).then(function (ok) {
                if (ok) {
                    form.submit();
                } else {
                    select.value = select.dataset.nilaiSebelumnya || '';
                    setModeEdit(false);
                }
            });
        });
    });
</script>
@endpush
