
@extends('layouts.app')

@section('title', 'Proposal Ditolak')

@section('content')

<style>
    /* =====================================
       PROPOSAL DITOLAK - E-HIBAH STYLE
    ===================================== */

    .halaman-ditolak {
        width: 100%;
        min-width: 0;
        color: #374151;
    }

    .halaman-ditolak .main-card {
        background: #fff;
        border: 1px solid #e5eee7;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 4px 18px rgba(22, 101, 52, .06);
    }

    /* HEADER */
    .halaman-ditolak .page-title {
        color: #1f2937;
        font-size: 22px;
        font-weight: 750;
        margin-bottom: 6px;
    }

    .halaman-ditolak .page-subtitle {
        color: #6b7280;
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 22px;
    }

    /* PENCARIAN */
    .halaman-ditolak .search-wrapper {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 16px;
    }

    .halaman-ditolak .search-group {
        width: 100%;
        max-width: 360px;
    }

    .halaman-ditolak .search-group .input-group-text {
        background: #f8f9fa;
        border-color: #dce5df;
        color: #198754;
        border-radius: 8px 0 0 8px;
    }

    .halaman-ditolak .search-group .form-control {
        min-height: 40px;
        border-color: #dce5df;
        border-radius: 0 8px 8px 0;
        font-size: 13px;
        box-shadow: none;
    }

    .halaman-ditolak .search-group .form-control:focus {
        border-color: #198754;
        box-shadow: 0 0 0 3px rgba(25, 135, 84, .10);
    }

    /* TABEL */
    .halaman-ditolak .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #e9eee9;
        border-radius: 10px;
    }

    .halaman-ditolak .table {
        width: 100%;
        min-width: 700px;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }

    .halaman-ditolak .table thead th {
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

    .halaman-ditolak .table tbody td {
        background: #fff;
        color: #495057;
        font-size: 12px;
        padding: 12px 10px;
        border: none;
        border-bottom: 1px solid #edf0f2;
        vertical-align: middle;
    }

    .halaman-ditolak .table tbody tr:hover td {
        background: #f0fdf4;
    }

    .halaman-ditolak .table tbody tr:last-child td {
        border-bottom: none;
    }

    /* JUDUL PROPOSAL */
    .halaman-ditolak .judul-proposal {
        min-width: 160px;
        color: #374151;
        font-weight: 600;
        line-height: 1.5;
        overflow-wrap: break-word;
        word-break: normal;
    }

    /* STATUS DITOLAK */
    .halaman-ditolak .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 10px;
        background: #fce8e8;
        color: #b02a37;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* AKSI IKON */
    .halaman-ditolak .aksi-buttons {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 7px;
        flex-wrap: nowrap;
    }

    .halaman-ditolak .btn-icon {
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

    .halaman-ditolak .btn-download-icon {
        background: #eff6ff;
        color: #2563eb;
    }

    .halaman-ditolak .btn-preview-icon {
        background: #e8f5ec;
        color: #198754;
    }

    .halaman-ditolak .btn-icon:hover {
        transform: translateY(-2px);
        filter: brightness(.95);
    }

    /* NAVIGASI */
    .halaman-ditolak .navigation-buttons {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: 18px;
    }

    .halaman-ditolak .navigation-buttons .btn {
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        padding: 8px 13px;
    }

    /* TABLET */
    @media (max-width: 991.98px) {
        .halaman-ditolak .main-card {
            padding: 18px;
        }

        .halaman-ditolak .page-title {
            font-size: 20px;
        }
    }

    /* HP */
    @media (max-width: 767.98px) {
        .halaman-ditolak .main-card {
            padding: 14px;
            border-radius: 12px;
        }

        .halaman-ditolak .page-title {
            font-size: 18px;
            line-height: 1.5;
        }

        .halaman-ditolak .page-subtitle {
            font-size: 12px;
            margin-bottom: 18px;
        }

        .halaman-ditolak .search-wrapper {
            justify-content: stretch;
        }

        .halaman-ditolak .search-group {
            max-width: 100%;
        }

        .halaman-ditolak .table {
            min-width: 700px;
        }

        .halaman-ditolak .table thead th {
            font-size: 11px;
            padding: 10px 8px;
        }

        .halaman-ditolak .table tbody td {
            font-size: 11px;
            padding: 9px 8px;
        }

        .halaman-ditolak .btn-icon {
            width: 31px;
            height: 31px;
            font-size: 14px;
        }

        .halaman-ditolak .navigation-buttons .btn {
            font-size: 10px;
            padding: 7px 9px;
        }
    }

    /* HP KECIL */
    @media (max-width: 400px) {
        .halaman-ditolak .main-card {
            padding: 11px;
        }

        .halaman-ditolak .page-title {
            font-size: 17px;
        }
    }
</style>

<div class="container-fluid px-0 py-3 halaman-ditolak">
    <div class="main-card">

        {{-- HEADER --}}
        <div class="mb-3">
            <h4 class="page-title">
                <i class="bi bi-x-circle-fill me-2" style="color:#dc3545;"></i>
                Daftar Proposal Ditolak — Universitas YARSI
            </h4>

            <p class="page-subtitle">
                Berikut daftar seluruh proposal yang Ditolak.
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
                        <th style="min-width: 100px;">Tanggal</th>
                        <th style="min-width: 120px;">Pengusul</th>
                        <th style="min-width: 200px;">Judul Proposal</th>
                        <th style="min-width: 100px;">Status</th>
                        <th style="min-width: 90px;">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($proposals as $index => $proposal)

                        @php
                            // Reviewer hanya melihat label netral Pengusul.
                            $pengusul = $proposal->sembunyikanPengusulDari(auth()->user())
                                ? 'Pengusul'
                                : ($proposal->user->name ?? '-');

                            $judul = $proposal->judul ?? '-';

                            $tanggal = $proposal->updated_at?->format('d M Y')
                                ?? ($proposal->created_at?->format('d M Y') ?? '-');
                        @endphp

                        <tr>
                            {{-- NOMOR --}}
                            <td class="text-center">
                                {{ $index + 1 }}
                            </td>

                            {{-- TANGGAL --}}
                            <td class="text-center text-nowrap">
                                {{ $tanggal }}
                            </td>

                            {{-- PENGUSUL --}}
                            <td>
                                {{ $pengusul }}
                            </td>

                            {{-- JUDUL --}}
                            <td>
                                <div class="judul-proposal">
                                    {{ $judul }}
                                </div>
                            </td>

                            {{-- STATUS --}}
                            <td class="text-center">
                                <span class="status-badge">
                                    <i class="bi bi-x-circle-fill me-1"></i>
                                    Ditolak
                                </span>
                            </td>

                            {{-- AKSI --}}
                            <td class="text-center">
                                <div class="aksi-buttons">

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
                                Belum ada proposal yang ditolak.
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
        '.halaman-ditolak table tbody tr'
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
