
@extends('layouts.app')

@section('title', 'Proposal Disetujui')

@section('content')

<style>
    /* =====================================
       PROPOSAL DISETUJUI - E-HIBAH STYLE
    ===================================== */

    .halaman-disetujui {
        width: 100%;
        min-width: 0;
        color: #374151;
    }

    .halaman-disetujui .main-card {
        background: #fff;
        border: 1px solid #e5eee7;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 4px 18px rgba(22, 101, 52, .06);
    }

    .halaman-disetujui .page-title {
        color: #1f2937;
        font-size: 22px;
        font-weight: 750;
        margin-bottom: 6px;
    }

    .halaman-disetujui .page-subtitle {
        color: #6b7280;
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 22px;
    }

    /* PENCARIAN */
    .halaman-disetujui .search-wrapper {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 16px;
    }

    .halaman-disetujui .search-group {
        width: 100%;
        max-width: 360px;
    }

    .halaman-disetujui .search-group .input-group-text {
        background: #f8f9fa;
        border-color: #dce5df;
        color: #198754;
        border-radius: 8px 0 0 8px;
    }

    .halaman-disetujui .search-group .form-control {
        min-height: 40px;
        border-color: #dce5df;
        border-radius: 0 8px 8px 0;
        font-size: 13px;
        box-shadow: none;
    }

    .halaman-disetujui .search-group .form-control:focus {
        border-color: #198754;
        box-shadow: 0 0 0 3px rgba(25, 135, 84, .10);
    }

    /* TABEL */
    .halaman-disetujui .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #e9eee9;
        border-radius: 10px;
    }

    .halaman-disetujui .table {
        width: 100%;
        min-width: 850px;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }

    .halaman-disetujui .table thead th {
        background: #f8f9fa !important;
        color: #343a40 !important;
        font-size: 12px;
        font-weight: 700;
        text-align: center;
        padding: 13px 9px;
        border: none;
        border-bottom: 1px solid #dee2e6;
        vertical-align: middle;
        white-space: nowrap;
    }

    .halaman-disetujui .table tbody td {
        background: #fff;
        color: #495057;
        font-size: 12px;
        padding: 12px 9px;
        border: none;
        border-bottom: 1px solid #edf0f2;
        vertical-align: middle;
    }

    .halaman-disetujui .table tbody tr:hover td {
        background: #f0fdf4;
    }

    .halaman-disetujui .table tbody tr:last-child td {
        border-bottom: none;
    }

    .halaman-disetujui .judul-proposal {
        min-width: 150px;
        font-weight: 600;
        color: #374151;
        line-height: 1.5;
        overflow-wrap: break-word;
        word-break: normal;
    }

    .halaman-disetujui .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 10px;
        background: #d1e7dd;
        color: #146c43;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        white-space: normal;
    }

    /* AKSI IKON */
    .halaman-disetujui .aksi-disetujui {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 7px;
        flex-wrap: nowrap;
    }

    .halaman-disetujui .btn-icon {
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

    .halaman-disetujui .btn-download-icon {
        background: #eff6ff;
        color: #2563eb;
    }

    .halaman-disetujui .btn-preview-icon {
        background: #e8f5ec;
        color: #198754;
    }

    .halaman-disetujui .btn-icon:hover {
        transform: translateY(-2px);
        filter: brightness(.95);
    }

    .halaman-disetujui .btn-no-file {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: #f8f9fa;
        color: #9ca3af;
        border: 1px solid #e5e7eb;
        cursor: not-allowed;
    }

    /* NAVIGASI */
    .halaman-disetujui .navigation-buttons {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: 18px;
    }

    .halaman-disetujui .navigation-buttons .btn {
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        padding: 8px 13px;
    }

    /* TABLET */
    @media (max-width: 991.98px) {
        .halaman-disetujui .main-card {
            padding: 18px;
        }

        .halaman-disetujui .page-title {
            font-size: 20px;
        }

        .halaman-disetujui .table {
            min-width: 850px;
        }
    }

    /* HP */
    @media (max-width: 767.98px) {
        .halaman-disetujui .main-card {
            padding: 14px;
            border-radius: 12px;
        }

        .halaman-disetujui .page-title {
            font-size: 18px;
            line-height: 1.5;
        }

        .halaman-disetujui .page-subtitle {
            font-size: 12px;
            margin-bottom: 18px;
        }

        .halaman-disetujui .search-wrapper {
            justify-content: stretch;
        }

        .halaman-disetujui .search-group {
            max-width: 100%;
        }

        .halaman-disetujui .table {
            min-width: 850px;
        }

        .halaman-disetujui .table thead th {
            font-size: 11px;
            padding: 10px 8px;
        }

        .halaman-disetujui .table tbody td {
            font-size: 11px;
            padding: 9px 8px;
        }

        .halaman-disetujui .btn-icon,
        .halaman-disetujui .btn-no-file {
            width: 31px;
            height: 31px;
            font-size: 14px;
        }

        .halaman-disetujui .navigation-buttons .btn {
            font-size: 10px;
            padding: 7px 9px;
        }
    }

    @media (max-width: 400px) {
        .halaman-disetujui .main-card {
            padding: 11px;
        }

        .halaman-disetujui .page-title {
            font-size: 17px;
        }
    }
</style>

@php
    /**
     * Fallback proposal disetujui:
     * menggunakan status atau status pendanaan jika data utama kosong.
     */

    $authUser = auth()->user();
    $currentRole = $role ?? ($authUser->role ?? null);

    $proposals = $proposals ?? collect();

    $isEmpty = false;

    if (is_object($proposals) && method_exists($proposals, 'count')) {
        $isEmpty = ($proposals->count() == 0);
    } else {
        $isEmpty = (count($proposals) == 0);
    }

    if ($isEmpty) {
        $pendanaanCols = [
            'status_pendanaan',
            'status_pendanaan_admin',
            'status_pendanaan_final',
            'keputusan_pendanaan',
            'status_keputusan',
        ];

        $q = \App\Models\Proposal::query()
            ->with(['user', 'reviewers'])
            ->where(function ($qq) use ($pendanaanCols) {
                $qq->where('status', 'Disetujui');

                foreach ($pendanaanCols as $col) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('proposals', $col)) {
                        $qq->orWhere($col, 'Disetujui');
                    }
                }
            });

        if ($currentRole === 'reviewer') {
            $q->whereHas('reviewers', function ($r) use ($authUser) {
                $r->where('users.id', $authUser->id);
            });
        } elseif ($currentRole !== 'admin') {
            $q->where(function ($u) use ($authUser) {
                $u->where('user_id', $authUser->id);

                if (!empty($authUser->username)) {
                    $u->orWhere('user_id', $authUser->username);
                }
            });
        }

        $proposals = $q->latest()->get();
    }
