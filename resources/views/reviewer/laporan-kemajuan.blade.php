@extends('layouts.app')

@section('title', Auth::user()->role === 'pengaju' ? 'Unggah Laporan Kemajuan Final' : 'Laporan Kemajuan')

@section('content')
<style>
    body { background-color: #f0fdf4; } /* Tema Hijau YARSI */

    .main-card {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        border: none;
    }

    .form-section {
        background: #fcfdfd;
        border-radius: 15px;
        border: 1px solid #eef2f3;
        padding: 25px;
    }

    /* Card khusus Admin untuk Upload Template */
    .admin-setting-card {
        background-color: #fff9db;
        border: 1px solid #ffe066;
        border-radius: 15px;
    }

    .table thead th {
        background-color: #28a745;
        color: white;
        border: none;
        font-size: 13px;
        font-weight: 600;
        padding: 15px;
        text-align: center;
    }

    /* TABEL (revisi uji ke-3): TANPA table-layout: fixed — kolom
       menyesuaikan isi (lebar minimum di <th>). Lebar konten
       efektif ~930px (viewport 1341 - sidebar 220 - padding
       konten & .main-card). Tombol UNDUH & PREVIEW di kolom Berkas
       ditumpuk vertikal memenuhi lebar kolom supaya tidak meluber
       menumpuk tombol Aksi di sebelahnya. */
    .table-responsive .table {
        width: 100%;
    }
    .table td .berkas-laporan {
        display: flex;
        flex-direction: column;
        gap: 6px;
        align-items: stretch;
    }
    .table td .berkas-laporan .btn-laporan {
        width: 100%;
        justify-content: center;
        white-space: normal;
        text-align: center;
        line-height: 1.35;
    }

    .table tbody td {
        padding: 15px;
        vertical-align: middle;
        font-size: 13px;
    }

    .btn-laporan {
        background-color: #e3f2fd;
        color: #1565c0;
        font-weight: 700;
        font-size: 11px;
        border-radius: 8px;
        padding: 8px 10px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: 0.3s;
        border: none;
        text-decoration: none;
    }

    .btn-laporan:hover {
        background-color: #bbdefb;
        color: #0d47a1;
        transform: translateY(-2px);
    }

    .badge-empty {
        background-color: #f8f9fa;
        color: #adb5bd;
        border: 1px dashed #dee2e6;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 11px;
    }

    .action-btn {
        width: 38px;
        height: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        transition: 0.3s;
    }

/* =========================================
   TEMA E-HIBAH - LAPORAN KEMAJUAN
   RESPONSIVE DESKTOP, TABLET, DAN MOBILE
========================================= */

/* Kontainer utama */
.main-card {
    border: 1px solid #e5eee8;
    box-shadow: 0 8px 25px rgba(20, 83, 45, 0.07);
}

/* Judul halaman */
.main-card h4,
.main-card h5 {
    color: #176b3a;
}

.main-card .text-muted {
    line-height: 1.6;
}

/* Header halaman */
.main-card > .d-flex.justify-content-between.align-items-center {
    flex-wrap: wrap;
    gap: 15px;
}

/* Pengaturan template admin */
.admin-setting-card {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
}

.admin-setting-card h6 {
    color: #176b3a !important;
}

.admin-setting-card .form-control {
    min-height: 38px;
    border-radius: 8px;
}

/* Form unggah */
.form-section {
    background: #f8fcf9;
    border: 1px solid #dcefe2;
}

.form-section h5 {
    color: #176b3a !important;
}

.form-section .form-control,
.form-section .form-select {
    border: 1px solid #d5e5da;
    border-radius: 9px;
    min-height: 42px;
}

.form-section .form-control:focus,
.form-section .form-select:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.12);
}

/* Tombol */
.btn-success {
    background-color: #198754;
    border-color: #198754;
}

.btn-success:hover {
    background-color: #146c43;
    border-color: #146c43;
}

.btn-outline-success {
    color: #198754;
    border-color: #198754;
}

.btn-outline-success:hover {
    background: #198754;
    color: #fff;
}

.action-btn {
    flex-shrink: 0;
    text-decoration: none;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
}

/* Judul data dan pencarian */
.search-wrapper {
    width: 250px;
    max-width: 100%;
}

.search-wrapper form,
.search-wrapper input {
    width: 100%;
}

.search-wrapper .form-control {
    border: 1px solid #d5e5da;
    min-height: 36px;
}

.search-wrapper .form-control:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.15rem rgba(40, 167, 69, 0.12);
}

/* Tabel */
.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 12px;
}

.table-responsive .table {
    width: 100%;
    min-width: 900px;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
}

.table thead th {
    background: #198754;
    color: #fff;
    white-space: nowrap;
    vertical-align: middle;
    border-bottom: none;
}

