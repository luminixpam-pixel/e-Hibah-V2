@extends('layouts.app')

@section('title', Auth::user()->role === 'pengaju' ? 'Unggah Laporan Akhir' : 'Laporan Akhir')

@section('content')
<style>
    body { background-color: #f0fdf4; } /* Tema Hijau YARSI */

    .main-card {
        background: white;
        border-radius: 20px;
        /* L3 (uji manual #22): padding 20px -> 16px — memberi
           tabel ~8px ruang ekstra; bersama layout fixed di bawah,
           total kolom 650px kini muat di ~664px konten kartu pada
           lebar CSS efektif ~847px. */
        padding: 16px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        border: none;
    }

    .form-section {
        background: #fcfdfd;
        border-radius: 15px;
        border: 1px solid #eef2f3;
        padding: 25px;
    }

    .admin-setting-card {
        background-color: #fff9db;
        border: 1px solid #ffe066;
        border-radius: 15px;
    }

    .table thead th {
        background-color: #28a745; /* Samakan dengan Laporan Kemajuan */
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

    /* L3 (uji manual #22): table-layout: fixed + colgroup (pola
       yang sama dengan /admin/skema yang LOLOS di #22) supaya
       total lebar TERKUNCI 650px — layout otomatis sebelumnya
       membiarkan badge nowrap "Menunggu Verifikasi" dan tumpukan
       tombol Aksi (Verifikasi/Revisi/Hapus) memaksa kolomnya
       melebar sampai Aksi terdorong keluar kartu, padahal jumlah
       min-width <th> (605px) tampak muat. Anggaran 605px itu
       tidak menghitung padding sel td 15px dan konten yang tidak
       bisa melipat. Badge di tabel ini boleh melipat 2 baris. */
    .table-laporan-akhir { table-layout: fixed; }
    .table-laporan-akhir .badge { white-space: normal; }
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
        /* L3 (uji manual #22): padding 15px -> 8px 10px — tiap
           kolom menghemat 10px ruang horizontal untuk kontennya. */
        padding: 8px 10px;
        vertical-align: middle;
        font-size: 13px;
    }

    .btn-laporan {
        background-color: #e3f2fd;
        color: #1565c0;
        font-weight: 700;
        font-size: 11px;
        border-radius: 8px;
        /* L3 (uji manual #21): padding/gap dikecilkan supaya tombol
           UNDUH / PREVIEW tidak memaksa kolom Berkas melebar;
           teksnya tetap utuh, melipat ke 2 baris bila perlu
           (white-space: normal di atas). */
        padding: 6px 8px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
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
        /* L3 (uji manual #21): 38px -> 34px supaya dua tombol ikon
           Aksi muat berdampingan di kolom yang dipersempit. */
        width: 34px;
        height: 34px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        transition: 0.3s;
    }

/* =========================================
   E-HIBAH - LAPORAN AKHIR
   PENYESUAIAN TEMA DAN RESPONSIVE
========================================= */

/* KARTU UTAMA */
.main-card {
    background: #fff;
    border: 1px solid #e8eee9;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(20, 83, 45, 0.06);
}

/* HEADER */
.main-card h4 {
    color: #176b3a;
    font-size: 22px;
}

.main-card h5 {
    color: #176b3a;
}

.main-card .text-muted {
    line-height: 1.6;
}

/* FORM SECTION */
.form-section {
    background: #f8fcf9;
    border: 1px solid #e1eee5;
    border-radius: 14px;
}

.form-section .form-control,
.form-section .form-select {
    border: 1px solid #dce7df;
    border-radius: 9px;
}

.form-section .form-control:focus,
.form-section .form-select:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.15rem rgba(40, 167, 69, 0.12);
}

/* PENGATURAN TEMPLATE ADMIN */
.admin-setting-card {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 14px;
}

.admin-setting-card h6 {
    color: #176b3a !important;
}

/* TOMBOL */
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
    background-color: #198754;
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

/* PENCARIAN */
.search-wrapper {
    width: 250px;
    max-width: 100%;
}

.search-wrapper form,
.search-wrapper input {
    width: 100%;
}

.search-wrapper .form-control {
    border: 1px solid #dce7df;
    border-radius: 8px;
}

.search-wrapper .form-control:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.15rem rgba(40, 167, 69, 0.12);
}