@endphp

<div class="container-fluid px-0 mt-3 halaman-disetujui">
    <div class="main-card">

        {{-- HEADER --}}
        <div class="mb-3">
            <h4 class="page-title">
                <i class="bi bi-check-circle-fill text-success me-2"></i>
                Daftar Proposal Yang Disetujui — Universitas YARSI
            </h4>

            <p class="page-subtitle">
                Berikut daftar proposal yang telah Disetujui
                setelah proses review selesai.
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
                        <th style="width: 45px;">No</th>
                        <th style="min-width: 110px;">No. Pengajuan</th>
                        <th style="min-width: 90px;">Tanggal</th>
                        <th style="min-width: 100px;">Pengusul</th>
                        <th style="min-width: 180px;">Judul Proposal</th>
                        <th style="min-width: 100px;">Reviewer</th>
                        <th style="min-width: 90px;">Status</th>
                        <th style="min-width: 90px;">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($proposals as $index => $proposal)

                        @php
                            // Anonimitas pengusul untuk reviewer.
                            $pengusul = $proposal->sembunyikanPengusulDari(auth()->user())
                                ? 'Pengusul'
                                : ($proposal->user->name ?? '-');

                            $judul = $proposal->judul ?? '-';
                            $tanggal = $proposal->created_at?->format('d M Y') ?? '-';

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

                            // Prioritaskan status pendanaan jika tersedia.
                            $status = $proposal->status ?? '-';

                            $pendanaanCols = [
                                'status_pendanaan',
                                'status_pendanaan_admin',
                                'status_pendanaan_final',
                                'keputusan_pendanaan',
                                'status_keputusan',
                            ];

                            foreach ($pendanaanCols as $col) {
                                if (
                                    \Illuminate\Support\Facades\Schema::hasColumn('proposals', $col)
                                    && !empty($proposal->{$col})
                                ) {
                                    $status = $proposal->{$col};
                                    break;
                                }
                            }
                        @endphp

                        <tr>
                            <td class="text-center">
                                {{ $index + 1 }}
                            </td>

                            {{-- NO PENGAJUAN --}}
                            <td class="text-center">
                                <span class="fw-semibold">
                                    {{ $proposal->no_pengajuan ?? '—' }}
                                </span>
                            </td>

                            {{-- TANGGAL --}}
                            <td class="text-center text-nowrap">
                                {{ $tanggal }}
                            </td>

                            {{-- PENGUSUL --}}
                            <td>{{ $pengusul }}</td>

                            {{-- JUDUL --}}
                            <td>
                                <div class="judul-proposal">
                                    {{ $judul }}
                                </div>
                            </td>

                            {{-- REVIEWER --}}
                            <td>{{ $reviewer }}</td>

                            {{-- STATUS --}}
                            <td class="text-center">
                                <span class="status-badge">
                                    {{ \App\Models\Proposal::labelStatusDari($status) }}
                                </span>
                            </td>

                            {{-- AKSI IKON --}}
                            <td class="text-center">
                                <div class="aksi-disetujui">

                                    @if($proposal->file_path)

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

                                    @else

                                        <span class="btn-no-file"
                                            title="Tidak ada file"
                                            aria-label="Tidak ada file">
                                            <i class="bi bi-file-earmark-x"></i>
                                        </span>

                                    @endif

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-folder2-open fs-2 d-block mb-2"></i>
                                Belum ada proposal yang disetujui.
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

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById('table-search');

    if (!searchInput) return;

    const rows = document.querySelectorAll('.halaman-disetujui table tbody tr');

    searchInput.addEventListener('keyup', function () {
        const term = this.value.toLowerCase();

        rows.forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(term) ? '' : 'none';
        });
    });
});
</script>
@endpush