.table tbody td {
    border-bottom: 1px solid #edf2ee;
}

.table tbody tr:hover {
    background-color: #f3fbf5;
}

.table tbody tr:last-child td {
    border-bottom: none;
}

/* Kolom judul proposal */
.table tbody td:nth-child(2) {
    min-width: 180px;
    overflow-wrap: anywhere;
}

/* Berkas laporan */
.table td .berkas-laporan {
    min-width: 125px;
}

.table td .berkas-laporan .btn-laporan {
    min-width: 0;
    font-size: 11px;
}

/* Badge status */
.table .badge {
    padding: 7px 10px;
    border-radius: 7px;
    font-weight: 600;
    white-space: nowrap;
}

/* Tombol verifikasi dan hapus */
.table td form button {
    white-space: nowrap;
}

/* Scrollbar tabel */
.table-responsive::-webkit-scrollbar {
    height: 7px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #edf5ef;
    border-radius: 10px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #86b99a;
    border-radius: 10px;
}

/* Navigasi bawah */
.main-card > .d-flex.justify-content-between.mt-5 {
    flex-wrap: wrap;
    gap: 10px;
}

/* =========================================
   TABLET
========================================= */
@media (max-width: 991.98px) {
    .main-card {
        padding: 24px;
    }

    .form-section {
        padding: 20px;
    }

    .table-responsive .table {
        min-width: 850px;
    }
}

/* =========================================
   MOBILE
========================================= */
@media (max-width: 767.98px) {
    .container.py-4 {
        padding: 12px !important;
    }

    .main-card {
        padding: 16px;
        border-radius: 14px;
    }

    .main-card > .d-flex.justify-content-between.align-items-center {
        align-items: flex-start !important;
        margin-bottom: 20px !important;
    }

    .main-card h4 {
        font-size: 19px;
        line-height: 1.4;
    }

    .main-card h5 {
        font-size: 16px;
    }

    .main-card > .d-flex > .text-end {
        text-align: left !important;
    }

    .form-section {
        padding: 15px;
        border-radius: 12px;
    }

    .form-section > .d-flex.justify-content-between.align-items-center {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 14px;
    }

    .form-section > .d-flex > div {
        width: 100%;
    }

    .form-section .btn {
        max-width: 100%;
        white-space: normal;
    }

    .admin-setting-card {
        padding: 16px !important;
        margin-bottom: 25px !important;
    }

    .admin-setting-card .row > div {
        width: 100%;
    }

    .admin-setting-card button {
        width: 100%;
    }

    /* Judul tabel dan kolom pencarian */
    .main-card > .d-flex.justify-content-between.align-items-center.mb-3 {
        flex-direction: column;
        align-items: stretch !important;
        gap: 12px;
    }

    .search-wrapper {
        width: 100%;
    }

    .search-wrapper input {
        width: 100% !important;
        min-height: 40px;
    }

    /* Tabel tetap terbaca dengan scroll horizontal */
    .table-responsive .table {
        min-width: 850px;
        font-size: 12px;
    }

    .table thead th,
    .table tbody td {
        padding: 10px;
    }

    .table td .berkas-laporan .btn-laporan {
        font-size: 10px;
        padding: 7px;
    }

    .action-btn {
        width: 34px;
        height: 34px;
    }

    .main-card > .d-flex.justify-content-between.mt-5 {
        margin-top: 25px !important;
    }

    .main-card > .d-flex.justify-content-between.mt-5 .btn {
        flex: 1;
        text-align: center;
        font-size: 12px;
    }
}

/* =========================================
   HP KECIL
========================================= */
@media (max-width: 400px) {
    .main-card {
        padding: 12px;
    }

    .main-card h4 {
        font-size: 17px;
    }

    .form-section {
        padding: 12px;
    }

    .admin-setting-card {
        padding: 12px !important;
    }

    #submitBtn {
        width: 100%;
        padding-left: 12px !important;
        padding-right: 12px !important;
    }
}

/* KEMBALIKAN STYLE TABEL SEPERTI HALAMAN SEBELUMNYA */
.table-responsive .table {
    width: 100%;
    min-width: 900px;
    margin-bottom: 0;
    border-collapse: collapse;
    background: #fff;
}

.table thead th {
    background-color: #f8f9fa !important;
    color: #343a40 !important;
    font-size: 13px;
    font-weight: 600;
    padding: 13px 15px;
    text-align: center;
    border-bottom: 1px solid #dee2e6;
    white-space: nowrap;
}

.table tbody td {
    padding: 13px 15px;
    vertical-align: middle;
    font-size: 13px;
    color: #495057;
    border-bottom: 1px solid #edf0f2;
}

