@extends('layouts.app')

@php
    $role = Auth::user()->role ?? null;
@endphp

{{-- CSS Tambahan untuk memperbaiki masalah layar redup & tampilan PDF.
     Catatan: JANGAN taruh aturan z-index modal/backdrop di sini —
     satu-satunya sumber kebenaran adalah layouts/app.blade.php
     (backdrop 3200, modal 3210, di atas sidebar 3100). Aturan lama
     yang bertabrakan (.modal 1060 lalu 1050, .modal-backdrop 1050
     lalu 1040) sudah dihapus; semuanya masih di bawah sidebar
     sehingga modal tampak terpotong. Blok <style> bersarang yang
     tidak valid sebelumnya juga sudah digabung menjadi satu blok. --}}
<style>
    .pdf-container {
        background-color: #525659;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 600px;
        border-radius: 0 0 12px 0;
    }
    /* Efek Hover pada Tabel */
    .table-hover tbody tr:hover {
        background-color: #f8f9fa;
        transition: 0.3s;
        transform: scale(1.002);
    }

    /* Mempercantik shadow box tabel */
    .table-responsive {
        border: none !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }

    /* TABEL (BUG #1 uji ke-4, 28 Nov; UB5 uji ke-5): TANPA
       table-layout: fixed — kolom menyesuaikan isi (lebar minimum
       di <th>). Perbaikan UB5 bersifat struktural, bukan anggaran
       lebar: badge Status TIDAK LAGI text-nowrap (dulu class itu
       mengalahkan aturan global dan memaksa kolom ~170px; kini
       badge boleh melipat dua baris), tombol Aksi menumpuk 2 per
       baris (min. 84px), dan tabel memakai .table-padat (font/
       padding lebih kecil). Pembungkus .container diganti
       .container-fluid px-0 supaya padding 12px kiri-kanan tidak
       memakan lebar tabel. */
    .table-responsive table {
        width: 100%;
    }

    /* Styling tombol soft-UI */
    .btn-sm {
        padding: 0.4rem 0.6rem;
        border-radius: 8px;
    }
    /* RESPONSIVE HP DAN TABLET */
@media (max-width: 767.98px) {

    /* Jarak halaman */
    .container-fluid.px-0.mt-4 {
        margin-top: 12px !important;
        padding-left: 8px !important;
        padding-right: 8px !important;
    }

    /* Judul dan filter tahun */
    .container-fluid.px-0.mt-4 > .d-flex.justify-content-between {
        flex-direction: column;
        align-items: stretch !important;
        gap: 10px;
    }

    .container-fluid.px-0.mt-4 h4 {
        font-size: 18px;
        line-height: 1.4;
    }

    .container-fluid.px-0.mt-4 form,
    .container-fluid.px-0.mt-4 form select {
        width: 100%;
    }

    /* Pencarian */
    .container-fluid.px-0.mt-4 .input-group {
        width: 100%;
        max-width: 100% !important;
    }

    /* Tabel bisa digeser ke samping */
    .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .table-responsive table {
        min-width: 680px;
    }

    .table-responsive th,
    .table-responsive td {
        font-size: 12px;
        padding: 8px 6px;
    }

    /* Badge status */
    .table-responsive .badge {
        white-space: normal;
        line-height: 1.4;
    }

    /* Modal detail */
    .modal-dialog {
        margin: 8px;
    }

    .modal-header {
        padding: 12px 16px !important;
    }

    .modal-body .col-lg-4 {
        padding: 16px !important;
    }
}

/* RESPONSIVE TABLET */
@media (min-width: 768px) and (max-width: 991.98px) {
    .table-responsive table {
        min-width: 760px;
    }
}


/* ==========================================
   E-HIBAH - DAFTAR PROPOSAL
   RESPONSIVE + GREEN THEME
   ========================================== */

/* Judul halaman */
.container-fluid.px-0.mt-4 h4 {
    color: #176b3a !important;
    font-size: 22px;
    font-weight: 800;
    line-height: 1.4;
}

/* Filter tahun */
.container-fluid.px-0.mt-4 form select {
    border: 1px solid #d5e9da !important;
    border-radius: 9px;
    color: #176b3a;
    font-weight: 600;
    min-width: 130px;
}

.container-fluid.px-0.mt-4 form select:focus {
    border-color: #26834b;
    box-shadow: 0 0 0 3px rgba(38, 131, 75, 0.12);
}

