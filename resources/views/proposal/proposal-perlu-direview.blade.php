{{-- resources/views/monitoring/proposal-perlu-direview.blade.php --}}
@extends('layouts.app')

@section('content')

<style>
    .page-title { font-weight:700; font-size:22px; color: #1e293b; }
    .page-subtitle { color:#64748b; font-size:14px; }

    /* Table Styling */
    .table thead th {
        background:#f8fafc !important;
        font-weight:600;
        font-size: 11px;
        text-transform: none; /* ✅ dulu uppercase, sekarang normal */
        letter-spacing: 0.5px;
        color: #475569;
        /* L3 (uji manual #21): padding sel 15px -> 10px + min-width
           dipangkas (total 850px -> 630px). Anggaran lama dihitung
           terhadap lebar konten ~990px, padahal di jendela 1271px +
           scaling 150% lebar CSS efektif ~847px dan kartu ini hanya
           ~760px — itulah kenapa Tenggat dan Aksi keluar kartu. */
        padding: 8px 10px !important;
        border-bottom: 2px solid #e2e8f0;
    }
    .table td { vertical-align: middle; padding: 8px 10px !important; }

    /* L3 (uji manual #22): table-layout: fixed + colgroup (pola
       yang sama dengan /admin/skema yang LOLOS di #22) supaya
       total lebar TERKUNCI 630px — anggaran min-width 630px dari
       #21 ternyata masih bisa dilebarkan konten sel (segmen
       datetime-local, deadline-wrapper 95px + padding sel),
       sehingga kolom Aksi tetap terdorong keluar kartu. */
    .table-perlu-direview { table-layout: fixed; }
    .table-perlu-direview .reviewer-form select,
    .table-perlu-direview .reviewer-form input { min-width: 0; width: 100%; }

    /* L3 (uji manual #21): kontrol form di dalam sel TIDAK BOLEH
       memaksa lebar kolom lewat konten terpanjangnya (opsi <select>
       yang panjang, segmen datetime-local) — kolom Reviewer sudah
       dipatok 175px; tanpa ini tabel kembali meluber. Dropdown
       select tetap menampilkan teks opsi utuh saat dibuka, dan
       nilai yang dikirim tidak berubah. */
    .reviewer-form select,
    .reviewer-form input { min-width: 0; }

    /* Status Badges */
    .status-badge { padding: 4px 10px; border-radius: 50px; font-size: 10px; font-weight: 700; text-transform: none; } /* ✅ dulu uppercase, sekarang normal */
    .bg-ongoing { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
    .bg-waiting { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
    .bg-finish { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }

    /* Action Button */
    .btn-action { font-size: 11px; font-weight: 600; padding: 6px 12px; border-radius: 6px; transition: all 0.2s; }

    /* Reviewer Assigned Box */
    .reviewer-assigned-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px;
    }

    /* Form Plotting */
    .reviewer-form { display:flex; flex-direction:column; gap:8px; }
    .deadline-group label { font-size:11px; font-weight: 700; color:#64748b; margin-bottom: 3px; display: block; }

    /* Deadline Wrapper */
    .deadline-wrapper { padding: 8px; border-radius: 8px; border: 1px solid #e2e8f0; text-align: center; min-width: 80px; }
    .deadline-overdue { background-color: #fef2f2; border-color: #fee2e2; }
    .deadline-urgent { background-color: #fffbeb; border-color: #fef3c7; }


/* RESPONSIVE TAMBAHAN */
.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.table-perlu-direview {
    width: 100%;
    min-width: 630px;
}

.table-perlu-direview th,
.table-perlu-direview td {
    overflow-wrap: break-word;
    word-break: normal;
}

.reviewer-assigned-box,
.reviewer-form,
.deadline-wrapper {
    max-width: 100%;
    min-width: 0;
}

.reviewer-form select,
.reviewer-form input,
.reviewer-form button {
    max-width: 100%;
}

/* RESPONSIVE HP */
@media (max-width: 767.98px) {
    .container.mt-4.mb-5 {
        width: 100%;
        max-width: 100%;
        margin-top: 0.75rem !important;
        margin-bottom: 1.5rem !important;
        padding-left: 0.5rem;
        padding-right: 0.5rem;
    }

    .page-title {
        font-size: 18px;
        line-height: 1.35;
    }

    .page-subtitle {
        font-size: 12px;
        line-height: 1.5;
    }

    .container > .d-flex.justify-content-between.align-items-end {
        align-items: flex-start !important;
        flex-direction: column;
        gap: 0.75rem;
        margin-bottom: 1rem !important;
    }

    .container > .d-flex.justify-content-between.align-items-end > .text-end {
        text-align: left !important;
    }

    .table-responsive {
        border-radius: 10px;
    }

    .table-perlu-direview {
        min-width: 630px;
    }

    .table-perlu-direview thead th,
    .table-perlu-direview tbody td {
        padding: 7px 6px !important;
        font-size: 11px;
        vertical-align: middle;
    }

    .reviewer-assigned-box {
        padding: 8px;
    }

    .reviewer-assigned-box .btn,
    .reviewer-form .btn {
        white-space: normal;
        line-height: 1.35;
    }

    .reviewer-form {
        gap: 7px;
    }

    .reviewer-form label,
    .reviewer-form .small {
        font-size: 11px;
        line-height: 1.4;
    }

    .reviewer-form .form-control,
    .reviewer-form .form-select {
        font-size: 12px;
    }

    .deadline-wrapper {
        min-width: 0;
        padding: 6px;
    }

    .deadline-wrapper .badge {
        white-space: normal;
        line-height: 1.3;
    }

    .btn-action {
        font-size: 10px;
        padding: 6px 7px;
        white-space: normal;
        line-height: 1.3;
    }

    .alert {
        font-size: 12px;
        overflow-wrap: anywhere;
    }

    .table-perlu-direview .reviewer-form select,
    .table-perlu-direview .reviewer-form input {
        width: 100%;
        min-width: 0;
    }
}

/* RESPONSIVE TABLET */
@media (min-width: 768px) and (max-width: 991.98px) {
    .container.mt-4.mb-5 {
        max-width: 100%;
        padding-left: 0.75rem;
        padding-right: 0.75rem;
    }

    .table-perlu-direview {
        min-width: 630px;
    }

    .table-perlu-direview thead th,
    .table-perlu-direview tbody td {
        padding: 8px 7px !important;
        font-size: 11px;
    }
}


/* =====================================
   STYLE TABEL E-HIBAH
===================================== */

/* Kartu pembungkus tabel */
.card.border-0.shadow-sm.overflow-hidden {
    border: 1px solid #e2eee6 !important;
    border-radius: 14px !important;
    box-shadow: 0 5px 20px rgba(25, 80, 48, 0.08) !important;
}

/* Tabel utama */
.table-perlu-direview {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    background: #ffffff;
    color: #334155;
}

/* Header tabel */
.table-perlu-direview thead th {
    background: #e8f5ec !important;
    color: #176b3a !important;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.4px;
    padding: 14px 10px !important;
    border-bottom: 2px solid #c8e6d0 !important;
    border-top: none !important;
    vertical-align: middle;
    white-space: normal;
}

/* Isi tabel */
.table-perlu-direview tbody td {
    padding: 12px 10px !important;
    font-size: 12px;
    color: #475569;
    border-bottom: 1px solid #edf2ee !important;
    vertical-align: middle;
    background-color: #ffffff;
}

/* Baris tabel */
.table-perlu-direview tbody tr {
    transition: background-color 0.2s ease;
}

/* Efek hover */
.table-perlu-direview tbody tr:hover td {
    background-color: #f2faf4 !important;
}

/* Baris terakhir */
.table-perlu-direview tbody tr:last-child td {
    border-bottom: none !important;
}

/* Nomor urut */
.table-perlu-direview tbody td:first-child {
    color: #168044;
    font-weight: 700;
}

/* Nama pengusul dan judul */
.table-perlu-direview tbody .fw-bold,
.table-perlu-direview tbody .fw-semibold {
    color: #1e293b;
}

/* Kotak reviewer */
.reviewer-assigned-box {
    background: #f3faf5;
    border: 1px solid #d8ecde;
    border-radius: 10px;
    padding: 10px;
}

/* Badge status */
.status-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

/* Status berlangsung */
.bg-ongoing {
    background: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
}

/* Status menunggu */
.bg-waiting {
    background: #fff7df;
    color: #9a6700;
    border: 1px solid #f5dfa0;
}

/* Status selesai */
.bg-finish {
    background: #e5f6e9;
    color: #16723b;
    border: 1px solid #b9e3c5;
}

/* Status lolos verifikasi fakultas: teal (15 Des 2026) */
.bg-lolos-verifikasi {
    background: #0f766e;
    color: #fff;
    border: 1px solid #0f766e;
}

/* Kotak tenggat */
.deadline-wrapper {
    border-radius: 9px;
    padding: 9px;
    background: #f3faf5;
    border: 1px solid #d8ecde;
}

/* Tenggat mendekati batas */
.deadline-urgent {
    background: #fff9e9;
    border-color: #f5dfa0;
}

/* Tenggat terlewat */
.deadline-overdue {
    background: #fff1f0;
    border-color: #f4c7c3;
}

/* Tombol aksi */
.table-perlu-direview .btn-action {
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.2s ease;
}

.table-perlu-direview .btn-primary {
    background: #198754;
    border-color: #198754;
}

.table-perlu-direview .btn-primary:hover {
    background: #146c43;
    border-color: #146c43;
    transform: translateY(-1px);
}

.table-perlu-direview .btn-light {
    color: #176b3a;
    border-color: #c8e6d0 !important;
    background: #f3faf5;
}

.table-perlu-direview .btn-light:hover {
    background: #e1f2e6;
}

/* Tombol unduh dan preview */
.table-perlu-direview .btn-outline-danger {
    color: #198754;
    border-color: #b9dfc4;
}

.table-perlu-direview .btn-outline-danger:hover {
    background: #e8f5ec;
    color: #146c43;
    border-color: #198754;
}

/* Form reviewer */
.table-perlu-direview .reviewer-form {
    background: #f8fcf9;
    border: 1px solid #e1eee5;
    border-radius: 10px;
    padding: 10px;
}

.table-perlu-direview .form-select,
.table-perlu-direview .form-control {
    border: 1px solid #d5e5d9;
    border-radius: 7px;
}

.table-perlu-direview .form-select:focus,
.table-perlu-direview .form-control:focus {
    border-color: #198754;
    box-shadow: 0 0 0 0.15rem rgba(25, 135, 84, 0.12);
}

/* Scrollbar tabel */
.table-responsive {
    scrollbar-width: thin;
    scrollbar-color: #9ac9a8 #edf5ef;
}

.table-responsive::-webkit-scrollbar {
    height: 7px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #edf5ef;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #9ac9a8;
    border-radius: 10px;
}

/* Tampilan HP */
@media (max-width: 767.98px) {
    .table-perlu-direview thead th {
        padding: 11px 7px !important;
        font-size: 10px;
    }

    .table-perlu-direview tbody td {
        padding: 9px 7px !important;
        font-size: 11px;
    }

    .reviewer-assigned-box,
    .table-perlu-direview .reviewer-form {
        padding: 8px;
        border-radius: 8px;
    }

    .deadline-wrapper {
        padding: 6px;
    }
}

/* =========================================
   FINAL OVERRIDE - STANDAR TABEL E-HIBAH
   HEADER HIJAU PASTEL, ISI PUTIH
========================================= */

/* Card pembungkus */
.halaman-perlu-direview .card.border-0.shadow-sm.overflow-hidden {
    background: #ffffff !important;
    border: 1px solid #dcebe1 !important;
    border-radius: 14px !important;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06) !important;
}

/* Pembungkus tabel */
.halaman-perlu-direview .table-responsive {
    width: 100%;
    overflow-x: auto;
    border-radius: 14px;
    background: #ffffff !important;
}

/* Tabel utama */
.halaman-perlu-direview .table-perlu-direview {
    background: #ffffff !important;
    width: 100%;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
}

/* Header hijau pastel */
.halaman-perlu-direview .table-perlu-direview thead th {
    background: #e8f5ed !important;
    background-color: #e8f5ed !important;
    color: #216b45 !important;
    font-size: 13px;
    font-weight: 700;
    border: none !important;
    border-right: 1px solid #d9e9df !important;
    border-bottom: 1px solid #d9e9df !important;
    padding: 13px 10px !important;
    vertical-align: middle;
}

/* Hilangkan garis kanan terakhir */
.halaman-perlu-direview .table-perlu-direview thead th:last-child {
    border-right: none !important;
}

/* Semua isi tabel putih */
.halaman-perlu-direview .table-perlu-direview tbody td {
    background: #ffffff !important;
    background-color: #ffffff !important;
    color: #495057 !important;
    font-size: 12px;
    border: none !important;
    border-right: 1px solid #edf1ee !important;
    border-bottom: 1px solid #edf1ee !important;
    padding: 12px 10px !important;
    vertical-align: middle;
}

/* Hilangkan garis kanan terakhir */
.halaman-perlu-direview .table-perlu-direview tbody td:last-child {
    border-right: none !important;
}

/* Hilangkan garis bawah baris terakhir */
.halaman-perlu-direview .table-perlu-direview tbody tr:last-child td {
    border-bottom: none !important;
}

/* Hover hijau sangat muda */
.halaman-perlu-direview .table-perlu-direview.table-hover tbody tr:hover td {
    background: #f5fbf7 !important;
    background-color: #f5fbf7 !important;
    color: #495057 !important;
}

/* Pastikan tidak ada efek belang Bootstrap */
.halaman-perlu-direview .table-perlu-direview.table-striped tbody tr:nth-of-type(odd) td {
    background: #ffffff !important;
}

/* Kotak reviewer */
.halaman-perlu-direview .reviewer-assigned-box {
    background: #f5fbf7 !important;
    border: 1px solid #dcebe1 !important;
    border-radius: 10px;
}

/* Form reviewer */
.halaman-perlu-direview .reviewer-form {
    background: #f8fcf9 !important;
    border: 1px solid #e1eee5 !important;
    border-radius: 10px;
}

/* Input dan dropdown */
.halaman-perlu-direview .reviewer-form .form-select,
.halaman-perlu-direview .reviewer-form .form-control {
    background-color: #ffffff !important;
    border: 1px solid #d5e5d9 !important;
    border-radius: 7px;
}

/* Fokus input */
.halaman-perlu-direview .reviewer-form .form-select:focus,
.halaman-perlu-direview .reviewer-form .form-control:focus {
    border-color: #198754 !important;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.12);
}

/* Tenggat */
.halaman-perlu-direview .deadline-wrapper {
    background: #f5fbf7;
    border: 1px solid #dcebe1;
    border-radius: 9px;
}

/* Warna status tetap dipertahankan */
.halaman-perlu-direview .bg-ongoing {
    background: #e0f2fe !important;
    color: #0369a1 !important;
}

.halaman-perlu-direview .bg-waiting {
    background: #fff7df !important;
    color: #9a6700 !important;
}

.halaman-perlu-direview .bg-finish {
    background: #e5f6e9 !important;
    color: #16723b !important;
}

/* Tombol utama */
.halaman-perlu-direview .table-perlu-direview .btn-primary {
    background: #198754 !important;
    border-color: #198754 !important;
    color: #ffffff !important;
}

.halaman-perlu-direview .table-perlu-direview .btn-primary:hover {
    background: #146c43 !important;
    border-color: #146c43 !important;
}

/* Responsif */
@media (max-width: 767.98px) {
    .halaman-perlu-direview .table-perlu-direview thead th {
        font-size: 11px;
        padding: 10px 7px !important;
    }

    .halaman-perlu-direview .table-perlu-direview tbody td {
        font-size: 11px;
        padding: 9px 7px !important;
    }
}


</style>

<div class="container mt-4 mb-5 halaman-perlu-direview">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h4 class="page-title mb-1">Daftar Review Proposal</h4>
            <p class="page-subtitle mb-0">
                {{-- Admin + LPPM mengelola plotting & tenggat di halaman
                     ini (endpoint assignReviewer & perpanjangTenggat
                     sama-sama mengizinkan role admin,lppm); peran lain
                     melihatnya sebagai daftar tugas review. --}}
                @if(in_array(auth()->user()->role, ['admin', 'lppm'], true))
                    Manajemen pemilihan reviewer dan pemantauan masa penilaian.
                @else
                    Daftar penugasan review proposal yang harus Anda nilai.
                @endif
            </p>
        </div>
        <div class="text-end">
            <span class="badge bg-white text-dark border shadow-sm p-2">
                Total: {{ $proposals->count() }} Proposal
            </span>
        </div>
    </div>
    <h4 class="page-title mb-1">
    {{ in_array(auth()->user()->role, ['admin', 'lppm'], true) ? 'Manajemen Reviewer' : 'Tugas Review Saya' }}
</h4>

    {{-- Pesan hasil aksi (sukses/gagal) — sebelumnya tidak ada di halaman
         ini, sehingga penolakan server (mis. plotting pada proposal yang
         bukan Lolos Verifikasi Fakultas, atau perpanjangan tenggat yang ditolak)
         terlihat gagal diam-diam. Pola sama seperti plotting.blade.php. --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 12px;">
        <div class="table-responsive">
            <table class="table table-hover mb-0 table-perlu-direview">
                <colgroup>
                    <col style="width: 30px;">
                    <col style="width: 170px;">
                    <col style="width: 95px;">
                    <col style="width: 150px;">
                    <col style="width: 100px;">
                    <col style="width: 85px;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>{{ auth()->user()->role === 'admin' ? 'Reviewer' : 'Status Review' }}</th>
                        <th>Detail Pengusul</th>
                        <th>Judul &amp; Dokumen</th>
                        <th class="text-center">Tenggat</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($proposals as $index => $proposal)
                        @php
                            $isAssigned = $proposal->reviewers->count() >= 2;
                            $dbDeadline = $proposal->review_deadline ? \Carbon\Carbon::parse($proposal->review_deadline) : null;
                            $isOverdue = $dbDeadline ? now()->gt($dbDeadline) : false;
                            $isUrgent = $dbDeadline ? (now()->diffInHours($dbDeadline) <= 24 && !$isOverdue) : false;

                            // Temuan B uji manual #14: bila submit plotting /
                            // tenggat gagal validasi, wadah form (yang
                            // tertutup d-none untuk proposal Sedang Direview)
                            // harus terbuka lagi — kalau tidak, pesan error
                            // inline + nilai yang diketik tidak terlihat
                            // sampai pengguna mengklik toggle.
                            $adaErrorPlotting = $errors->has('review_deadline') || $errors->has('reviewer_1') || $errors->has('reviewer_2');
                            // Batas maks tenggat di browser (temuan B uji #14),
                            // cermin aturan server +2 tahun di assignReviewer /
                            // perpanjangTenggat — dipakai ketiga input tenggat
                            // di bawah.
                            $batasTenggatMaks = now()->addYears(2)->format('Y-m-d\TH:i');

                            // ✅ FIX: pakai users.id (angka) biar reviewer yg sudah nilai tidak bisa nilai ulang
                            // Putaran berjalan (F2): review putaran lama tidak
                            // menghalangi penilaian ulang di putaran baru.
                            $hasReviewed = $proposal->reviews->where('putaran', $proposal->putaran_review)->where('reviewer_id', auth()->user()->id)->first();
                        @endphp
                        {{-- Anchor per baris: tautan "Ubah Reviewer &
                             Tenggat" dari /proposal-sedang-direview
                             melompat langsung ke baris ini (temuan kecil
                             1 Des 2026). --}}
                        <tr id="proposal-{{ $proposal->id }}">
                            <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>

                            {{-- COLUMN 1: SETTING / STATUS --}}
                            <td>
                                {{-- Admin + LPPM: blok manajemen (plotting
                                     reviewer & form "Perpanjang Tenggat").
                                     Sebelumnya hanya admin, sehingga LPPM
                                     — yang endpoint perpanjangTenggat-nya
                                     izinkan (role:admin,lppm) — tidak
                                     pernah melihat formnya dan jatuh ke
                                     cabang info reviewer di bawah
                                     (uji manual ke-5, butir 8). --}}
                                @if(in_array(auth()->user()->role, ['admin', 'lppm'], true))
                                    @if($isAssigned)
                                        <div class="reviewer-assigned-box mb-2">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="status-badge {{ $proposal->status === 'Lolos Verifikasi Fakultas' ? 'bg-lolos-verifikasi' : ($proposal->status === 'Review Selesai' ? 'bg-finish' : 'bg-ongoing') }}">
                                                    {{ $proposal->labelStatus() }}
                                                </span>
                                                {{-- T5 uji manual regresi #12: untuk proposal
                                                     "Sedang Direview" reviewer kini BISA diubah
                                                     dari halaman ini (dulu hanya tenggat yang
                                                     bisa diperpanjang — lihat komentar F2 lama
                                                     di bawah yang sudah tidak berlaku). Tombol
                                                     membuka wadah berisi form Ubah Reviewer +
                                                     form Perpanjang Tenggat. Untuk proposal
                                                     "Hasil Revisi" tombol membuka form
                                                     Kembalikan ke Reviewer (F2). --}}
                                                <button class="btn btn-sm btn-link p-0 text-decoration-none small fw-bold"
                                                        onclick="document.getElementById('form-{{ $proposal->id }}').classList.toggle('d-none')">
                                                    {{ $proposal->status === 'Sedang Direview' ? 'Ubah Reviewer & Tenggat' : ($proposal->status === 'Hasil Revisi' ? 'Kembalikan ke Reviewer' : 'Perpanjang Tenggat') }}
                                                </button>
                                            </div>
                                            @foreach($proposal->reviewers as $rev)
                                                <div class="small mb-1 text-dark"><i class="bi bi-person-check-fill me-2 text-primary"></i>{{ $rev->name }}</div>
                                            @endforeach
                                        </div>
                                    @else
                                        {{-- Proposal belum ditugaskan reviewer (mis. masih
                                             "Lolos Verifikasi Fakultas"): tombol toggle tetap dirender
                                             di samping badge. Sebelumnya tombol hanya ada di
                                             cabang $isAssigned, padahal assignReviewer langsung
                                             mengubah status menjadi "Sedang Direview" — jadi
                                             kombinasi "Lolos Verifikasi Fakultas" + reviewer >= 2 tidak
                                             pernah terjadi dan tombol "Ubah Tenggat & Reviewer"
                                             tidak pernah muncul untuk proposal yang menunggu
                                             di-plot. Form plotting di bawah sudah terlihat
                                             secara default untuk cabang ini, jadi tombol ini
                                             men-toggle-nya (menutup saat diklik). --}}
                                        <div class="mb-2 d-flex justify-content-between align-items-center">
                                            <span class="status-badge bg-waiting">Menunggu Pemilihan</span>
                                            <button class="btn btn-sm btn-link p-0 text-decoration-none small fw-bold"
                                                    onclick="document.getElementById('form-{{ $proposal->id }}').classList.toggle('d-none')">
                                                {{ $proposal->status === 'Sedang Direview' ? 'Ubah Reviewer & Tenggat' : 'Ubah Tenggat & Reviewer' }}
                                            </button>
                                        </div>
                                    @endif

                                    {{-- Peringatan bila kandidat terpotong 10 teratas
                                         (T7 uji manual regresi #12). --}}
                                    @if (($jumlahKandidat[$proposal->id] ?? 0) > 10)
                                        <div class="alert alert-info small mb-2" role="alert">
                                            <i class="bi bi-info-circle me-1"></i>
                                            Menampilkan 10 dari {{ $jumlahKandidat[$proposal->id] }} kandidat reviewer — reviewer yang dicari tidak ada di daftar mungkin berada di luar 10 teratas, atau dikeluarkan karena ia pengusul, anggota tim, atau sudah ditugaskan.
                                        </div>
                                    @endif

                                    {{-- Proposal "Sedang Direview" (T5 uji manual
                                         regresi #12): wadah berisi form Ubah
                                         Reviewer DAN form Perpanjang Tenggat.
                                         Penggantian reviewer yang sudah mengirim
                                         review ditolak server (guard di
                                         assignReviewer) — lihat pesan di form. --}}
                                    @if($proposal->status === 'Sedang Direview')
                                        <div id="form-{{ $proposal->id }}" class="{{ $adaErrorPlotting ? 'border-top pt-2 mt-2' : ($isAssigned ? 'd-none border-top pt-2 mt-2' : '') }}">
                                            <form action="{{ route('proposal.assignReviewer', $proposal->id) }}"
                                                  method="POST" class="reviewer-form">
                                                @csrf
                                                <div class="small fw-bold text-muted">Ubah Reviewer</div>
                                                <div class="small text-muted">Reviewer yang sudah mengirim review tidak dapat diganti.</div>
                                                <div>
                                                    <label class="small fw-bold text-muted">Reviewer 1</label>
                                                    <select name="reviewer_1" class="form-select form-select-sm @error('reviewer_1') is-invalid @enderror" required>
                                                        <option value="">— Pilih reviewer —</option>
                                                        @foreach (($kandidat[$proposal->id] ?? collect()) as $k)
                                                            <option value="{{ $k['user']->id }}" @selected((string) old('reviewer_1', $proposal->reviewers->get(0)?->id) === (string) $k['user']->id)>{{ $k['user']->name }} (ID {{ $k['user']->id }})@if ($k['skor'] > 0) — Skor {{ $k['skor'] }} ({{ implode(', ', $k['alasan']) }})@endif</option>
                                                        @endforeach
                                                    </select>
                                                    @error('reviewer_1')
                                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <div>
                                                    <label class="small fw-bold text-muted">Reviewer 2</label>
                                                    <select name="reviewer_2" class="form-select form-select-sm @error('reviewer_2') is-invalid @enderror" required>
                                                        <option value="">— Pilih reviewer —</option>
                                                        @foreach (($kandidat[$proposal->id] ?? collect()) as $k)
                                                            <option value="{{ $k['user']->id }}" @selected((string) old('reviewer_2', $proposal->reviewers->get(1)?->id) === (string) $k['user']->id)>{{ $k['user']->name }} (ID {{ $k['user']->id }})@if ($k['skor'] > 0) — Skor {{ $k['skor'] }} ({{ implode(', ', $k['alasan']) }})@endif</option>
                                                        @endforeach
                                                    </select>
                                                    @error('reviewer_2')
                                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <div class="deadline-group">
                                                    <label>Tenggat Penilaian</label>
                                                    <input type="datetime-local" name="review_deadline" class="form-control form-control-sm @error('review_deadline') is-invalid @enderror"
                                                           value="{{ old('review_deadline', $dbDeadline ? $dbDeadline->format('Y-m-d\TH:i') : '') }}" min="{{ now()->format('Y-m-d\TH:i') }}" max="{{ $batasTenggatMaks }}" required>
                                                    @error('review_deadline')
                                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm w-100 shadow-sm fw-bold">Ubah Reviewer</button>
                                            </form>
                                            <form action="{{ route('proposal.perpanjangTenggat', $proposal->id) }}"
                                                  method="POST" class="reviewer-form border-top pt-2 mt-2">
                                                @csrf
                                                <div class="small fw-bold text-muted">Perpanjang Tenggat</div>
                                                @forelse($proposal->reviewers as $rev)
                                                    <div class="small text-dark"><i class="bi bi-person-check-fill me-2 text-primary"></i>{{ $rev->name }}</div>
                                                @empty
                                                    <div class="small text-muted">Belum ada reviewer ditugaskan.</div>
                                                @endforelse
                                                <div class="deadline-group">
                                                    <label>Tenggat Penilaian Baru</label>
                                                    <input type="datetime-local" name="review_deadline" class="form-control form-control-sm @error('review_deadline') is-invalid @enderror"
                                                           value="{{ old('review_deadline', $dbDeadline ? $dbDeadline->format('Y-m-d\TH:i') : '') }}" min="{{ now()->format('Y-m-d\TH:i') }}" max="{{ $batasTenggatMaks }}" required>
                                                    @error('review_deadline')
                                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm w-100 shadow-sm fw-bold">Simpan Tenggat Baru</button>
                                            </form>
                                        </div>
                                    @elseif($proposal->status === 'Hasil Revisi')
                                        {{-- F2 (keputusan user 1 Des 2026): revisi
                                             pengaju dikembalikan ke reviewer yang
                                             sama untuk dinilai ulang. Form ini
                                             terlihat langsung (bukan di balik
                                             toggle) karena inilah aksi valid
                                             untuk baris Hasil Revisi — form
                                             plotting di bawah tidak menerima
                                             status ini. --}}
                                        <div id="form-{{ $proposal->id }}" class="border-top pt-2 mt-2">
                                            <form action="{{ route('proposal.kembalikanKeReviewer', $proposal->id) }}"
                                                  method="POST" class="reviewer-form">
                                                @csrf
                                                <div class="small fw-bold text-muted">Kembalikan ke Reviewer</div>
                                                <div class="small text-muted">Revisi pengaju dinilai ulang oleh reviewer yang sama (putaran {{ ((int) $proposal->putaran_review) + 1 }}). Review putaran sebelumnya tetap tersimpan sebagai riwayat.</div>
                                                @forelse($proposal->reviewers as $rev)
                                                    <div class="small text-dark"><i class="bi bi-person-check-fill me-2 text-primary"></i>{{ $rev->name }}</div>
                                                @empty
                                                    <div class="small text-muted">Belum ada reviewer ditugaskan.</div>
                                                @endforelse
                                                <div class="deadline-group">
                                                    <label>Tenggat Penilaian Baru</label>
                                                    {{-- Nilai awal: tenggat lama bila masih di
                                                         masa depan, kalau tidak +2 minggu —
                                                         tenggat lama yang sudah lewat tidak
                                                         boleh jadi nilai awal (min browser =
                                                         sekarang, submit akan ditolak). --}}
                                                    <input type="datetime-local" name="review_deadline" class="form-control form-control-sm @error('review_deadline') is-invalid @enderror"
                                                           value="{{ old('review_deadline', ($dbDeadline && $dbDeadline->isFuture()) ? $dbDeadline->format('Y-m-d\TH:i') : now()->addWeeks(2)->format('Y-m-d\TH:i')) }}" min="{{ now()->format('Y-m-d\TH:i') }}" max="{{ $batasTenggatMaks }}" required>
                                                    @error('review_deadline')
                                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm w-100 shadow-sm fw-bold">Kembalikan ke Reviewer</button>
                                            </form>
                                        </div>
                                    @else
                                    <form id="form-{{ $proposal->id }}" action="{{ route('proposal.assignReviewer', $proposal->id) }}"
                                          method="POST" class="reviewer-form {{ $isAssigned ? 'd-none border-top pt-2 mt-2' : '' }}">
                                        @csrf
                                        {{-- <select> native (F2 uji manual 29 Nov 2026): pola yang
                                             sama dengan plotting.blade.php (D2, d65e03b) — opsi
                                             dirender server dari $kandidat, bisa dipilih
                                             dengan klik MAUPUN keyboard tanpa bergantung
                                             pada JS halaman. Sebelumnya di sini textbox +
                                             autocomplete fetch (input hidden reviewer_1/2 +
                                             kotak saran) — kontrol yang berbeda dari
                                             plotting tanpa alasan kode: keduanya POST ke
                                             assignReviewer yang sama. Nilai yang dikirim
                                             tetap ID reviewer, validasi server tidak
                                             berubah. --}}
                                        <div>
                                            <label class="small fw-bold text-muted">Reviewer 1</label>
                                            <select name="reviewer_1" class="form-select form-select-sm @error('reviewer_1') is-invalid @enderror" required>
                                                <option value="">— Pilih reviewer —</option>
                                                @foreach (($kandidat[$proposal->id] ?? collect()) as $k)
                                                    <option value="{{ $k['user']->id }}" @selected((string) old('reviewer_1', $proposal->reviewers->get(0)?->id) === (string) $k['user']->id)>{{ $k['user']->name }} (ID {{ $k['user']->id }})@if ($k['skor'] > 0) — Skor {{ $k['skor'] }} ({{ implode(', ', $k['alasan']) }})@endif</option>
                                                @endforeach
                                            </select>
                                            @error('reviewer_1')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div>
                                            <label class="small fw-bold text-muted">Reviewer 2</label>
                                            {{-- <select> native, alasan sama seperti Reviewer 1 (F2). --}}
                                            <select name="reviewer_2" class="form-select form-select-sm @error('reviewer_2') is-invalid @enderror" required>
                                                <option value="">— Pilih reviewer —</option>
                                                @foreach (($kandidat[$proposal->id] ?? collect()) as $k)
                                                    <option value="{{ $k['user']->id }}" @selected((string) old('reviewer_2', $proposal->reviewers->get(1)?->id) === (string) $k['user']->id)>{{ $k['user']->name }} (ID {{ $k['user']->id }})@if ($k['skor'] > 0) — Skor {{ $k['skor'] }} ({{ implode(', ', $k['alasan']) }})@endif</option>
                                                @endforeach
                                            </select>
                                            @error('reviewer_2')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="deadline-group">
                                            <label>Tenggat Penilaian</label>
                                            <input type="datetime-local" name="review_deadline" class="form-control form-control-sm @error('review_deadline') is-invalid @enderror"
                                                   value="{{ old('review_deadline', $dbDeadline ? $dbDeadline->format('Y-m-d\TH:i') : '') }}" min="{{ now()->format('Y-m-d\TH:i') }}" max="{{ $batasTenggatMaks }}" required>
                                            @error('review_deadline')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm w-100 shadow-sm fw-bold">Simpan</button>
                                    </form>
                                    @endif
                                @else
                                    {{-- Info untuk Reviewer --}}
                                    <span class="status-badge {{ $hasReviewed ? 'bg-finish' : 'bg-ongoing' }}">
                                        {{ $hasReviewed ? 'Sudah Dinilai' : 'Menunggu Penilaian' }}
                                    </span>
                                    <div class="mt-2 small text-muted">
                                        <i class="bi bi-info-circle me-1"></i> Status Proposal: <strong>{{ $proposal->labelStatus() }}</strong>
                                    </div>
                                @endif
                            </td>

                            {{-- COLUMN 2: PENGUSUL
                                 G2 (Batch 2, anonimitas pengusul dari
                                 reviewer — WAJIB per konfirmasi LPPM
                                 8 Des 2026): reviewer hanya melihat
                                 label netral "Pengusul". Fakultas
                                 pengusul (atribut pengguna, bukan
                                 atribut proposal) ikut disembunyikan. --}}
                            <td>
                                <div class="fw-bold text-dark" style="font-size: 14px;">{{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $proposal->nama_ketua }}</div>
                                @if(! $proposal->sembunyikanPengusulDari(auth()->user()))
                                    <div class="text-muted" style="font-size: 12px;">
                                        <i class="bi bi-building me-1"></i>{{ $proposal->user->fakultas ?? 'Fakultas' }}
                                    </div>
                                @endif
                            </td>

                            {{-- COLUMN 3: JUDUL & FILE --}}
                            <td>
                                <div class="fw-semibold text-dark mb-2" style="line-height: 1.4; font-size: 13px;">{{ $proposal->judul }}</div>
                                {{-- L3 (uji manual #21): label dipersingkat
                                     ("Unduh"/"Preview" — kolomnya "Judul &
                                     Dokumen", arti tetap jelas; teks utuh
                                     di title) supaya kedua tombol muat
                                     sebaris di kolom 150px. --}}
                                <a href="{{ route('proposal.download', $proposal->id) }}" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px;" title="Unduh Proposal">
                                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Unduh
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px;" title="Preview Proposal" data-preview-url="{{ route('proposal.preview', $proposal->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($proposal->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}" data-preview-title="{{ $proposal->judul }}" data-download-url="{{ route('proposal.download', $proposal->id) }}">
                                    <i class="bi bi-eye me-1"></i> Preview
                                </button>
                            </td>

                            {{-- COLUMN 4: DEADLINE --}}
                            <td class="text-center">
                                @if($dbDeadline)
                                    <div class="deadline-wrapper {{ $isOverdue ? 'deadline-overdue' : ($isUrgent ? 'deadline-urgent' : '') }}">
                                        <div class="fw-bold text-dark" style="font-size: 13px;">
                                            {{ $dbDeadline->translatedFormat('d M Y') }}
                                        </div>
                                        <div class="text-muted small mb-1">
                                            {{ $dbDeadline->format('H:i') }} WIB
                                        </div>
                                        @if($hasReviewed)
                                            {{-- Sudah dinilai: tenggat tidak relevan lagi,
                                                 jangan tampilkan WAKTU HABIS (16 Des 2026). --}}
                                            <span class="badge bg-success w-100" style="font-size: 9px;">SELESAI DINILAI</span>
                                        @elseif($isOverdue)
                                            <span class="badge bg-danger w-100" style="font-size: 9px;">WAKTU HABIS</span>
                                        @else
                                            @php
                                                $diffText = now()->diffForHumans($dbDeadline, true);
                                                $diffText = str_replace(
                                                    [' seconds', ' second', ' minutes', ' minute', ' hours', ' hour', ' days', ' day', ' weeks', ' week', ' months', ' month', ' years', ' year'],
                                                    [' detik',   ' detik',  ' menit',   ' menit',  ' jam',   ' jam',  ' hari', ' hari',' minggu',' minggu',' bulan',  ' bulan', ' tahun',' tahun'],
                                                    $diffText
                                                );
                                            @endphp
                                            <span class="badge bg-success w-100" style="font-size: 9px;">
                                                Tenggat {{ $diffText }} lagi
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small italic">Belum diset</span>
                                @endif
                            </td>

                            {{-- COLUMN 5: AKSI --}}
                            <td class="text-center">
                                @if(auth()->user()->role === 'reviewer')
                                    @if($hasReviewed)
                                        {{-- ✅ sudah memberi nilai => tidak bisa menilai file yang sama --}}
                                        <button type="button" class="btn btn-action btn-outline-success w-100" disabled title="Sudah dinilai, menunggu reviewer lain">
                                            <i class="bi bi-check-circle-fill me-1"></i> Selesai
                                        </button>
                                        <div class="text-muted small mt-1">Menunggu reviewer lain</div>
                                    @else
                                        <a href="{{ route('reviewer.isi-review', $proposal->id) }}"
                                           class="btn btn-action btn-primary shadow-sm w-100">
                                            <i class="bi bi-pencil-square me-1"></i>
                                            Beri Nilai
                                        </a>
                                    @endif
                                @else
                                    <a href="{{ route('proposal.tinjau', $proposal->id) }}" class="btn btn-action btn-light border w-100">
                                        <i class="bi bi-search me-1"></i> Tinjau
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-5 text-muted">Data proposal tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