.table tbody tr:hover {
    background-color: #f8fbf9;
}

.table tbody tr:last-child td {
    border-bottom: none;
}

/* Responsif tanpa mengubah bentuk tabel */
.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 10px;
}

@media (max-width: 767.98px) {
    .table-responsive .table {
        min-width: 850px;
    }
}

</style>

<div class="container py-4">
    <div class="main-card">
        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-extrabold text-dark mb-1">
                    {{-- Minor B (uji #11): judul "Unggah..." hanya
                         untuk pengaju yang memang mengunggah; admin
                         memantau, peran lain (lppm/verifikator/dekan/
                         reviewer/kepala LPPM) hanya meninjau. --}}
                    {{ Auth::user()->role === 'pengaju' ? 'Unggah Laporan Kemajuan' : (Auth::user()->role === 'admin' ? 'Monitoring Laporan Kemajuan' : 'Laporan Kemajuan') }}
                </h4>
                <p class="text-muted small">Kelola dan tinjau progres pelaksanaan penelitian/pengabdian.</p>
            </div>
            <div class="text-end">
                <div class="text-success small fw-bold">
                    <i class="bi bi-calendar-check me-1"></i> {{ now()->translatedFormat('d F Y') }}
                </div>
            </div>
        </div>

        {{-- ALERT MESSAGES --}}
        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            </div>
        @endif

        {{-- ✅ BAGIAN ADMIN: UPLOAD TEMPLATE --}}
        @if(Auth::user()->role === 'admin')
        <div class="admin-setting-card p-4 mb-5 shadow-sm">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-gear-fill me-2"></i>Pengaturan Template Laporan (Admin)</h6>
            <form action="{{ route('admin.template.upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="jenis" value="laporan_kemajuan">
                <div class="row align-items-end">
                    <div class="col-md-6 mb-2">
                        <label class="small fw-bold text-muted">File Template Baru (.docx / .pdf)</label>
                        <input type="file" name="file_template" class="form-control form-control-sm" required style="border-radius: 8px;">
                    </div>
                    <div class="col-md-3 mb-2">
                        <button type="submit" class="btn btn-sm btn-warning w-100 fw-bold shadow-sm" style="border-radius: 8px; height: 38px;">
                            <i class="bi bi-cloud-upload me-1"></i> Perbarui Template
                        </button>
                    </div>
                </div>
            </form>
        </div>
        @endif

        {{-- FORM UNGGAH — tampil bila user bisa mengunggah sama
             sekali (pemilik atau anggota Diterima dari setidaknya
             satu proposal, apa pun statusnya), apa pun perannya —
             kepemilikan, bukan peran, yang menentukan (temuan uji
             manual #18: proposal milik reviewer3 tidak bisa diurus
             laporannya). Bila belum ada proposal yang Disetujui
             pendanaannya, form menampilkan pesan empty state yang
             jujur di dalamnya (temuan 3, 29 Nov 2026) — karena itu
             visibilitas form TIDAK boleh dikunci pada $myProposals
             yang tidak kosong (regresi 72e17cf: pesan itu hidup di
             dalam form sehingga tidak pernah tampil). Peran pemantau
             tanpa proposal dan admin tidak melihat form ini dan
             memantau lewat tabel di bawah. --}}
        @if($canUpload ?? false)
        <div class="form-section mb-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold text-dark mb-0">Submit Laporan kemajuan</h5>

                {{-- Tautan template laporan kemajuan per kategori
                     (8 Des 2026): tampil sesuai kategori proposal
                     terpilih — penelitian -> Template Laporan Kemajuan
                     Penelitian, pkm -> Template Laporan Kemajuan PkM;
                     bila template kategori belum diunggah, pakai
                     template generik 'laporan_kemajuan' sebagai
                     fallback; bila tidak ada sama sekali, tampil pesan
                     belum tersedia. Nama tampil pendek, bukan nama
                     file. Visibilitas awal dihitung server (benar
                     sebelum JS jalan); JS aturTautanTemplateKemajuan
                     memegangnya saat proposal berubah. Tautan hanya
                     dirender bila template jenis itu sudah diunggah. --}}
                @php
                    $templateKemajuanPenelitian = $template_kemajuan_penelitian ?? null;
                    $templateKemajuanPkm = $template_kemajuan_pkm ?? null;
                    $templateKemajuanUmum = $template_kemajuan ?? null;
                    $adaTemplateKemajuanPenelitian = $templateKemajuanPenelitian && $templateKemajuanPenelitian->file_path;
                    $adaTemplateKemajuanPkm = $templateKemajuanPkm && $templateKemajuanPkm->file_path;
                    $adaTemplateKemajuanUmum = $templateKemajuanUmum && $templateKemajuanUmum->file_path;
                    // Track proposal terpilih (old input setelah
                    // validasi gagal).
                    $trackKemajuanTerpilih = null;
                    if (old('proposal_id')) {
                        $proposalKemajuanTerpilih = ($myProposals ?? collect())->firstWhere('id', (int) old('proposal_id'));
                        $trackKemajuanTerpilih = $proposalKemajuanTerpilih ? \App\Models\Setting::trackDariKategori($proposalKemajuanTerpilih->skema?->kategori ?? '') : null;
                    }
                    // Blok mana yang tampil di awal: kategori terpilih
                    // bila ada, kalau tidak fallback generik; bila
                    // belum ada proposal dipilih, tampilkan kedua blok
                    // kategori yang ada (supaya pengaju bisa mengunduh
                    // template dulu sebelum memilih proposal); generik
                    // hanya tampil bila kedua blok kategori tidak ada.
                    if ($trackKemajuanTerpilih === 'penelitian') {
                        $tampilKemajuanPenelitian = $adaTemplateKemajuanPenelitian;
                        $tampilKemajuanPkm = false;
                        $tampilKemajuanUmum = ! $adaTemplateKemajuanPenelitian && $adaTemplateKemajuanUmum;
                    } elseif ($trackKemajuanTerpilih === 'pkm') {
                        $tampilKemajuanPenelitian = false;
                        $tampilKemajuanPkm = $adaTemplateKemajuanPkm;
                        $tampilKemajuanUmum = ! $adaTemplateKemajuanPkm && $adaTemplateKemajuanUmum;
                    } else {
                        $tampilKemajuanPenelitian = $adaTemplateKemajuanPenelitian;
                        $tampilKemajuanPkm = $adaTemplateKemajuanPkm;
                        $tampilKemajuanUmum = ! $adaTemplateKemajuanPenelitian && ! $adaTemplateKemajuanPkm && $adaTemplateKemajuanUmum;
                    }
                    $tampilKemajuanBelumTersedia = ! ($tampilKemajuanPenelitian || $tampilKemajuanPkm || $tampilKemajuanUmum);
                @endphp
                {{-- Tombol Unduh + Preview di tiap blok template dibungkus
                     flex gap-2 (rapikan tampilan 8 Des 2026): tanpa jarak,
                     keduanya menempel saat membungkus di layar sempit. --}}
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    @if($adaTemplateKemajuanPenelitian)
                        <span id="tautanTemplateKemajuanPenelitian"{!! $tampilKemajuanPenelitian ? '' : ' class="d-none"' !!}>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <a href="{{ route('template.download', $templateKemajuanPenelitian->id) }}"
                                class="btn btn-sm btn-outline-success border-2 fw-bold px-3"
                                style="border-radius: 8px;"
                                download="{{ $templateKemajuanPenelitian->nama_template }}">
                                <i class="bi bi-file-earmark-arrow-down-fill me-1"></i>
                                Template Laporan Kemajuan Penelitian
                                </a>
                                <button type="button"
                                class="btn btn-sm btn-outline-success border-2 fw-bold px-3"
                                style="border-radius: 8px;"
                                data-preview-url="{{ route('template.preview', $templateKemajuanPenelitian->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($templateKemajuanPenelitian->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                                data-preview-title="{{ $templateKemajuanPenelitian->nama_template }}"
                                data-download-url="{{ route('template.download', $templateKemajuanPenelitian->id) }}">
                                <i class="bi bi-eye me-1"></i>
                                Preview Template
                                </button>
                            </div>
                        </span>
                    @endif
                    @if($adaTemplateKemajuanPkm)
                        <span id="tautanTemplateKemajuanPkm"{!! $tampilKemajuanPkm ? '' : ' class="d-none"' !!}>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <a href="{{ route('template.download', $templateKemajuanPkm->id) }}"
                                class="btn btn-sm btn-outline-success border-2 fw-bold px-3"
                                style="border-radius: 8px;"
                                download="{{ $templateKemajuanPkm->nama_template }}">
                                <i class="bi bi-file-earmark-arrow-down-fill me-1"></i>
                                Template Laporan Kemajuan PkM
                                </a>
                                <button type="button"
                                class="btn btn-sm btn-outline-success border-2 fw-bold px-3"
                                style="border-radius: 8px;"
                                data-preview-url="{{ route('template.preview', $templateKemajuanPkm->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($templateKemajuanPkm->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                                data-preview-title="{{ $templateKemajuanPkm->nama_template }}"
                                data-download-url="{{ route('template.download', $templateKemajuanPkm->id) }}">
                                <i class="bi bi-eye me-1"></i>
                                Preview Template
                                </button>
                            </div>
                        </span>
                    @endif
                    @if($adaTemplateKemajuanUmum)
                        <span id="tautanTemplateKemajuanUmum"{!! $tampilKemajuanUmum ? '' : ' class="d-none"' !!}>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <a href="{{ route('template.download', $templateKemajuanUmum->id) }}"
                                class="btn btn-sm btn-outline-success border-2 fw-bold px-3"
                                style="border-radius: 8px;"
                                download="{{ $templateKemajuanUmum->nama_template }}">
                                <i class="bi bi-file-earmark-arrow-down-fill me-1"></i>
                                Template Laporan Kemajuan
                                </a>
                                <button type="button"
                                class="btn btn-sm btn-outline-success border-2 fw-bold px-3"
                                style="border-radius: 8px;"
                                data-preview-url="{{ route('template.preview', $templateKemajuanUmum->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($templateKemajuanUmum->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                                data-preview-title="{{ $templateKemajuanUmum->nama_template }}"
                                data-download-url="{{ route('template.download', $templateKemajuanUmum->id) }}">
                                <i class="bi bi-eye me-1"></i>
                                Preview Template
                                </button>
                            </div>
                        </span>
                    @endif
                    <span id="templateKemajuanBelumTersedia" class="text-muted small fst-italic{{ $tampilKemajuanBelumTersedia ? '' : ' d-none' }}">
                        <i class="bi bi-info-circle me-1"></i> Template belum tersedia.
                    </span>
                </div>
            </div>

            <form action="{{ route('laporan.kemajuan.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
                @csrf
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold small text-muted">Pilih Judul Proposal</label>
                    <select name="proposal_id" class="form-select @error('proposal_id') is-invalid @enderror" required style="border-radius: 10px; padding: 10px;">
                        <option value="">-- Pilih Proposal --</option>

                        {{-- Hanya proposal yang sudah Disetujui pendanaannya
                             (status_pendanaan, dari $myProposals); sebelumnya
                             memakai $proposals sehingga Draft dan Lolos
                             Administrasi ikut tercantum. --}}
                        @foreach (($myProposals ?? collect()) as $proposal)
                            <option value="{{ $proposal->id }}" data-track="{{ \App\Models\Setting::trackDariKategori($proposal->skema?->kategori ?? '') }}" {{ old('proposal_id') == $proposal->id ? 'selected' : '' }}>
                                {{ $proposal->judul }}
                            </option>
                        @endforeach
                    </select>
                    @if (($myProposals ?? collect())->isEmpty())
                        <small class="text-muted">Belum ada proposal yang disetujui pendanaannya.</small>
                    @endif

                    @error('proposal_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                     <label class="form-label fw-bold small text-muted">Berkas Laporan (PDF/DOCX)</label>
                        <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".pdf,.doc,.docx" required style="border-radius: 10px; padding: 10px;">
                    </div>
                    <div class="col-12 mb-4">
                        <label class="form-label fw-bold small text-muted">Catatan Kemajuan <span class="text-danger">*</span></label>
                        <textarea name="keterangan" class="form-control @error('keterangan') is-invalid @enderror" rows="3" required minlength="20" placeholder="Tuliskan progres pelaksanaan minimal 20 karakter. Contoh: Progres sudah 50%, pengumpulan data selesai..." style="border-radius: 10px;">{{ old('keterangan') }}</textarea>
                        <small class="text-muted">Wajib diisi, minimal 20 karakter.</small>
                        @error('keterangan')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <button type="submit" class="btn btn-success px-5 fw-bold shadow-sm" style="border-radius: 10px; height: 45px;" id="submitBtn">
                    <span class="spinner-border spinner-border-sm d-none" id="btnSpinner"></span>
                    <span id="btnText"><i class="bi bi-cloud-arrow-up-fill me-2"></i>Unggah Laporan</span>
                </button>
            </form>
        </div>
        @endif

        {{-- TABEL RIWAYAT --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-dark mb-0">Data Laporan Kemajuan</h5>
            <div class="search-wrapper">
                <form action="{{ route('laporan.kemajuan.index') }}" method="GET">
                    <input type="text" name="search" class="form-control form-control-sm shadow-sm" placeholder="Cari judul..." value="{{ request('search') }}" style="border-radius: 8px; width: 250px;">
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th style="width: 36px; border-top-left-radius: 15px;">No</th>
                        <th class="text-start" style="min-width: 180px;">Judul & Pengusul</th>
                        <th style="min-width: 100px;">Reviewer</th>
                        <th style="min-width: 110px;">Status Pendanaan</th>
                        <th style="min-width: 170px;">Berkas Laporan</th>
                        <th style="min-width: 120px;">Status Verifikasi</th>
                        <th style="min-width: 100px; border-top-right-radius: 15px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($proposals as $index => $proposal)
                        <tr>
                            <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>
                            <td>
                                <div class="fw-bold text-dark mb-1">{{ Str::limit($proposal->judul, 70) }}</div>
                                <div class="text-primary small">
                                    {{-- G2 (Batch 2, anonimitas pengusul dari
                                         reviewer — WAJIB per konfirmasi LPPM
                                         8 Des 2026): reviewer hanya melihat
                                         label netral "Pengusul", kecuali
                                         untuk proposal miliknya sendiri. --}}
                                    <i class="bi bi-person-circle me-1"></i> {{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : ($proposal->user->name ?? '-') }}
                                </div>
                            </td>
                            <td class="text-center small">
                                {{-- Relasi di model adalah reviewers() (many-to-many);
                                     $proposal->reviewer (tunggal) tidak ada sehingga
                                     kolom ini selalu "Belum Ditentukan" (bug #10),
                                     padahal reviewer sudah di-plotting.
                                     Batch 1b: identitas reviewer hanya untuk
                                     LPPM/admin; peran lain — termasuk sesama
                                     reviewer — hanya label netral. --}}
                                @if ($proposal->reviewers->isNotEmpty())
                                    {{ in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true) ? $proposal->reviewers->pluck('name')->join(', ') : 'Reviewer' }}
                                @else
                                    Belum Ditentukan
                                @endif
                            </td>
                            <td class="text-center small">
                                {{-- Status keputusan pendanaan (bukan status alur):
                                     supaya terlihat di tabel proposal mana yang
                                     sudah Disetujui pendanaannya — dan kenapa form
                                     unggah di atas kosong bila belum ada (bug #10).
                                     Proposal yang baru lolos review masih 'Proses'
                                     sampai ada keputusan pendanaan. --}}
                                @php($sp = $proposal->status_pendanaan ?? 'Proses')
                                <span class="badge {{ $sp === 'Disetujui' ? 'bg-success' : ($sp === 'Ditolak' ? 'bg-danger' : ($sp === 'Direvisi' ? 'bg-warning text-dark' : 'bg-light text-dark border')) }}">{{ \App\Models\Proposal::labelStatusDari($sp) }}</span>
                            </td>
                            <td class="text-center">
                                @if($proposal->file_laporan)
                                    <div class="berkas-laporan">
                                        <a href="{{ route('laporan.kemajuan.download', $proposal->id) }}" class="btn-laporan shadow-sm">
                                            <i class="bi bi-file-earmark-check-fill fs-6"></i>
                                            <span>UNDUH LAPORAN</span>
                                        </a>
                                        <button type="button" class="btn-laporan shadow-sm" data-preview-url="{{ route('laporan.kemajuan.preview', $proposal->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($proposal->file_laporan ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}" data-preview-title="Laporan Kemajuan - {{ $proposal->judul }}" data-download-url="{{ route('laporan.kemajuan.download', $proposal->id) }}">
                                            <i class="bi bi-eye fs-6"></i>
                                            <span>PREVIEW LAPORAN</span>
                                        </button>
                                    </div>
                                    {{-- "Diperbarui" = tanggal berkas laporan
                                         KEMAJUAN itu sendiri (dari storage, dikirim
                                         controller sebagai $kemajuanDiperbarui) —
                                         BUKAN updated_at proposal: kolom itu ikut
                                         berubah saat proposal disentuh (uji regresi
                                         29 Nov 2026; pola yang sama dengan tabel
                                         laporan akhir). --}}
                                    @if(! empty($kemajuanDiperbarui[$proposal->id] ?? null))
                                        <div class="mt-1 text-muted" style="font-size: 10px;">
                                            Diperbarui: {{ $kemajuanDiperbarui[$proposal->id]->format('d/m/Y') }}
                                        </div>
                                    @endif
                                    {{-- Riwayat versi berkas lama (butir 3): tombol
                                         unduh per versi, tunduk pada aturan akses
                                         yang sama dengan berkas aktif. --}}
                                    @if(($versiPerProposal[$proposal->id] ?? collect())->isNotEmpty())
                                        <div class="mt-2 text-start" style="font-size: 11px;">
                                            <div class="fw-bold text-muted mb-1">Riwayat versi:</div>
                                            @foreach($versiPerProposal[$proposal->id] as $v)
                                                <div>
                                                    {{-- F8 (uji manual 29 Nov 2026): "Versi N"
                                                         sebelumnya hanya tautan unduh tanpa
                                                         pratinjau — kini membuka berkas versi
                                                         lama di modal preview bersama (tombol
                                                         Download di footer modal tetap
                                                         mengunduhnya; berkas docx langsung
                                                         diunduh, sama seperti tombol preview
                                                         laporan aktif). --}}
                                                    <button type="button" class="btn btn-link p-0 align-baseline text-decoration-none" style="font-size: 11px;" data-preview-url="{{ route('laporan.versi.preview', $v) }}" data-previewable="{{ in_array(strtolower(pathinfo($v->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}" data-preview-title="Laporan Kemajuan Versi {{ $v->nomor_versi }} - {{ $proposal->judul }}" data-download-url="{{ route('laporan.versi.download', $v) }}">Versi {{ $v->nomor_versi }}</button>
                                                    <span class="text-muted">({{ \Carbon\Carbon::parse($v->created_at)->format('d/m/Y') }})</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                @else
                                    <span class="badge-empty">
                                        <i class="bi bi-info-circle me-1"></i> Belum Ada Berkas
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                {{-- Status verifikasi laporan kemajuan (butir 4):
                                     Menunggu Verifikasi / Terverifikasi / Revisi. --}}
                                @if($proposal->file_laporan)
                                    @php($stKemajuan = $proposal->status_laporan_kemajuan ?? 'Menunggu Verifikasi')
                                    <span class="badge {{ $stKemajuan === 'Terverifikasi' ? 'bg-success' : ($stKemajuan === 'Revisi' ? 'bg-warning text-dark' : 'bg-light text-dark border') }}">{{ $stKemajuan }}</span>
                                @elseif(in_array(Auth::user()->role, ['lppm', 'admin', 'kepala_lppm'], true) && \App\Helpers\TenggatLaporan::terlambat($proposal, 'kemajuan'))
                                    {{-- Terlambat (17 Des 2026): tenggat terlewat, berkas belum masuk. --}}
                                    <span class="badge bg-danger">Terlambat</span>
                                    <div class="text-danger small mt-1">Tenggat {{ \App\Helpers\TenggatLaporan::tenggatEfektif($proposal, 'kemajuan')?->locale('id')->translatedFormat('d F Y') }}</div>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">
                                    <a href="{{ route('proposal.tinjau', $proposal->id) }}"
                                       class="action-btn btn btn-light-success"
                                       style="background: #e8f5e9; color: #2e7d32;" title="Tinjau Detail">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>
                                    @if(Auth::user()->role === 'admin' && $proposal->file_laporan)
                                        <a href="{{ route('laporan.kemajuan.download', $proposal->id) }}"
                                           class="action-btn btn btn-light-primary"
                                           style="background: #e3f2fd; color: #1565c0;" title="Download Laporan">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <button type="button"
                                           class="action-btn btn btn-light-primary"
                                           style="background: #e3f2fd; color: #1565c0;" title="Preview Laporan"
                                           data-preview-url="{{ route('laporan.kemajuan.preview', $proposal->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($proposal->file_laporan ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                                           data-preview-title="Laporan Kemajuan - {{ $proposal->judul }}"
                                           data-download-url="{{ route('laporan.kemajuan.download', $proposal->id) }}">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    @endif
                                </div>
                                {{-- Verifikasi oleh LPPM, admin, atau Kepala
                                     LPPM (keputusan 28 Nov 2026; butir 4,
                                     pola Monev): hanya bila status Menunggu
                                     Verifikasi dan berkas ada. --}}
                                @if(in_array(Auth::user()->role, ['lppm', 'admin', 'kepala_lppm'], true) && $proposal->file_laporan && ($proposal->status_laporan_kemajuan ?? null) === 'Menunggu Verifikasi')
                                    <div class="d-flex justify-content-center gap-2 mt-2">
                                        <form action="{{ route('laporan.kemajuan.verifikasi', $proposal->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="keputusan" value="terverifikasi">
                                            <button type="submit" class="btn btn-sm btn-success fw-bold px-2" title="Tandai Terverifikasi">
                                                <i class="bi bi-check-lg me-1"></i>Verifikasi
                                            </button>
                                        </form>
                                        <form action="{{ route('laporan.kemajuan.verifikasi', $proposal->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="keputusan" value="revisi">
                                            <button type="submit" class="btn btn-sm btn-warning fw-bold px-2" title="Minta revisi">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i>Revisi
                                            </button>
                                        </form>
                                    </div>
                                @endif
                                {{-- Hapus laporan kemajuan (butir 4): ketua atau
                                     admin, hanya bila belum Terverifikasi. --}}
                                @if($proposal->file_laporan && ($proposal->user_id === Auth::user()->id || Auth::user()->role === 'admin') && ($proposal->status_laporan_kemajuan ?? null) !== 'Terverifikasi')
                                    <form action="{{ route('laporan.kemajuan.destroy', $proposal->id) }}" method="POST" class="mt-2" data-ehibah-confirm="Hapus laporan kemajuan ini beserta seluruh riwayat versinya?" data-ehibah-confirm-title="Hapus Laporan Kemajuan" data-ehibah-confirm-label="Hapus" data-ehibah-confirm-btn="btn-danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger fw-bold px-2" title="Hapus laporan kemajuan">
                                            <i class="bi bi-trash me-1"></i>Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                Tidak ada data laporan kemajuan yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>


    </div>
</div>

@push('scripts')
<script>
    // Unggah menggantung (uji manual #22): laporan akhir 2x macet
    // di "Sedang Mengunggah..." >30-60 detik tanpa file tersimpan.
    // Pola yang sama ada di halaman ini: onsubmit hanya menambah
    // class Bootstrap .disabled (tidak benar-benar menonaktifkan —
    // double-submit tetap mungkin) dan tidak pernah pulih (tanpa
    // timeout, tanpa reset saat kembali ke halaman). Perbaikan:
    // disable sungguhan (tombol.disabled), pulihkan tombol setelah
    // 60 detik bila halaman belum berpindah agar pengguna bisa
    // mencoba lagi, dan reset saat pageshow (kembali lewat bfcache).
    function pasangTombolUnggah(formId, tombolId, teksId, spinnerId) {
        const form = document.getElementById(formId);
        const tombol = document.getElementById(tombolId);
        if (!form || !tombol) return;
        const teks = teksId ? document.getElementById(teksId) : null;
        const spinner = spinnerId ? document.getElementById(spinnerId) : null;
        const htmlTeksAwal = teks ? teks.innerHTML : null;
        const pulihkan = () => {
            tombol.disabled = false;
            tombol.classList.remove('disabled');
            if (spinner) spinner.classList.add('d-none');
            if (teks) teks.innerHTML = htmlTeksAwal;
        };
        form.addEventListener('submit', () => {
            tombol.disabled = true;
            tombol.classList.add('disabled');
            if (spinner) spinner.classList.remove('d-none');
            if (teks) teks.innerText = 'Sedang Mengunggah...';
            // Bila 60 detik kemudian halaman belum berpindah
            // (unggah macet / server tidak merespons), pulihkan
            // tombol agar pengguna bisa mencoba lagi.
            setTimeout(pulihkan, 60000);
        });
        window.addEventListener('pageshow', pulihkan);
    }
    pasangTombolUnggah('uploadForm', 'submitBtn', 'btnText', 'btnSpinner');

    // Tautan template laporan kemajuan per kategori (8 Des 2026):
    // tampilkan template sesuai kategori proposal terpilih
    // (penelitian -> penelitian, pkm -> pkm); bila template kategori
    // belum diunggah, pakai template generik sebagai fallback; bila
    // belum ada proposal dipilih, tampilkan kedua blok kategori yang
    // ada. Cermin logika visibilitas awal di server di atas.
    function aturTautanTemplateKemajuan() {
        var select = document.querySelector('#uploadForm select[name="proposal_id"]');
        if (!select) return;
        var opt = select.options[select.selectedIndex];
        var track = opt ? opt.getAttribute('data-track') : null;
        var blokPenelitian = document.getElementById('tautanTemplateKemajuanPenelitian');
        var blokPkm = document.getElementById('tautanTemplateKemajuanPkm');
        var blokUmum = document.getElementById('tautanTemplateKemajuanUmum');
        var belum = document.getElementById('templateKemajuanBelumTersedia');
        var tampilPenelitian, tampilPkm, tampilUmum;
        if (track === 'penelitian') {
            tampilPenelitian = !!blokPenelitian;
            tampilPkm = false;
            tampilUmum = !blokPenelitian && !!blokUmum;
        } else if (track === 'pkm') {
            tampilPenelitian = false;
            tampilPkm = !!blokPkm;
            tampilUmum = !blokPkm && !!blokUmum;
        } else {
            tampilPenelitian = !!blokPenelitian;
            tampilPkm = !!blokPkm;
            tampilUmum = !blokPenelitian && !blokPkm && !!blokUmum;
        }
        if (blokPenelitian) blokPenelitian.classList.toggle('d-none', !tampilPenelitian);
        if (blokPkm) blokPkm.classList.toggle('d-none', !tampilPkm);
        if (blokUmum) blokUmum.classList.toggle('d-none', !tampilUmum);
        if (belum) belum.classList.toggle('d-none', tampilPenelitian || tampilPkm || tampilUmum);
    }
    (function () {
        var select = document.querySelector('#uploadForm select[name="proposal_id"]');
        if (!select) return;
        select.addEventListener('change', aturTautanTemplateKemajuan);
        aturTautanTemplateKemajuan();
    })();
</script>
@endpush
@endsection