/* =========================================
   TABEL - SAMA SEPERTI HALAMAN SEBELUMNYA
========================================= */

.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 10px;
}

.table-responsive .table {
    width: 100%;
    min-width: 850px;
    margin-bottom: 0;
    background: #fff;
    border-collapse: collapse;
}

/* Header abu-abu muda, bukan hijau */
.table thead th {
    background-color: #f8f9fa !important;
    color: #343a40 !important;
    font-size: 13px;
    font-weight: 600;
    padding: 13px 10px;
    text-align: center;
    vertical-align: middle;
    border-bottom: 1px solid #dee2e6;
    white-space: nowrap;
}

/* Isi tabel */
.table tbody td {
    padding: 10px;
    vertical-align: middle;
    font-size: 13px;
    color: #495057;
    border-bottom: 1px solid #edf0f2;
    overflow-wrap: anywhere;
}

/* Hover tabel */
.table tbody tr:hover {
    background-color: #f8fbf9;
}

.table tbody tr:last-child td {
    border-bottom: none;
}

/* Badge status */
.table .badge {
    white-space: normal;
    line-height: 1.4;
    padding: 6px 9px;
    border-radius: 7px;
    font-weight: 600;
}

/* Tombol berkas */
.table td .berkas-laporan {
    width: 100%;
    min-width: 0;
}

.table td .berkas-laporan .btn-laporan {
    width: 100%;
    justify-content: center;
    white-space: normal;
    text-align: center;
    overflow-wrap: anywhere;
}

/* Riwayat versi */
.table td .btn-link {
    color: #198754;
}

.table td .btn-link:hover {
    color: #146c43;
}

/* Scrollbar tabel */
.table-responsive::-webkit-scrollbar {
    height: 7px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #edf2ee;
    border-radius: 10px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #b7cdbd;
    border-radius: 10px;
}

/* =========================================
   TABLET
========================================= */
@media (max-width: 991.98px) {
    .container.py-4 {
        padding-left: 15px !important;
        padding-right: 15px !important;
    }

    .main-card {
        padding: 15px;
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
        padding: 10px !important;
    }

    .main-card {
        padding: 14px;
        border-radius: 13px;
    }

    .main-card h4 {
        font-size: 19px;
        line-height: 1.4;
    }

    .main-card h5 {
        font-size: 16px;
    }

    /* Header halaman */
    .main-card > .d-flex.justify-content-between.align-items-center {
        flex-wrap: wrap;
        align-items: flex-start !important;
        gap: 10px;
    }

    .main-card > .d-flex > .text-end {
        text-align: left !important;
    }

    /* Form admin dan pengaju */
    .form-section {
        padding: 14px;
        border-radius: 12px;
    }

    .form-section > .d-flex.justify-content-between.align-items-center {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 12px;
    }

    .form-section > .d-flex > a,
    .form-section > .d-flex > button {
        width: 100%;
        text-align: center;
    }

    .form-section .btn {
        white-space: normal;
    }

    .admin-setting-card {
        padding: 15px !important;
        margin-bottom: 25px !important;
    }

    .admin-setting-card .row > div {
        width: 100%;
    }

    .admin-setting-card button {
        width: 100%;
    }

    /* Pencarian dan judul tabel */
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

    /* Tabel tetap terbaca, geser horizontal */
    .table-responsive .table {
        min-width: 850px;
        font-size: 12px;
    }

    .table thead th,
    .table tbody td {
        padding: 9px 10px;
    }

    .table td .berkas-laporan .btn-laporan {
        font-size: 10px;
        padding: 7px;
    }

    .action-btn {
        width: 32px;
        height: 32px;
    }

    .table td form button {
        white-space: nowrap;
    }
}

