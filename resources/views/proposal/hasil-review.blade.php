@extends('layouts.app')

@section('content')

<style>
    .page-title {
        font-weight: 700;
        font-size: 22px;
        color: #2d2d2d;
    }

    .table thead th {
        background: #f8f9fa !important;
        font-weight: 600;
    }

    .btn-action {
        padding: 6px 14px;
        border-radius: 6px;
        font-size: 14px;
    }

    .page-subtitle {
        font-size: 15px;
        color: #6c757d;
    }

/* =========================================
   E-HIBAH - HASIL REVIEW PROPOSAL
   ========================================= */

/* Judul dan deskripsi */
.page-title {
    color: #176b3a;
    font-size: 23px;
    font-weight: 800;
    line-height: 1.4;
}

.page-subtitle {
    color: #6b7280;
    font-size: 14px;
    line-height: 1.7;
}

.page-subtitle a {
    color: #176b3a;
    font-weight: 600;
    text-decoration: none;
}

.page-subtitle a:hover {
    text-decoration: underline;
}

/* Area pencarian */
#table-search {
    height: 43px;
    border: 1px solid #d5e9da;
    border-radius: 0 9px 9px 0;
    font-size: 13px;
}

#table-search:focus {
    border-color: #26834b;
    box-shadow: 0 0 0 3px rgba(38, 131, 75, 0.12);
}

.container.mt-4 .input-group {
    max-width: 380px;
    border-radius: 9px;
}

.container.mt-4 .input-group-text {
    background: #e8f5ec;
    color: #176b3a;
    border: 1px solid #d5e9da;
    border-radius: 9px 0 0 9px;
}

/* Pembungkus tabel */
.table-responsive {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    border: 1px solid #e2eee5;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 5px 18px rgba(23, 107, 58, 0.07);
    -webkit-overflow-scrolling: touch;
}

/* Tabel */
.table-responsive .table {
    width: 100%;
    min-width: 850px;
    margin-bottom: 0;
    background: #fff;
}

.table thead th {
    background: #e8f5ec !important;
    color: #176b3a;
    border-color: #d5e9da;
    font-size: 12px;
    font-weight: 700;
    padding: 14px 12px;
    vertical-align: middle;
    white-space: nowrap;
}

.table tbody td {
    color: #374151;
    border-color: #edf3ee;
    padding: 13px 12px;
    font-size: 13px;
    vertical-align: middle;
}

.table-hover tbody tr:hover {
    background: #f2faf4;
}

/* Judul proposal */
.table tbody td:nth-child(2) {
    min-width: 200px;
    line-height: 1.6;
    font-weight: 500;
}

/* Pengusul dan reviewer */
.table tbody td:nth-child(3),
.table tbody td:nth-child(4) {
    min-width: 125px;
    overflow-wrap: break-word;
}