/* Pencarian */
.container-fluid.px-0.mt-4 .input-group {
    max-width: 350px;
    border-radius: 10px;
    overflow: hidden;
}

.container-fluid.px-0.mt-4 .input-group-text {
    background: #e8f5ec !important;
    color: #176b3a;
    border-color: #d5e9da;
}

.container-fluid.px-0.mt-4 #table-search {
    border-color: #d5e9da;
    font-size: 13px;
}

.container-fluid.px-0.mt-4 #table-search:focus {
    border-color: #26834b;
    box-shadow: 0 0 0 3px rgba(38, 131, 75, 0.12);
}

/* Pembungkus tabel */
.container-fluid.px-0.mt-4 .table-responsive {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    border: 1px solid #e2eee5 !important;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 5px 18px rgba(23, 107, 58, 0.07);
    -webkit-overflow-scrolling: touch;
}

/* Tabel */
.container-fluid.px-0.mt-4 .table-responsive table {
    width: 100%;
    min-width: 680px;
    margin-bottom: 0;
    background: #fff;
}

.container-fluid.px-0.mt-4 .table thead th {
    background: #e8f5ec !important;
    color: #176b3a;
    font-size: 12px;
    font-weight: 700;
    padding: 13px 10px;
    border-color: #d5e9da;
    vertical-align: middle;
}

.container-fluid.px-0.mt-4 .table tbody td {
    font-size: 12px;
    padding: 11px 9px;
    color: #374151;
    border-color: #edf3ee;
    vertical-align: middle;
}

.container-fluid.px-0.mt-4 .table-hover tbody tr:hover {
    background: #f2faf4;
    transform: none;
}

/* Judul proposal */
.container-fluid.px-0.mt-4 .table tbody td .fw-bold {
    color: #176b3a;
    line-height: 1.5;
}

/* Badge status */
.container-fluid.px-0.mt-4 .table .badge {
    display: inline-block;
    max-width: 100%;
    white-space: normal;
    line-height: 1.4;
    padding: 6px 9px;
    font-size: 10px !important;
    font-weight: 600;
    text-align: center;
    overflow-wrap: anywhere;
}

/* Tombol aksi */
.container-fluid.px-0.mt-4 .table td .btn {
    transition: 0.2s ease;
}

.container-fluid.px-0.mt-4 .table td .btn:hover {
    transform: translateY(-2px);
}

/* Alert */
.container-fluid.px-0.mt-4 .alert {
    border-radius: 10px;
    font-size: 13px;
}

/* Scrollbar tabel */
.container-fluid.px-0.mt-4 .table-responsive::-webkit-scrollbar {
    height: 7px;
}

.container-fluid.px-0.mt-4 .table-responsive::-webkit-scrollbar-thumb {
    background: #b8d9c1;
    border-radius: 10px;
}

.container-fluid.px-0.mt-4 .table-responsive::-webkit-scrollbar-track {
    background: #f1f7f2;
}

/* ==========================================
   MODAL DETAIL PROPOSAL
   ========================================== */

.modal .modal-content {
    border-radius: 16px !important;
}

.modal .modal-header {
    background: #e8f5ec !important;
}

.modal .modal-title span {
    color: #176b3a !important;
}

.modal .modal-body {
    max-height: calc(100vh - 150px);
    overflow-y: auto;
}

.modal .modal-body .col-lg-4 {
    min-width: 0;
    overflow-wrap: anywhere;
}

.modal .modal-body .btn-primary {
    background: #176b3a !important;
    border-color: #176b3a !important;
}

/* ==========================================
   RESPONSIVE TABLET
   ========================================== */

@media (min-width: 768px) and (max-width: 991.98px) {

    .container-fluid.px-0.mt-4 {
        padding-left: 12px !important;
        padding-right: 12px !important;
    }

    .container-fluid.px-0.mt-4 h4 {
        font-size: 20px;
    }

    .container-fluid.px-0.mt-4 .table-responsive table {
        min-width: 760px;
    }

    .modal .modal-dialog {
        max-width: calc(100% - 30px);
        margin: 15px auto;
    }
}

/* ==========================================
   RESPONSIVE HP
   ========================================== */