/* HP KECIL */
@media (max-width: 400px) {
    .main-card {
        padding: 11px;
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

    #submitBtn,
    #submitBtnAdmin {
        width: 100%;
        padding-left: 10px !important;
        padding-right: 10px !important;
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
                         memantau (dan bisa mengunggah atas nama
                         pengaju), peran lain hanya meninjau. --}}
                    {{ Auth::user()->role === 'pengaju' ? 'Unggah Laporan Akhir' : (Auth::user()->role === 'admin' ? 'Monitoring Laporan Akhir' : 'Laporan Akhir') }}
                </h4>
                <p class="text-muted small">Kelola berkas finalisasi penelitian dan pengabdian masyarakat.</p>
            </div>
            <div class="text-end">
                <div class="text-success small fw-bold">
                    <i class="bi bi-calendar-check me-1"></i> {{ now()->translatedFormat('d F Y') }}
                </div>
            </div>
        </div>

        {{-- ALERT --}}
        @if(session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-4">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            </div>
        @endif

        {{-- ADMIN : TEMPLATE --}}
        @if(Auth::user()->role === 'admin')
        <div class="admin-setting-card p-4 mb-5 shadow-sm">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-gear-fill me-2"></i>Pengaturan Template Laporan Akhir (Admin)</h6>
            <form action="{{ route('admin.template.upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="jenis" value="laporan_akhir">

                <div class="row align-items-end">
                    <div class="col-md-6 mb-2">
                        <label class="small fw-bold text-muted">File Template Akhir (.pdf / .docx)</label>
                        <input type="file" name="file_template" class="form-control form-control-sm" required style="border-radius: 8px;">
                    </div>
                    <div class="col-md-3 mb-2">
                        <button class="btn btn-warning btn-sm w-100 fw-bold shadow-sm" style="border-radius: 8px; height: 38px;">
                            <i class="bi bi-cloud-upload me-1"></i> Perbarui Template
                        </button>
                    </div>
                </div>
            </form>
        </div>
        @endif

        {{-- ADMIN : FORM UNGGAH ATAS NAMA PENGAJU (butir 5) --}}
        @if(Auth::user()->role === 'admin')
        <div class="form-section mb-5">
            <h5 class="fw-bold text-dark mb-1">Unggah Laporan Akhir (atas nama pengaju)</h5>
            <p class="text-muted small mb-4">Admin boleh mengunggah laporan akhir untuk proposal apa pun yang sudah disetujui pendanaannya. Syaratnya sama: proposal wajib sudah memiliki laporan kemajuan (butir 1).</p>

            <div class="alert alert-warning border-0 shadow-sm d-none mb-4" id="peringatanKemajuanAdmin" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> Proposal ini belum memiliki laporan kemajuan — laporan akhir belum bisa diunggah. Minta pengaju mengunggah laporan kemajuan terlebih dahulu.
            </div>

            <form action="{{ route('laporan.akhir.store') }}" method="POST" enctype="multipart/form-data" id="uploadFormAdmin">
                @csrf
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold small text-muted">Pilih Judul Proposal</label>
                        <select name="proposal_id" id="proposalSelectAdmin" class="form-select @error('proposal_id') is-invalid @enderror" required style="border-radius: 10px; padding: 10px;">
                            <option value="">-- Pilih Proposal --</option>
                            @foreach($myProposals as $p)
                                <option value="{{ $p->id }}" data-kemajuan="{{ $p->file_laporan ? '1' : '0' }}" data-track="{{ \App\Models\Setting::trackDariKategori($p->skema?->kategori ?? '') }}">{{ $p->judul }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- L12 (uji manual #20): kolom file dibuat selebar
                         baris (col-12) supaya nama file tidak terpotong
                         jadi "l...f" / "s..." seperti saat masih
                         col-md-6 di samping dropdown proposal. --}}
                    <div class="col-12 mb-3">
                        <label class="form-label fw-bold small text-muted">File Laporan Akhir (PDF)</label>
                        <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".pdf" required style="border-radius: 10px; padding: 10px;">
                    </div>

                    <div class="col-12 mb-4">
                        <label class="form-label fw-bold small text-muted">Keterangan Akhir (Opsional)</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Berkas final penelitian telah selesai..." style="border-radius: 10px;">{{ old('keterangan') }}</textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-success px-5 fw-bold shadow-sm" style="border-radius: 10px; height: 45px;" id="submitBtnAdmin">
                    <i class="bi bi-cloud-arrow-up-fill me-2"></i>Unggah Laporan Akhir
                </button>
            </form>
        </div>
        @endif

        {{-- USER : FORM UPLOAD — tampil bila user bisa mengunggah
             sama sekali (pemilik atau anggota Diterima dari
             setidaknya satu proposal, apa pun statusnya), apa pun
             perannya — kepemilikan, bukan peran, yang menentukan
             (temuan uji manual #18: proposal milik reviewer3 tidak
             bisa diurus laporannya). Admin memakai formnya sendiri
             di atas. Bila belum ada proposal yang Disetujui
             pendanaannya, form menampilkan pesan empty state yang
             jujur di dalamnya — selaras dengan laporan kemajuan;
             karena itu visibilitas form TIDAK boleh dikunci pada
             $myProposals yang tidak kosong (regresi 72e17cf).
             Temuan 3 uji manual regresi #10 (29 Nov 2026): form ini
             sebelumnya tampil untuk semua peran non-admin padahal
             mereka tidak mengunggah laporan akhir — canUpload()
             hanya pemilik/anggota Diterima (+ admin lewat formnya
             sendiri di atas). Peran lain yang tidak memiliki
             proposal memantau lewat tabel di bawah. --}}
        @if($canUpload ?? false)
        <div class="form-section mb-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold text-dark mb-0">Submit Laporan Akhir</h5>

                @php
                    $templateAkhirPenelitian = \App\Models\Template::where('jenis', 'laporan_akhir_penelitian')->first();
                    $templateAkhirPkm = \App\Models\Template::where('jenis', 'laporan_akhir_pkm')->first();
                    $template = \App\Models\Template::where('jenis', 'laporan_akhir')->first();
                    $daftarTemplateAkhir = collect([
                        ['label' => 'Penelitian', 'track' => 'penelitian', 'template' => $templateAkhirPenelitian],
                        ['label' => 'PkM', 'track' => 'pkm', 'template' => $templateAkhirPkm],
                    ])->filter(fn ($item) => $item['template'] && $item['template']->file_path);
                    if ($daftarTemplateAkhir->isEmpty() && $template && $template->file_path) {
                        $daftarTemplateAkhir = collect([['label' => '', 'track' => 'umum', 'template' => $template]]);
                    }
                @endphp

                @if($daftarTemplateAkhir->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($daftarTemplateAkhir as $item)
                          <span class="d-flex flex-wrap gap-2" data-template-track="{{ $item['track'] }}">
                            <a href="{{ route('template.download', $item['template']->id) }}"
                               class="btn btn-sm btn-outline-success border-2 fw-bold px-3"
                               style="border-radius: 8px;"
                               download="{{ $item['template']->nama_template }}">
                                <i class="bi bi-file-earmark-arrow-down-fill me-1"></i> Unduh Template{{ $item['label'] ? ' '.$item['label'] : ' Laporan Akhir' }}
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-outline-success border-2 fw-bold px-3"
                                    style="border-radius: 8px;"
                                    data-preview-url="{{ route('template.preview', $item['template']->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($item['template']->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                                    data-preview-title="{{ $item['template']->nama_template }}"
                                    data-download-url="{{ route('template.download', $item['template']->id) }}">
                                <i class="bi bi-eye me-1"></i> Preview{{ $item['label'] ? ' '.$item['label'] : ' Template' }}
                            </button>
                          </span>
                        @endforeach
                    </div>
                @else
                    <span class="text-muted small fst-italic">
                        <i class="bi bi-info-circle me-1"></i> Template belum tersedia.
                    </span>
                @endif
            </div>

            {{-- Butir 1: laporan akhir wajib ada laporan kemajuan dulu.
                 Peringatan + tombol nonaktif mengikuti proposal yang
                 dipilih (data-kemajuan di tiap option). --}}
            <div class="alert alert-warning border-0 shadow-sm d-none mb-4" id="peringatanKemajuan" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> Proposal ini belum memiliki laporan kemajuan — laporan akhir belum bisa diunggah. Unggah laporan kemajuan terlebih dahulu.
            </div>

            <form action="{{ route('laporan.akhir.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
                @csrf
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold small text-muted">Pilih Judul Proposal</label>
                        <select name="proposal_id" id="proposalSelect" class="form-select @error('proposal_id') is-invalid @enderror" required style="border-radius: 10px; padding: 10px;">
                            <option value="">-- Pilih Proposal --</option>
                            @foreach($myProposals as $p)
                                <option value="{{ $p->id }}" data-kemajuan="{{ $p->file_laporan ? '1' : '0' }}" data-track="{{ \App\Models\Setting::trackDariKategori($p->skema?->kategori ?? '') }}">{{ $p->judul }}</option>
                            @endforeach
                        </select>
                        @if (($myProposals ?? collect())->isEmpty())
                            <small class="text-muted">Belum ada proposal yang disetujui pendanaannya.</small>
                        @endif
                    </div>

                    {{-- L12 (uji manual #20): kolom file dibuat selebar
                         baris (col-12) supaya nama file tampil penuh. --}}
                    <div class="col-12 mb-3">
                        <label class="form-label fw-bold small text-muted">File Laporan Akhir (PDF)</label>
                        <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".pdf" required style="border-radius: 10px; padding: 10px;">
                    </div>

                    <div class="col-12 mb-4">
                        <label class="form-label fw-bold small text-muted">Keterangan Akhir (Opsional)</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Berkas final penelitian telah selesai..." style="border-radius: 10px;">{{ old('keterangan') }}</textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-success px-5 fw-bold shadow-sm" style="border-radius: 10px; height: 45px;" id="submitBtn">
                    <span class="spinner-border spinner-border-sm d-none" id="btnSpinner"></span>
                    <span id="btnText">
                        <i class="bi bi-cloud-arrow-up-fill me-2"></i>Unggah Laporan Akhir
                    </span>
                </button>
            </form>
        </div>
        @endif

        {{-- TABEL --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-dark mb-0">Data Arsip Laporan Akhir</h5>
            <div class="search-wrapper">
                <form action="{{ route('laporan.akhir.index') }}" method="GET">
                    <input type="text" name="search" class="form-control form-control-sm shadow-sm" placeholder="Cari judul..." value="{{ request('search') }}" style="border-radius: 8px; width: 250px;">
                </form>
            </div>
        </div>

        <div class="table-responsive">
            {{-- L3 (uji manual #22): table-layout: fixed + colgroup
                 (total 650px) menggantikan min-width per <th> —
                 anggaran min-width 605px dari #21 ternyata tidak
                 menghitung padding sel td 15px dan konten yang
                 tidak bisa melipat (badge nowrap "Menunggu
                 Verifikasi", tumpukan tombol Verifikasi/Revisi/
                 Hapus), sehingga kolom Aksi tetap terdorong keluar
                 kartu. Teks tombol UNDUH / PREVIEW LAPORAN AKHIR
                 tetap utuh (diuji tes ub5d). --}}
            <table class="table table-hover align-middle table-padat table-laporan-akhir">
                <colgroup>
                    <col style="width: 30px;">
                    <col style="width: 130px;">
                    <col style="width: 80px;">
                    <col style="width: 80px;">
                    <col style="width: 120px;">
                    <col style="width: 85px;">
                    <col style="width: 125px;">
                </colgroup>
                <thead>
                    <tr>
                        <th style="border-top-left-radius: 15px;">No</th>
                        <th class="text-start">Judul &amp; Pengusul</th>
                        <th>Reviewer</th>
                        <th>Status Pendanaan</th>
                        <th>Berkas Akhir</th>
                        <th>Status Verifikasi</th>
                        <th style="border-top-right-radius: 15px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($proposals as $i => $p)
                    <tr>
                        <td class="text-center fw-bold text-muted">{{ $i+1 }}</td>
                        <td>
                            <div class="fw-bold text-dark mb-1">{{ Str::limit($p->judul, 70) }}</div>
                            <div class="text-primary small">
                                {{-- G2 (Batch 2, anonimitas pengusul dari
                                     reviewer — WAJIB per konfirmasi LPPM
                                     8 Des 2026): reviewer hanya melihat
                                     label netral "Pengusul", kecuali
                                     untuk proposal miliknya sendiri. --}}
                                <i class="bi bi-person-circle me-1"></i> {{ $p->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : ($p->user->name ?? '-') }}
                            </div>
                        </td>
                        <td class="text-center small">
                            {{-- Nama reviewer dipisah koma (bug #11): badge tanpa
                                 pemisah membuat dua nama menempel
                                 ("Reviewer Proposal Reviewer Proposal 2").
                                 Batch 1b: identitas reviewer hanya untuk
                                 LPPM/admin (rapat 7 Des: hanya LPPM yang
                                 boleh melihat identitas reviewer); peran
                                 lain — termasuk sesama reviewer — hanya
                                 melihat label netral. --}}
                            @if($p->reviewers->isNotEmpty())
                                {{ in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true) ? $p->reviewers->pluck('name')->join(', ') : 'Reviewer' }}
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="text-center small">
                            {{-- Status keputusan pendanaan (uji ke-5 butir 3):
                                 kolom yang sama dengan laporan-kemajuan,
                                 supaya terlihat proposal mana yang sudah
                                 Disetujui pendanaannya. --}}
                            @php($sp = $p->status_pendanaan ?? 'Proses')
                            <span class="badge {{ $sp === 'Disetujui' ? 'bg-success' : ($sp === 'Ditolak' ? 'bg-danger' : ($sp === 'Direvisi' ? 'bg-warning text-dark' : 'bg-light text-dark border')) }}">{{ \App\Models\Proposal::labelStatusDari($sp) }}</span>
                        </td>
                        <td class="text-center">
                            @if($p->file_laporan_akhir)
                                <div class="berkas-laporan">
                                    <a href="{{ route('laporan.akhir.download', $p->id) }}" class="btn-laporan shadow-sm">
                                        <i class="bi bi-file-earmark-check-fill fs-6"></i>
                                        <span>UNDUH LAPORAN AKHIR</span>
                                    </a>
                                    <button type="button" class="btn-laporan shadow-sm" data-preview-url="{{ route('laporan.akhir.preview', $p->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($p->file_laporan_akhir ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}" data-preview-title="Laporan Akhir - {{ $p->judul }}" data-download-url="{{ route('laporan.akhir.download', $p->id) }}">
                                        <i class="bi bi-eye fs-6"></i>
                                        <span>PREVIEW LAPORAN AKHIR</span>
                                    </button>
                                </div>
                                {{-- "Diperbarui" = tanggal berkas laporan
                                     AKHIR itu sendiri (dari storage, dikirim
                                     controller sebagai $akhirDiperbarui) —
                                     BUKAN updated_at proposal: kolom itu ikut
                                     berubah saat laporan kemajuan diunggah,
                                     sehingga tabel akhir pernah menampilkan
                                     tanggal kemajuan sebelum laporan akhir
                                     diunggah (uji regresi 29 Nov 2026). --}}
                                @if(! empty($akhirDiperbarui[$p->id] ?? null))
                                    <div class="mt-1 text-muted" style="font-size: 10px;">
                                        Diperbarui: {{ $akhirDiperbarui[$p->id]->format('d/m/Y') }}
                                    </div>
                                @endif
                                {{-- Riwayat versi berkas lama (butir 3 + F8 uji manual 29 Nov 2026):
                                     tombol preview per versi (modal bersama, unduh via footer modal),
                                     tunduk pada aturan akses yang sama dengan berkas aktif. --}}
                                @if(($versiPerProposal[$p->id] ?? collect())->isNotEmpty())
                                    <div class="mt-2 text-start" style="font-size: 11px;">
                                        <div class="fw-bold text-muted mb-1">Riwayat versi:</div>
                                        @foreach($versiPerProposal[$p->id] as $v)
                                            <div>
                                                <button type="button" class="btn btn-link p-0 align-baseline text-decoration-none" style="font-size: 11px;" data-preview-url="{{ route('laporan.versi.preview', $v) }}" data-previewable="{{ in_array(strtolower(pathinfo($v->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}" data-preview-title="Laporan Akhir Versi {{ $v->nomor_versi }} - {{ $p->judul }}" data-download-url="{{ route('laporan.versi.download', $v) }}">Versi {{ $v->nomor_versi }}</button>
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
                            {{-- Status verifikasi laporan akhir (butir 4):
                                 Menunggu Verifikasi / Terverifikasi / Revisi. --}}
                            @if($p->file_laporan_akhir)
                                @php($stAkhir = $p->status_laporan_akhir ?? 'Menunggu Verifikasi')
                                <span class="badge {{ $stAkhir === 'Terverifikasi' ? 'bg-success' : ($stAkhir === 'Revisi' ? 'bg-warning text-dark' : 'bg-light text-dark border') }}">{{ $stAkhir }}</span>
                            @elseif(in_array(Auth::user()->role, ['lppm', 'admin', 'kepala_lppm'], true) && \App\Helpers\TenggatLaporan::terlambat($p, 'akhir'))
                                {{-- Terlambat (17 Des 2026): tenggat terlewat, berkas belum masuk. --}}
                                <span class="badge bg-danger">Terlambat</span>
                                <div class="text-danger small mt-1">Tenggat {{ \App\Helpers\TenggatLaporan::tenggatEfektif($p, 'akhir')?->locale('id')->translatedFormat('d F Y') }}</div>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            {{-- Tombol Aksi hanya dirender bila berkas ada — sebelumnya
                                 tombol Preview tampil tanpa syarat sehingga klik pada
                                 baris tanpa berkas membuka tab baru "File tidak
                                 ditemukan di server" (bug #6). --}}
                            @if($p->file_laporan_akhir)
                            <div class="d-flex justify-content-center gap-2">
                                <a href="{{ route('proposal.tinjau', $p->id) }}"
                                   class="action-btn btn btn-light-success"
                                   style="background: #e8f5e9; color: #2e7d32;" title="Tinjau Detail">
                                    <i class="bi bi-eye-fill"></i>
                                </a>
                                <button type="button"
                                   class="action-btn btn btn-light-primary"
                                   style="background: #e3f2fd; color: #1565c0;" title="Preview Laporan"
                                   data-preview-url="{{ route('laporan.akhir.preview', $p->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($p->file_laporan_akhir ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                                   data-preview-title="Laporan Akhir - {{ $p->judul }}"
                                   data-download-url="{{ route('laporan.akhir.download', $p->id) }}">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            {{-- Verifikasi oleh LPPM, admin, atau Kepala
                                 LPPM (keputusan 28 Nov 2026; butir 4,
                                 pola Monev): hanya bila status Menunggu
                                 Verifikasi dan berkas ada. --}}
                            @if(in_array(Auth::user()->role, ['lppm', 'admin', 'kepala_lppm'], true) && $p->file_laporan_akhir && ($p->status_laporan_akhir ?? null) === 'Menunggu Verifikasi')
                                {{-- L3 (uji manual #21): tombol Verifikasi /
                                     Revisi DITUMPUK vertikal — berdampingan
                                     keduanya memaksa kolom Aksi ~200px dan
                                     itulah yang mendorong tabel meluber. --}}
                                <div class="d-flex flex-column align-items-center gap-2 mt-2">
                                    <form action="{{ route('laporan.akhir.verifikasi', $p->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="terverifikasi">
                                        <button type="submit" class="btn btn-sm btn-success fw-bold px-2" title="Tandai Terverifikasi">
                                            <i class="bi bi-check-lg me-1"></i>Verifikasi
                                        </button>
                                    </form>
                                    <form action="{{ route('laporan.akhir.verifikasi', $p->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="revisi">
                                        <button type="submit" class="btn btn-sm btn-warning fw-bold px-2" title="Minta revisi">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i>Revisi
                                        </button>
                                    </form>
                                </div>
                            @endif
                            {{-- Hapus laporan akhir (butir 4): ketua atau
                                 admin, hanya bila belum Terverifikasi. --}}
                            @if(($p->user_id === Auth::user()->id || Auth::user()->role === 'admin') && ($p->status_laporan_akhir ?? null) !== 'Terverifikasi')
                                <form action="{{ route('laporan.akhir.destroy', $p->id) }}" method="POST" class="mt-2" data-ehibah-confirm="Hapus laporan akhir ini beserta seluruh riwayat versinya? Tanggungan laporan pengaju akan kembali berlaku sampai laporan akhir diunggah ulang." data-ehibah-confirm-title="Hapus Laporan Akhir" data-ehibah-confirm-label="Hapus" data-ehibah-confirm-btn="btn-danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger fw-bold px-2" title="Hapus laporan akhir">
                                        <i class="bi bi-trash me-1"></i>Hapus
                                    </button>
                                </form>
                            @endif
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            Belum ada data laporan akhir.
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
    // Unggah menggantung (uji manual #22): 2x macet di "Sedang
    // Mengunggah..." >30-60 detik tanpa file tersimpan, berhasil di
    // percobaan ke-3. Dari kode, store() ringan (validasi + simpan
    // file + 1 update + 1 log) — tidak ada penyebab server yang
    // terbukti. Yang terbukti cacat adalah JS tombolnya: onsubmit
    // hanya menambah class Bootstrap .disabled (tidak benar-benar
    // menonaktifkan — double-submit tetap mungkin) dan tidak pernah
    // pulih (tanpa timeout, tanpa reset saat kembali ke halaman).
    // Perbaikan: disable sungguhan (tombol.disabled), pulihkan
    // tombol setelah 60 detik bila halaman belum berpindah agar
    // pengguna bisa mencoba lagi, dan reset saat pageshow (kembali
    // lewat bfcache). Form admin sebelumnya bahkan tidak punya
    // handler onsubmit sama sekali — kini dipasang juga.
    function pasangTombolUnggah(formId, tombolId, teksId, spinnerId, sesudahPulih) {
        const form = document.getElementById(formId);
        const tombol = document.getElementById(tombolId);
        if (!form || !tombol) return;
        const teks = teksId ? document.getElementById(teksId) : null;
        const spinner = spinnerId ? document.getElementById(spinnerId) : null;
        const htmlTeksAwal = teks ? teks.innerHTML : null;
        const htmlTombolAwal = tombol.innerHTML;
        const pulihkan = () => {
            tombol.disabled = false;
            tombol.classList.remove('disabled');
            if (spinner) spinner.classList.add('d-none');
            if (teks) { teks.innerHTML = htmlTeksAwal; } else { tombol.innerHTML = htmlTombolAwal; }
            if (sesudahPulih) sesudahPulih();
        };
        form.addEventListener('submit', () => {
            tombol.disabled = true;
            tombol.classList.add('disabled');
            if (spinner) spinner.classList.remove('d-none');
            if (teks) { teks.innerText = 'Sedang Mengunggah...'; } else { tombol.textContent = 'Sedang Mengunggah...'; }
            // Bila 60 detik kemudian halaman belum berpindah
            // (unggah macet / server tidak merespons), pulihkan
            // tombol agar pengguna bisa mencoba lagi.
            setTimeout(pulihkan, 60000);
        });
        window.addEventListener('pageshow', pulihkan);
    }

    // Butir 1: bila proposal yang dipilih belum punya laporan
    // kemajuan, tampilkan peringatan dan nonaktifkan tombol unggah.
    function pasangPeringatanKemajuan(selectId, peringatanId, tombolId) {
        const select = document.getElementById(selectId);
        const peringatan = document.getElementById(peringatanId);
        const tombol = document.getElementById(tombolId);
        if (!select || !peringatan || !tombol) return null;
        const cek = () => {
            const opt = select.options[select.selectedIndex];
            const tanpaKemajuan = opt && opt.value && opt.dataset.kemajuan === '0';
            peringatan.classList.toggle('d-none', !tanpaKemajuan);
            tombol.disabled = !!tanpaKemajuan;
        };
        select.addEventListener('change', cek);
        cek();
        return cek;
    }
    const cekKemajuan = pasangPeringatanKemajuan('proposalSelect', 'peringatanKemajuan', 'submitBtn');
    const cekKemajuanAdmin = pasangPeringatanKemajuan('proposalSelectAdmin', 'peringatanKemajuanAdmin', 'submitBtnAdmin');
    pasangTombolUnggah('uploadForm', 'submitBtn', 'btnText', 'btnSpinner', cekKemajuan);
    pasangTombolUnggah('uploadFormAdmin', 'submitBtnAdmin', null, null, cekKemajuanAdmin);

    // Template laporan akhir mengikuti tipe proposal terpilih
    // (17 Des 2026, pola laporan kemajuan): Penelitian hanya
    // template Penelitian, PkM hanya template PkM; template generik
    // jadi cadangan; belum memilih proposal = semua tampil.
    function aturTautanTemplateAkhir() {
        var select = document.getElementById('proposalSelect');
        if (!select) return;
        var opt = select.options[select.selectedIndex];
        var track = opt ? opt.getAttribute('data-track') : null;
        var blok = document.querySelectorAll('[data-template-track]');
        var adaKategori = false;
        blok.forEach(function (b) { if (b.getAttribute('data-template-track') === track) adaKategori = true; });
        blok.forEach(function (b) {
            var t = b.getAttribute('data-template-track');
            var tampil = !track || t === track || (t === 'umum' && !adaKategori);
            b.classList.toggle('d-none', !tampil);
        });
    }
    (function () {
        var select = document.getElementById('proposalSelect');
        if (!select) return;
        select.addEventListener('change', aturTautanTemplateAkhir);
        aturTautanTemplateAkhir();
    })();
</script>
@endpush
@endsection