/* Badge hasil revisi */
.table .badge {
    background: #6f42c1 !important;
    color: #fff;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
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

.table .btn-primary {
    background: #176b3a;
    border-color: #176b3a;
}

.table .btn-primary:hover {
    background: #10552d;
    border-color: #10552d;
    transform: translateY(-1px);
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

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (min-width: 768px) and (max-width: 991.98px) {
    .container.mt-4 {
        padding-left: 15px;
        padding-right: 15px;
    }

    .page-title {
        font-size: 21px;
    }

    .table-responsive .table {
        min-width: 850px;
    }
}

/* =========================================
   RESPONSIVE HP
   ========================================= */

@media (max-width: 767.98px) {
    .container.mt-4 {
        margin-top: 15px !important;
        padding-left: 10px;
        padding-right: 10px;
    }

    .page-title {
        font-size: 19px;
    }

    .page-subtitle {
        font-size: 12px;
        line-height: 1.6;
        margin-bottom: 15px !important;
    }

    /* Pencarian memenuhi layar */
    .container.mt-4 > .d-flex.justify-content-end {
        width: 100%;
    }

    .container.mt-4 .input-group {
        width: 100%;
        max-width: 100% !important;
    }

    #table-search {
        min-width: 0;
        font-size: 12px;
    }

    /* Tabel dapat digeser ke kanan-kiri */
    .table-responsive .table {
        min-width: 850px;
    }

    .table thead th {
        padding: 11px 9px;
        font-size: 11px;
    }

    .table tbody td {
        padding: 10px 9px;
        font-size: 12px;
    }

    /* Tombol aksi tetap rapi */
    .btn-action {
        padding: 7px 10px;
        font-size: 11px;
    }
}

/* HP kecil */
@media (max-width: 380px) {
    .page-title {
        font-size: 17px;
    }

    .page-subtitle {
        font-size: 11px;
    }

    .container.mt-4 {
        padding-left: 8px;
        padding-right: 8px;
    }
}

</style>

<div class="container mt-4">

    {{-- TITLE --}}
    <h4 class="page-title mb-1"> Hasil Review Proposal — Universitas YARSI</h4>
    {{-- M2/M3 (uji manual #20): subjudul lama ("daftar seluruh
         proposal yang telah selesai direview") salah arah — halaman
         ini HANYA memuat proposal berstatus Hasil Revisi (query
         ProposalController::hasilRevisi, sengaja tidak diubah),
         sementara rangkuman pendanaan dicatat di /proposal-selesai. --}}
    <p class="page-subtitle mb-4">Halaman ini hanya memuat proposal berstatus Hasil Revisi — proposal yang sudah direvisi pengaju dan dikirim kembali untuk dinilai ulang. @if(auth()->user()?->role === 'admin') Rangkuman pendanaan dicatat di <a href="{{ route('monitoring.reviewSelesai') }}">Proposal Selesai</a>. @endif</p>

    {{-- 🔍 SEARCH --}}
    <div class="d-flex justify-content-end mb-3">
        <div class="input-group" style="max-width: 320px;">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" id="table-search" class="form-control"
                   placeholder="Cari Judul Proposal atau Nama Dosen">
        </div>
    </div>

    {{-- TABLE --}}
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle shadow-sm">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Judul Proposal</th>
                    <th>Pengusul</th>
                    <th>Reviewer</th>
                    <th>Status Review</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($proposals as $i => $proposal)
                    <tr>
                        <td>{{ $i + 1 }}</td>

                        <td>{{ $proposal->judul ?? '-' }}</td>

                        {{-- Pengusul
                             G2 (Batch 2, anonimitas pengusul dari
                             reviewer — WAJIB per konfirmasi LPPM
                             8 Des 2026): reviewer hanya melihat label
                             netral "Pengusul". Peran lain tetap
                             melihat nama pengusul. --}}
                        <td>
                            {{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : ($proposal->user->name ?? ($proposal->nama_ketua ?? '-')) }}
                        </td>

                        {{-- Reviewer
                             G1 (Batch 1): nama reviewer disembunyikan dari
                             pengusul — hanya label netral "Reviewer".
                             Batch 1b: diperluas — identitas reviewer hanya
                             untuk LPPM/admin (rapat 7 Des); sesama reviewer
                             juga hanya melihat label netral. --}}
                        <td>
                            @php
                                $reviewerNames = '-';
                                $bolehLihatNamaReviewer = in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true);
                                if (! $bolehLihatNamaReviewer) {
                                    $reviewerNames = !empty($proposal->reviewers) && $proposal->reviewers->count() > 0 ? 'Reviewer' : '-';
                                } elseif (!empty($proposal->reviewers) && $proposal->reviewers->count() > 0) {
                                    $reviewerNames = $proposal->reviewers->pluck('name')->implode(', ');
                                }
                            @endphp
                            {{ $reviewerNames }}
                        </td>

                        {{-- Status --}}
                        <td>
                            {{-- Badge Hasil Revisi (L6 uji manual #20):
                                 ungu eksplisit (#6f42c1), sama seperti di
                                 daftar proposal — sebelumnya hijau
                                 (bg-success) di sini padahal gelap di
                                 daftar, jadi satu label punya dua warna. --}}
                            <span class="badge text-white" style="background-color: #6f42c1;">Hasil Revisi</span>
                        </td>

                        {{-- Aksi --}}
                        <td>
                            <a href="{{ route('proposal.download', $proposal->id) }}" class="btn btn-primary btn-action">
                                <i class="bi bi-download"></i> Download
                            </a>

                            <button type="button" class="btn btn-primary btn-action" data-preview-url="{{ route('proposal.preview', $proposal->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($proposal->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}" data-preview-title="{{ $proposal->judul ?? '-' }}" data-download-url="{{ route('proposal.download', $proposal->id) }}">
                                <i class="bi bi-eye"></i> Preview
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">
                            Belum ada data hasil revisi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>



</div>

@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById('table-search');
    if (!searchInput) return;

    const rows = document.querySelectorAll('table tbody tr');

    searchInput.addEventListener('keyup', function () {
        const term = this.value.toLowerCase();

        rows.forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(term) ? '' : 'none';
        });
    });
});
</script>
@endpush
