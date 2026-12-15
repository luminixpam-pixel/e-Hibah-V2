
@extends('layouts.app')

@section('title', 'Proposal Direvisi')

@section('content')

<style>
    /* =====================================
       PROPOSAL DIREVISI - E-HIBAH STYLE
    ===================================== */

    .halaman-direvisi {
        width: 100%;
        min-width: 0;
        color: #374151;
    }

    .halaman-direvisi .main-card {
        background: #fff;
        border: 1px solid #e5eee7;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 4px 18px rgba(22, 101, 52, .06);
    }

    /* HEADER */
    .halaman-direvisi .page-title {
        color: #1f2937;
        font-size: 22px;
        font-weight: 750;
        margin-bottom: 6px;
    }

    .halaman-direvisi .page-subtitle {
        color: #6b7280;
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 22px;
    }

    /* PENCARIAN */
    .halaman-direvisi .search-wrapper {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 16px;
    }

    .halaman-direvisi .search-group {
        width: 100%;
        max-width: 360px;
    }

    .halaman-direvisi .search-group .input-group-text {
        background: #f8f9fa;
        border-color: #dce5df;
        color: #198754;
        border-radius: 8px 0 0 8px;
    }

    .halaman-direvisi .search-group .form-control {
        min-height: 40px;
        border-color: #dce5df;
        border-radius: 0 8px 8px 0;
        font-size: 13px;
        box-shadow: none;
    }

    .halaman-direvisi .search-group .form-control:focus {
        border-color: #198754;
        box-shadow: 0 0 0 3px rgba(25, 135, 84, .10);
    }

    /* TABEL */
    .halaman-direvisi .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #e9eee9;
        border-radius: 10px;
    }

    .halaman-direvisi .table {
        width: 100%;
        min-width: 850px;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }

    .halaman-direvisi .table thead th {
        background: #f8f9fa !important;
        color: #343a40 !important;
        font-size: 12px;
        font-weight: 700;
        text-align: center;
        padding: 13px 10px;
        border: none;
        border-bottom: 1px solid #dee2e6;
        vertical-align: middle;
        white-space: nowrap;
    }

    .halaman-direvisi .table tbody td {
        background: #fff;
        color: #495057;
        font-size: 12px;
        padding: 12px 10px;
        border: none;
        border-bottom: 1px solid #edf0f2;
        vertical-align: middle;
    }

    .halaman-direvisi .table tbody tr:hover td {
        background: #f0fdf4;
    }

    .halaman-direvisi .table tbody tr:last-child td {
        border-bottom: none;
    }

    /* JUDUL PROPOSAL */
    .halaman-direvisi .judul-proposal {
        min-width: 180px;
        color: #374151;
        font-weight: 600;
        line-height: 1.5;
        overflow-wrap: break-word;
        word-break: normal;
    }

    /* BADGE STATUS */
    .halaman-direvisi .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 9px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
        margin: 2px;
    }

    .halaman-direvisi .status-selesai {
        background: #d1e7dd;
        color: #146c43;
    }

    .halaman-direvisi .status-ditolak {
        background: #fce8e8;
        color: #b02a37;
    }

    .halaman-direvisi .status-direvisi {
        background: #fff3cd;
        color: #856404;
    }

    /* AKSI IKON */
    .halaman-direvisi .aksi-buttons {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 7px;
        flex-wrap: nowrap;
    }

    .halaman-direvisi .btn-icon {
        width: 34px;
        height: 34px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        border-radius: 8px;
        font-size: 15px;
        transition: all .2s ease;
    }

    .halaman-direvisi .btn-revisi-icon {
        background: #fff7df;
        color: #b7791f;
    }

    .halaman-direvisi .btn-download-icon {
        background: #eff6ff;
        color: #2563eb;
    }

    .halaman-direvisi .btn-preview-icon {
        background: #e8f5ec;
        color: #198754;
    }

    .halaman-direvisi .btn-icon:hover {
        transform: translateY(-2px);
        filter: brightness(.95);
    }

    /* HP */
    @media (max-width: 767.98px) {
        .halaman-direvisi .main-card {
            padding: 14px;
            border-radius: 12px;
        }

        .halaman-direvisi .page-title {
            font-size: 18px;
            line-height: 1.5;
        }

        .halaman-direvisi .page-subtitle {
            font-size: 12px;
            margin-bottom: 18px;
        }

        .halaman-direvisi .search-wrapper {
            justify-content: stretch;
        }

        .halaman-direvisi .search-group {
            max-width: 100%;
        }

        .halaman-direvisi .table {
            min-width: 850px;
        }

        .halaman-direvisi .table thead th {
            font-size: 11px;
            padding: 10px 8px;
        }

        .halaman-direvisi .table tbody td {
            font-size: 11px;
            padding: 9px 8px;
        }

        .halaman-direvisi .btn-icon {
            width: 31px;
            height: 31px;
            font-size: 14px;
        }

        .halaman-direvisi .status-badge {
            font-size: 10px;
            padding: 5px 7px;
        }
    }

    /* HP KECIL */
    @media (max-width: 400px) {
        .halaman-direvisi .main-card {
            padding: 11px;
        }

        .halaman-direvisi .page-title {
            font-size: 17px;
        }
    }