@media (max-width: 767.98px) {

    .container-fluid.px-0.mt-4 {
        margin-top: 12px !important;
        padding-left: 8px !important;
        padding-right: 8px !important;
    }

    /* Header dan filter tahun */
    .container-fluid.px-0.mt-4 > .d-flex.justify-content-between {
        flex-direction: column;
        align-items: stretch !important;
        gap: 10px;
    }

    .container-fluid.px-0.mt-4 h4 {
        font-size: 18px;
        margin-bottom: 0;
    }

    .container-fluid.px-0.mt-4 form,
    .container-fluid.px-0.mt-4 form select {
        width: 100%;
    }

    /* Pencarian memenuhi layar */
    .container-fluid.px-0.mt-4 > .d-flex.justify-content-end {
        justify-content: stretch !important;
        width: 100%;
    }

    .container-fluid.px-0.mt-4 .input-group {
        width: 100%;
        max-width: 100% !important;
    }

    /* Tabel bisa digeser ke samping */
    .container-fluid.px-0.mt-4 .table-responsive table {
        min-width: 680px;
    }

    .container-fluid.px-0.mt-4 .table thead th {
        font-size: 11px;
        padding: 10px 7px;
    }

    .container-fluid.px-0.mt-4 .table tbody td {
        font-size: 11px;
        padding: 9px 7px;
    }

    /* Tombol aksi */
    .container-fluid.px-0.mt-4 .table td .d-flex {
        gap: 5px !important;
    }

    /* Modal HP */
    .modal .modal-dialog {
        margin: 8px;
        max-width: calc(100% - 16px);
    }

    .modal .modal-content {
        border-radius: 12px !important;
    }

    .modal .modal-header {
        padding: 12px 14px !important;
    }

    .modal .modal-title span {
        font-size: 14px !important;
    }

    .modal .modal-body {
        max-height: calc(100vh - 120px);
    }

    .modal .modal-body .row {
        display: flex;
        flex-direction: column;
    }

    .modal .modal-body .col-lg-4 {
        width: 100%;
        padding: 16px !important;
        border-right: 0 !important;
    }
}

/* HP kecil */
@media (max-width: 380px) {

    .container-fluid.px-0.mt-4 h4 {
        font-size: 16px;
    }

    .container-fluid.px-0.mt-4 .table-responsive table {
        min-width: 680px;
    }

    .modal .modal-title span {
        font-size: 12px !important;
    }
}

</style>

@section('content')
<div class="container-fluid px-0 mt-4">
    {{-- Header & Filter Tahun --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        @if($role === 'admin')
            <h4 class="fw-bold text-dark">Daftar Proposal Masuk Tahun {{ $tahun }}</h4>
        @else
            <h4 class="fw-bold text-dark">Daftar Proposal Tahun {{ $tahun }}</h4>
        @endif

        <form action="{{ route('proposal.index') }}" method="GET" class="d-flex gap-2">
            <select name="tahun" class="form-select form-select-sm border-0 shadow-sm" onchange="this.form.submit()">
                @foreach(range(date('Y'), 2023) as $year)
                    <option value="{{ $year }}" {{ $tahun == $year ? 'selected' : '' }}>Tahun {{ $year }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Banner sukses/error inline (L14 uji manual #20): flash dari
         Simpan Draft / Kirim sebelumnya hanya tampil lewat toast
         layout (5 detik, pojok kanan) sehingga mudah terlewat; banner
         di sini membuat pesan tetap terbaca di halaman tujuan. --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    {{-- Pengelompokan per status (16 Des 2026): Draft, Dikirim &
         Proses, Disetujui, Ditolak. Chip menyaring kelompok;
         pilihan "Semua" menampilkan kepala kelompok di tabel. --}}
    @php
        $kelompokDariStatus = [
            'Draft' => 'draft',
            'Dikirim' => 'proses',
            'Revisi Verifikasi Fakultas' => 'proses',
            'Lolos Verifikasi Fakultas' => 'proses',
            'Perlu Direview' => 'proses',
            'Sedang Direview' => 'proses',
            'Review Selesai' => 'proses',
            'Hasil Revisi' => 'proses',
            'Direvisi' => 'proses',
            'Menunggu Keputusan' => 'proses',
            'Disetujui' => 'disetujui',
            'Ditolak' => 'ditolak',
        ];
        $labelKelompok = [
            'draft' => 'Draft',
            'proses' => 'Dikirim & Proses',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
        ];
        $jumlahKelompok = ['draft' => 0, 'proses' => 0, 'disetujui' => 0, 'ditolak' => 0];
        $jumlahStatus = [];
        foreach ($proposals as $p) {
            $jumlahKelompok[$kelompokDariStatus[$p->status] ?? 'proses']++;
            $jumlahStatus[$p->status] = ($jumlahStatus[$p->status] ?? 0) + 1;
        }
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex flex-wrap gap-2" id="filter-kelompok">
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3" data-kelompok="semua">
                Semua <span class="badge bg-white text-success ms-1">{{ $proposals->count() }}</span>
            </button>
            @foreach ($labelKelompok as $kunci => $label)
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" data-kelompok="{{ $kunci }}">
                    {{ $label }} <span class="badge bg-success-subtle text-success ms-1">{{ $jumlahKelompok[$kunci] }}</span>
                </button>
            @endforeach
        </div>
        <div class="input-group shadow-sm" style="max-width: 350px;">
            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
            <input type="text" id="table-search" class="form-control border-start-0" placeholder="Cari data proposal...">
        </div>
    </div>

    <script>
    (function () {
        let kelompokAktif = 'semua';
        const inputCari = document.getElementById('table-search');
        const tombolKelompok = document.querySelectorAll('#filter-kelompok [data-kelompok]');

        function saring() {
            const kata = (inputCari.value || '').toLowerCase();
            const terlihatPerStatus = {};

            document.querySelectorAll('tr.baris-proposal').forEach(function (row) {
                const cocokKelompok = kelompokAktif === 'semua' || row.dataset.kelompok === kelompokAktif;
                const cocokKata = row.textContent.toLowerCase().includes(kata);
                const tampil = cocokKelompok && cocokKata;
                row.style.display = tampil ? '' : 'none';
                if (tampil) terlihatPerStatus[row.dataset.status] = true;
            });

            // Kepala status tampil bila statusnya punya baris yang
            // terlihat (pada pilihan Semua maupun filter kelompok).
            document.querySelectorAll('tr.kepala-kelompok').forEach(function (row) {
                row.style.display = terlihatPerStatus[row.dataset.status] ? '' : 'none';
            });
        }

        tombolKelompok.forEach(function (btn) {
            btn.addEventListener('click', function () {
                kelompokAktif = btn.dataset.kelompok;
                tombolKelompok.forEach(function (b) {
                    const aktif = b === btn;
                    b.classList.toggle('btn-success', aktif);
                    b.classList.toggle('btn-outline-success', !aktif);
                });
                saring();
            });
        });

        inputCari.addEventListener('keyup', saring);
    })();
    </script>

    {{-- TABEL --}}
    <div class="table-responsive shadow-sm" style="border-radius: 12px;">
        <table class="table table-bordered table-hover align-middle bg-white mb-0 table-compact table-padat">
            <thead class="table-light text-center">
                <tr>
                    <th style="width: 32px;">No</th>
                    <th style="min-width: 100px;">No. Pengajuan</th>
                    <th>Judul Proposal</th>
                    <th style="min-width: 84px;">Pengusul</th>
                    <th style="min-width: 104px;">Status Alur</th>
                    <th style="min-width: 84px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @php $statusSebelumnya = null; $nomorKelompok = 0; @endphp
                @forelse ($proposals as $index => $proposal)
                    @php
                        $kelompok = $kelompokDariStatus[$proposal->status] ?? 'proses';
                        if ($proposal->status !== $statusSebelumnya) {
                            $statusSebelumnya = $proposal->status;
                            $nomorKelompok = 0;
                        }
                        $nomorKelompok++;
                    @endphp
                    @if ($nomorKelompok === 1)
                        <tr class="kepala-kelompok" data-kelompok="{{ $kelompok }}" data-status="{{ $proposal->status }}">
                            <td colspan="6" class="fw-bold" style="background-color: #e8f5ed; color: #216b45;">
                                {{ $proposal->status }}
                                <span class="badge bg-success ms-1">{{ $jumlahStatus[$proposal->status] ?? 0 }}</span>
                                <span class="text-muted fw-normal small ms-2">{{ $labelKelompok[$kelompok] }}</span>
                            </td>
                        </tr>
                    @endif
                    <tr class="baris-proposal" data-kelompok="{{ $kelompok }}" data-status="{{ $proposal->status }}">
                        <td class="text-center">{{ $nomorKelompok }}</td>
                        <td class="text-center text-nowrap">
                            @if ($proposal->no_pengajuan)
                                <span class="fw-semibold">{{ $proposal->no_pengajuan }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $proposal->judul }}</div>
                            @if ($proposal->skema)
                                <small class="text-muted d-block">{{ $proposal->skema->label() }}</small>
                            @endif
                        </td>
                        {{-- G2 (Batch 2, anonimitas pengusul dari
                             reviewer — WAJIB per konfirmasi LPPM
                             8 Des 2026): reviewer hanya melihat label
                             netral "Pengusul". --}}
                        <td class="text-center">{{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $proposal->nama_ketua }}</td>

                       <td class="text-center">
                            @php
                                $statusMap = [
                                    'Draft'               => ['class' => 'bg-warning text-dark', 'icon' => 'bi-pencil-square'],
                                    'Dikirim'             => ['class' => 'bg-secondary', 'icon' => 'bi-send'],
                                    'Perlu Direview'      => ['class' => 'bg-warning text-dark', 'icon' => 'bi-hourglass-split'],
                                    'Sedang Direview'     => ['class' => 'bg-info text-white', 'icon' => 'bi-search'],
                                    'Review Selesai'      => ['class' => 'bg-primary', 'icon' => 'bi-check-all'],
                                    // H4 (Batch 2): sudah diranking LPPM,
                                    // menunggu keputusan pendanaan Yayasan
                                    // — kuning seperti status menunggu
                                    // lainnya, bukan fallback gelap.
                                    'Menunggu Keputusan'  => ['class' => 'bg-warning text-dark', 'icon' => 'bi-hourglass-split'],
                                    // Hasil Revisi (L6 uji manual #20): ungu
                                    // eksplisit (#6f42c1, ungu Bootstrap) —
                                    // belum dipakai status lain; sebelumnya
                                    // jatuh ke fallback gelap (bg-dark).
                                    // Bootstrap tidak menyediakan utilitas
                                    // bg-purple, jadi warnanya lewat style.
                                    'Hasil Revisi'        => ['class' => 'text-white', 'style' => 'background-color: #6f42c1;', 'icon' => 'bi-arrow-clockwise'],
                                    'Lolos Verifikasi Fakultas' => ['class' => 'text-white', 'style' => 'background-color: #0f766e;', 'icon' => 'bi-patch-check'],
                                    'Revisi Verifikasi Fakultas' => ['class' => 'bg-warning text-dark', 'icon' => 'bi-pencil-square'],
                                    'Direvisi'            => ['class' => 'bg-danger', 'icon' => 'bi-exclamation-triangle'],
                                    'Disetujui'           => ['class' => 'bg-success', 'icon' => 'bi-check-circle'],
                                    'Ditolak'             => ['class' => 'bg-dark', 'icon' => 'bi-x-circle'],
                                ];
                                $currentStatus = $statusMap[$proposal->status] ?? ['class' => 'bg-dark', 'icon' => 'bi-info-circle'];
                            @endphp

                            {{-- Badge BOLEH melipat antar kata (UB5): class
                                 text-nowrap dihapus — dulu memaksa kolom
                                 Status ~170px dan mendorong tabel keluar
                                 layar; aturan global di layout sudah
                                 mengizinkan badge melipat. --}}
                            <span class="badge {{ $currentStatus['class'] }} px-2 py-2 rounded-pill shadow-sm" style="font-size: 0.7rem; letter-spacing: 0.2px; {{ $currentStatus['style'] ?? '' }}">
                                <i class="{{ $currentStatus['icon'] }} me-1"></i>
                                {{ strtoupper($proposal->status) }}
                            </span>
                        </td>

                      <td class="text-center">
                            <div class="d-flex flex-wrap gap-1 justify-content-center">
                                {{-- Detail Modal Trigger - Soft Green --}}
                                <button type="button" class="btn btn-md border-0 shadow-sm d-flex align-items-center justify-content-center"
                                        data-bs-toggle="modal" data-bs-target="#tinjauModal{{ $proposal->id }}"
                                        title="Lihat Detail"
                                        style="background-color: #e8f5e9; color: #2e7d32; width: 32px; height: 32px; border-radius: 10px;">
                                    <i class="bi bi-eye-fill fs-5"></i>
                                </button>

                                {{-- Download - Soft Blue --}}
                                @if ($proposal->file_path)
                                    <a href="{{ route('proposal.download', $proposal->id) }}"
                                    class="btn btn-md border-0 shadow-sm d-flex align-items-center justify-content-center"
                                    title="Download"
                                    style="background-color: #e3f2fd; color: #1565c0; width: 32px; height: 32px; border-radius: 10px;">
                                        <i class="bi bi-cloud-arrow-down-fill fs-5"></i>
                                    </a>


                                @endif

                               {{-- FITUR EDIT --}}
                                {{-- Jika dia pemilik proposal, tombol edit ditampilkan --}}
                                @if($proposal->user_id === Auth::user()->id)

                                    @php
                                        $isStatusEditable = in_array(
                                            $proposal->status,
                                            ['Draft', 'Dikirim', 'Direvisi']
                                        );
                                    @endphp

                                    @if($proposal->status === 'Draft' || ($isMasaHibah && $isStatusEditable))
                                        <a href="{{ route('proposal.edit', $proposal->id) }}"
                                        class="btn btn-md border-0 shadow-sm d-flex align-items-center justify-content-center"
                                        title="Edit Proposal"
                                        style="background-color: #fff9c4; color: #fbc02d; width: 32px; height: 32px; border-radius: 10px;">
                                            <i class="bi bi-pencil-square fs-5"></i>
                                        </a>
                                    @else
                                        <button type="button"
                                                onclick="ehibahAlert('Terkunci', 'Anda tidak dapat mengedit proposal pada status ini atau masa hibah telah berakhir.')"
                                                class="btn btn-md border-0 shadow-sm d-flex align-items-center justify-content-center"
                                                style="background-color: #f5f5f5; color: #bdbdbd; width: 32px; height: 32px; border-radius: 10px;">
                                            <i class="bi bi-pencil-square fs-5"></i>
                                        </button>
                                    @endif

                                @endif
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center py-4 text-muted">Tidak ada data proposal untuk tahun ini.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>


                                {{-- --- MODAL SECTION (DI LUAR CONTAINER) --- --}}
                                @foreach ($proposals as $proposal)
                                <div class="modal fade" id="tinjauModal{{ $proposal->id }}" tabindex="-1" aria-labelledby="tinjauModalLabel{{ $proposal->id }}" aria-hidden="true">
                                    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                                        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">

                                            {{-- Header: Nuansa Kuning Soft (Senada dengan Tombol Edit) --}}
                                            <div class="modal-header border-0 px-4 py-3" style="background-color: #fff9c4;">
                                                <h5 class="modal-title d-flex align-items-center" id="tinjauModalLabel{{ $proposal->id }}">
                                                    <div class="rounded-circle bg-white d-flex align-items-center justify-content-center shadow-sm me-2" style="width: 35px; height: 35px;">
                                                        <i class="bi bi-file-earmark-text text-warning"></i>
                                                    </div>
                                                    <span class="fw-bold" style="color: #827717; font-size: 1.1rem;">Detail & Pratinjau Proposal</span>
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>

                                            <div class="modal-body p-0">
                                                <div class="container-fluid p-0">
                                                    <div class="row g-0">
                                                        {{-- Panel Kiri: Informasi --}}
                                                        <div class="col-lg-4 bg-white p-4 border-end">
                                                            <div class="mb-4">
                                                                <label class="text-muted small fw-bold text-uppercase d-block mb-1" style="letter-spacing: 1px;">Judul</label>
                                                                <p class="fw-bold text-dark lh-sm" style="font-size: 1.05rem;">{{ $proposal->judul }}</p>
                                                            </div>

                                                            <div class="mb-4">
                                                                <label class="text-muted small fw-bold text-uppercase d-block mb-1" style="letter-spacing: 1px;">Ketua Pengaju</label>
                                                                <div class="d-flex align-items-center p-2 rounded-3 bg-light">
                                                                    <i class="bi bi-person-circle fs-4 text-primary me-2"></i>
                                                                    {{-- G2 (Batch 2, anonimitas pengusul dari
                                                                        reviewer): reviewer hanya melihat
                                                                        label netral "Pengusul". --}}
                                                                    <span class="fw-semibold text-secondary">{{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $proposal->nama_ketua }}</span>
                                                                </div>
                                                            </div>

                                                            <div class="mb-4">
                                                                <label class="text-muted small fw-bold text-uppercase d-block mb-2" style="letter-spacing: 1px;">Anggota Tim</label>
                                                                <div class="p-3 border-0 rounded-4 shadow-sm bg-light small">
                                                                    @if($proposal->sembunyikanPengusulDari(auth()->user()))
                                                                        <div class="text-center py-2 text-muted fst-italic">
                                                                            <i class="bi bi-person me-1"></i> Pengusul
                                                                        </div>
                                                                    @elseif(!empty($proposal->anggota) && is_array($proposal->anggota))
                                                                        <ul class="list-unstyled mb-0">
                                                                            @foreach($proposal->anggota as $nama)
                                                                                <li class="mb-2 d-flex align-items-start">
                                                                                    <i class="bi bi-check-circle-fill text-success me-2 mt-1"></i>
                                                                                    <span class="text-secondary fw-medium">{{ $nama }}</span>
                                                                                </li>
                                                                            @endforeach
                                                                        </ul>
                                                                    @else
                                                                        <div class="text-center py-2 text-muted fst-italic">
                                                                            <i class="bi bi-people me-1"></i> Tidak ada anggota
                                                                        </div>
                                                                    @endif
                                                                </div>
                                                            </div>

                                                            <div class="d-grid gap-2 mt-auto">
                                                                @if($proposal->file_path)
                                                                    <a href="{{ route('proposal.download', $proposal->id) }}" class="btn btn-primary border-0 py-2 shadow-sm" style="border-radius: 12px; background-color: #0d6efd;">
                                                                        <i class="bi bi-cloud-arrow-down-fill me-2"></i>Download File Asli
                                                                    </a>

                                                                @endif
                                                                <button type="button" class="btn btn-outline-secondary py-2" data-bs-dismiss="modal" style="border-radius: 12px;">Tutup</button>
                                                            </div>

                                                        </div>

                                                        {{-- Panel Kanan: Pratinjau Dokumen.
                                                             Panel ini hilang saat penulisan ulang
                                                             responsif 15 Des 2026 (e1cd83f) sehingga
                                                             modal hanya menampilkan panel kiri dan
                                                             area kanan kosong; dikembalikan 15 Des 2026. --}}
                                                        <div class="col-lg-8 p-0" style="background-color: #f1f3f4; min-height: 650px;">
                                                            @if($proposal->file_path)
                                                                @php $ekstensi = strtolower(pathinfo($proposal->file_path, PATHINFO_EXTENSION)); @endphp

                                                                @if($ekstensi === 'pdf')
                                                                    <iframe src="{{ route('proposal.preview', $proposal->id) }}#toolbar=0" width="100%" height="700px" style="border: none;" loading="lazy" title="Pratinjau {{ $proposal->judul }}"></iframe>
                                                                @elseif(in_array($ekstensi, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true))
                                                                    <div class="d-flex align-items-center justify-content-center h-100 p-4">
                                                                        <img src="{{ route('proposal.preview', $proposal->id) }}" alt="Pratinjau {{ $proposal->judul }}" class="img-fluid" style="max-height: 680px;">
                                                                    </div>
                                                                @else
                                                                    <div class="d-flex flex-column align-items-center justify-content-center h-100 p-5 text-center">
                                                                        <div class="bg-white p-4 rounded-circle shadow-sm mb-4">
                                                                            <i class="bi bi-file-earmark-word text-primary" style="font-size: 4rem;"></i>
                                                                        </div>
                                                                        <h5 class="fw-bold text-dark">Pratinjau Tidak Tersedia</h5>
                                                                        <p class="text-muted px-md-5">Berkas {{ strtoupper($ekstensi) }} tidak dapat ditampilkan langsung di browser. Silakan unduh untuk meninjau dokumen secara lengkap.</p>
                                                                        <a href="{{ route('proposal.download', $proposal->id) }}" class="btn btn-outline-primary rounded-pill px-4">
                                                                            <i class="bi bi-download me-2"></i>Unduh Sekarang
                                                                        </a>
                                                                    </div>
                                                                @endif
                                                            @else
                                                                <div class="d-flex flex-column align-items-center justify-content-center h-100 opacity-50" style="min-height: 650px;">
                                                                    <i class="bi bi-file-earmark-x display-1"></i>
                                                                    <p class="mt-2 fw-bold">Berkas tidak ditemukan</p>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach

                                {{-- Skrip pemindah modal ke <body> tidak lagi ditulis di sini: skrip
                                    global yang sama sudah ada di layouts/app.blade.php (B3, B10)
                                    dan berjalan untuk semua modal di semua halaman. --}}

                                @endsection