</style>

<div class="container-fluid px-0 py-3 halaman-direvisi">
    <div class="main-card">

        {{-- HEADER --}}
        <div class="mb-3">
            <h4 class="page-title">
                <i class="bi bi-pencil-square text-success me-2"></i>
                Daftar Proposal Direvisi — Universitas YARSI
            </h4>

            <p class="page-subtitle">
                Berikut daftar seluruh proposal yang Direvisi.
            </p>
        </div>

        {{-- PENCARIAN --}}
        <div class="search-wrapper">
            <div class="input-group search-group">
                <span class="input-group-text">
                    <i class="bi bi-search"></i>
                </span>

                <input type="text"
                    id="table-search"
                    class="form-control"
                    placeholder="Cari Judul Proposal atau Nama Dosen">
            </div>
        </div>

        {{-- TABEL --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th style="min-width: 190px;">Judul Proposal</th>
                        <th style="min-width: 130px;">Pengusul</th>
                        <th style="min-width: 130px;">Reviewer</th>
                        <th style="min-width: 160px;">Status Review</th>
                        <th style="min-width: 130px;">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($proposals as $index => $proposal)

                        @php
                            $judul = $proposal->judul ?? '-';

                            // Reviewer hanya melihat label netral Pengusul.
                            $pengusul = $proposal->sembunyikanPengusulDari(auth()->user())
                                ? 'Pengusul'
                                : ($proposal->user->name ?? '-');

                            // Nama reviewer hanya untuk role tertentu.
                            $bolehLihatNamaReviewer = in_array(
                                auth()->user()?->role,
                                ['admin', 'lppm', 'kepala_lppm'],
                                true
                            );

                            $namaReviewer = optional($proposal->reviewers ?? collect())
                                ->pluck('name')
                                ->implode(', ');

                            $reviewer = $bolehLihatNamaReviewer
                                ? ($namaReviewer ?: '-')
                                : ($namaReviewer ? 'Reviewer' : '-');

                            // Status review.
                            $statusReview = 'Selesai';

                            // Status proposal asli.
                            $statusProposal = $proposal->status ?? '-';
                        @endphp

                        <tr>
                            {{-- NOMOR --}}
                            <td class="text-center">
                                {{ $index + 1 }}
                            </td>

                            {{-- JUDUL --}}
                            <td>
                                <div class="judul-proposal">
                                    {{ $judul }}
                                </div>
                            </td>

                            {{-- PENGUSUL --}}
                            <td>{{ $pengusul }}</td>

                            {{-- REVIEWER --}}
                            <td>{{ $reviewer }}</td>

                            {{-- STATUS REVIEW --}}
                            <td class="text-center">
                                <span class="status-badge status-selesai">
                                    <i class="bi bi-check-circle-fill me-1"></i>
                                    {{ $statusReview }}
                                </span>

                                @if($statusProposal === 'Ditolak')
                                    <span class="status-badge status-ditolak">
                                        <i class="bi bi-x-circle-fill me-1"></i>
                                        Ditolak
                                    </span>
                                @elseif($statusProposal === 'Direvisi')
                                    <span class="status-badge status-direvisi">
                                        <i class="bi bi-pencil-fill me-1"></i>
                                        Direvisi
                                    </span>
                                @endif
                            </td>

                            {{-- AKSI IKON --}}
                            <td class="text-center">
                                <div class="aksi-buttons">

                                    {{-- REVISI: hanya pemilik proposal; admin
                                         tidak boleh mengedit pengajuan pengaju
                                         (keputusan 15 Des 2026) --}}
                                    @if((int) $proposal->user_id === (int) auth()->user()->id)
                                    <a href="{{ route('proposal.edit', $proposal->id) }}"
                                        class="btn btn-icon btn-revisi-icon"
                                        title="Revisi"
                                        aria-label="Revisi">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    @endif

                                    {{-- DOWNLOAD --}}
                                    <a href="{{ route('proposal.download', $proposal->id) }}"
                                        class="btn btn-icon btn-download-icon"
                                        title="Download"
                                        aria-label="Download">
                                        <i class="bi bi-download"></i>
                                    </a>

                                    {{-- PREVIEW --}}
                                    <button type="button"
                                        class="btn btn-icon btn-preview-icon"
                                        data-preview-url="{{ route('proposal.preview', $proposal->id) }}"
                                        data-previewable="{{ in_array(strtolower(pathinfo($proposal->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                                        data-preview-title="{{ $judul }}"
                                        data-download-url="{{ route('proposal.download', $proposal->id) }}"
                                        title="Preview"
                                        aria-label="Preview">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="bi bi-folder2-open fs-2 d-block mb-2"></i>
                                Belum ada proposal yang Direvisi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById('table-search');

    if (!searchInput) return;

    const rows = document.querySelectorAll(
        '.halaman-direvisi table tbody tr'
    );

    searchInput.addEventListener('keyup', function () {
        const term = this.value.toLowerCase();

        rows.forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(term)
                ? ''
                : 'none';
        });
    });
});
</script>
@endpush
