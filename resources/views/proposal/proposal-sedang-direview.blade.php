
@extends('layouts.app')

@section('content')

<div class="container mt-4 halaman-daftar-review">

    <h4 class="page-title mb-1">
        Daftar Proposal Sedang Direview — Universitas YARSI
    </h4>

    <p class="page-subtitle mb-4">
        Berikut daftar seluruh proposal yang sedang proses penilaian.
    </p>

    {{-- PENCARIAN --}}
    <div class="d-flex justify-content-end mb-3">
        <div class="input-group" style="max-width: 320px;">
            <span class="input-group-text">
                <i class="bi bi-search"></i>
            </span>
            <input
                type="text"
                id="table-search"
                class="form-control"
                placeholder="Cari Judul atau Nama..."
            >
        </div>
    </div>

    {{-- TABEL DAFTAR PROPOSAL --}}
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle shadow-sm">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Reviewer</th>
                    <th>Progress</th>
                    <th>Pengusul</th>
                    <th>Judul Proposal</th>
                    <th>Tenggat</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($proposals as $index => $proposal)

                    @php
                        // Mengambil ID asli dari database
                        $user = auth()->user();
                        $currentUserId = $user->getAttributes()['id'] ?? $user->id;

                        $reviewers = $proposal->reviewers ?? collect();

                        // Konversi ID reviewer menjadi string
                        $assignedIds = $reviewers
                            ->pluck('id')
                            ->map(fn($id) => (string) $id)
                            ->toArray();

                        $isAssignedReviewer = in_array(
                            (string) $currentUserId,
                            $assignedIds
                        );

                        // Sudah menilai putaran berjalan: tombol Beri
                        // Review tidak boleh aktif lagi (16 Des 2026).
                        $sudahMenilai = ($proposal->reviews ?? collect())
                            ->where('putaran', $proposal->putaran_review)
                            ->where('reviewer_id', $currentUserId)
                            ->isNotEmpty();

                        // Perhitungan progress review
                        $totalReviewer = $reviewers->count();

                        $doneReviewer = ($proposal->reviews ?? collect())
                            ->pluck('reviewer_id')
                            ->unique()
                            ->count();

                        // Tenggat review
                        $deadline = $proposal->review_deadline
                            ? \Carbon\Carbon::parse($proposal->review_deadline)
                            : null;

                        // Nama reviewer hanya dapat dilihat oleh
                        // admin, lppm, dan kepala_lppm
                        $bolehLihatNamaReviewer = in_array(
                            auth()->user()?->role,
                            ['admin', 'lppm', 'kepala_lppm'],
                            true
                        );
                    @endphp

                    <tr>
                        {{-- NOMOR --}}
                        <td>
                            {{ $index + 1 }}
                        </td>

                        {{-- REVIEWER --}}
                        <td>
                            @foreach($reviewers as $rev)
                                <span class="badge badge-reviewer small">
                                    <i class="bi bi-person"></i>
                                    {{ $bolehLihatNamaReviewer ? $rev->name : 'Reviewer' }}
                                </span>
                            @endforeach
                        </td>

                        {{-- PROGRESS --}}
                        <td class="text-center">
                            <span class="badge bg-info">
                                {{ $doneReviewer }}/{{ $totalReviewer }}
                            </span>
                        </td>

                        {{-- PENGUSUL --}}
                        {{-- Identitas pengusul disembunyikan dari reviewer --}}
                        <td>
                            {{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $proposal->nama_ketua }}
                        </td>

                        {{-- JUDUL PROPOSAL --}}
                        <td>
                            {{ $proposal->judul }}
                        </td>

                        {{-- TENGGAT --}}
                        <td>
                            @if($deadline)
                                <div class="small">
                                    <strong>
                                        {{ $deadline->format('d M Y') }}
                                    </strong>
                                    <br>
                                    <span class="text-muted">
                                        {{ $deadline->format('H:i') }}
                                    </span>
                                </div>
                            @else
                                -
                            @endif
                        </td>

                        {{-- AKSI --}}
                        <td class="text-center">

                            @if(auth()->user()->role === 'reviewer')

                                @if($isAssignedReviewer && $sudahMenilai)

                                    <button type="button" class="btn btn-outline-success btn-sm w-100" disabled title="Sudah dinilai, menunggu reviewer lain">
                                        <i class="bi bi-check-circle-fill"></i>
                                        Selesai
                                    </button>
                                    <div class="text-muted small mt-1">Menunggu reviewer lain</div>

                                @elseif($isAssignedReviewer)

                                    <a
                                        href="{{ route('reviewer.isi-review', $proposal->id) }}"
                                        class="btn btn-success btn-sm w-100 shadow-sm"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                        Beri Review
                                    </a>

                                @else

                                    <span class="text-muted x-small italic d-block">
                                        Bukan tugas Anda
                                    </span>

                                    {{-- Informasi debug tetap dipertahankan --}}
                                    <div style="font-size: 8px; color: red;">
                                        ID: {{ $currentUserId }} |
                                        List: {{ implode(',', $assignedIds) }}
                                    </div>

                                @endif

                            @elseif(in_array(auth()->user()->role, ['admin', 'lppm'], true))

                                <a
                                    href="{{ route('monitoring.proposalPerluDireview') }}#proposal-{{ $proposal->id }}"
                                    class="btn btn-primary btn-sm w-100 shadow-sm mb-2"
                                >
                                    <i class="bi bi-pencil-square"></i>
                                    Ubah Reviewer &amp; Tenggat
                                </a>
                                {{-- Ubah tenggat langsung (uji manual menyeluruh
                                     butir 29): form terlihat tanpa pindah halaman,
                                     memakai endpoint perpanjangTenggat yang sama. --}}
                                <form action="{{ route('proposal.perpanjangTenggat', $proposal->id) }}" method="POST">
                                    @csrf
                                    <label class="small fw-bold text-muted d-block text-start">Tenggat Penilaian Baru</label>
                                    <input type="datetime-local" name="review_deadline"
                                           class="form-control form-control-sm mb-1"
                                           value="{{ old('review_deadline', $deadline ? $deadline->format('Y-m-d\TH:i') : '') }}"
                                           min="{{ now()->format('Y-m-d\TH:i') }}"
                                           max="{{ now()->addYears(2)->format('Y-m-d\TH:i') }}" required>
                                    <button type="submit" class="btn btn-outline-primary btn-sm w-100 fw-bold">Simpan Tenggat Baru</button>
                                </form>

                            @else

                                <a
                                    href="{{ route('monitoring.proposalPerluDireview') }}#proposal-{{ $proposal->id }}"
                                    class="btn btn-outline-secondary btn-sm w-100 shadow-sm"
                                >
                                    Lihat Antrean
                                </a>

                            @endif

                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="text-center py-4">
                            Tidak ada data proposal sedang direview.
                        </td>
                    </tr>

                @endforelse
            </tbody>
        </table>
    </div>

</div>

@endsection


{{-- =====================================
     CSS TEMA E-HIBAH
===================================== --}}
@push('styles')
<style>

/* =====================================
   DAFTAR PROPOSAL REVIEW E-HIBAH
===================================== */

.halaman-daftar-review {
    color: #495057;
}

/* JUDUL HALAMAN */
.halaman-daftar-review .page-title {
    font-weight: 700;
    font-size: 22px;
    color: #216b45;
    letter-spacing: -0.3px;
}

.halaman-daftar-review .page-subtitle {
    font-size: 13px;
    color: #64748b;
    line-height: 1.5;
}

/* PENCARIAN */
.halaman-daftar-review #table-search {
    border: 1px solid #dce8df;
    border-radius: 0 9px 9px 0;
    font-size: 13px;
}

.halaman-daftar-review .input-group-text {
    background: #e8f5ed;
    color: #198754;
    border: 1px solid #dce8df;
    border-radius: 9px 0 0 9px;
}

.halaman-daftar-review #table-search:focus {
    border-color: #198754;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.12);
}

/* PEMBUNGKUS TABEL */
.halaman-daftar-review .table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 14px;
    border: 1px solid #dcebe1;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
}

/* TABEL */
.halaman-daftar-review .table {
    width: 100%;
    min-width: 850px;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
    table-layout: auto;
    background: #fff;
}

/* HEADER TABEL */
.halaman-daftar-review .table thead th {
    background-color: #e8f5ed !important;
    color: #216b45 !important;
    font-size: 14px;
    font-weight: 700;
    text-align: center;
    vertical-align: middle;
    padding: 13px 12px !important;
    border: none;
    border-right: 1px solid #d9e9df;
    border-bottom: 1px solid #d9e9df;
    white-space: nowrap;
}

.halaman-daftar-review .table thead th:last-child {
    border-right: none;
}

/* ISI TABEL */
.halaman-daftar-review .table tbody td {
    background: #fff !important;
    color: #495057;
    font-size: 13px;
    padding: 13px 12px !important;
    vertical-align: middle;
    border: none;
    border-right: 1px solid #edf1ee;
    border-bottom: 1px solid #edf1ee;
}

.halaman-daftar-review .table tbody td:last-child {
    border-right: none;
}

.halaman-daftar-review .table tbody tr:last-child td {
    border-bottom: none;
}

/* HOVER TABEL */
.halaman-daftar-review .table.table-hover tbody tr:hover td {
    background: #f5fbf7 !important;
}

/* NOMOR URUT */
.halaman-daftar-review .table tbody td:first-child {
    color: #198754;
    font-weight: 700;
    text-align: center;
}

/* BADGE REVIEWER */
.halaman-daftar-review .badge-reviewer {
    display: block;
    width: 100%;
    padding: 6px 9px;
    margin-bottom: 4px;
    background: #d9f2e2;
    color: #198754;
    border: 1px solid #c5e8d1;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
    text-align: left;
}

/* PROGRESS REVIEW */
.halaman-daftar-review .table .badge.bg-info {
    background: #e0f2fe !important;
    color: #0369a1 !important;
    border: 1px solid #bae6fd;
    border-radius: 20px;
    padding: 6px 11px;
    font-size: 11px;
}

/* TENGGAT */
.halaman-daftar-review .table tbody td .small strong {
    color: #216b45;
    font-size: 12px;
}

/* TOMBOL AKSI */
.halaman-daftar-review .table .btn {
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
    padding: 7px 10px;
    transition: all 0.2s ease;
}

/* TOMBOL BERI REVIEW */
.halaman-daftar-review .table .btn-success {
    background: #198754;
    border-color: #198754;
}

.halaman-daftar-review .table .btn-success:hover {
    background: #146c43;
    border-color: #146c43;
    transform: translateY(-1px);
}

/* TOMBOL UBAH REVIEWER */
.halaman-daftar-review .table .btn-primary {
    background: #198754;
    border-color: #198754;
}

.halaman-daftar-review .table .btn-primary:hover {
    background: #146c43;
    border-color: #146c43;
}

/* TOMBOL LIHAT ANTREAN */
.halaman-daftar-review .table .btn-outline-secondary {
    color: #198754;
    border-color: #b9d9c2;
}

.halaman-daftar-review .table .btn-outline-secondary:hover {
    background: #e8f5ed;
    color: #216b45;
    border-color: #198754;
}

/* BARIS KOSONG */
.halaman-daftar-review .table tbody td[colspan] {
    color: #64748b;
    background: #fff !important;
    padding: 25px !important;
}

/* =====================================
   RESPONSIVE HP
===================================== */

@media (max-width: 767.98px) {

    .halaman-daftar-review {
        max-width: 100%;
        padding-left: 10px;
        padding-right: 10px;
        margin-top: 15px !important;
    }

    .halaman-daftar-review .page-title {
        font-size: 18px;
        line-height: 1.4;
    }

    .halaman-daftar-review .page-subtitle {
        font-size: 12px;
    }

    .halaman-daftar-review .table-responsive {
        border-radius: 10px;
    }

    .halaman-daftar-review .table {
        min-width: 850px;
    }

    .halaman-daftar-review .table thead th {
        font-size: 12px;
        padding: 11px 9px !important;
    }

    .halaman-daftar-review .table tbody td {
        font-size: 12px;
        padding: 11px 9px !important;
    }

    .halaman-daftar-review .badge-reviewer {
        font-size: 10px;
    }

    .halaman-daftar-review .table .btn {
        font-size: 10px;
        padding: 6px 8px;
    }

    .halaman-daftar-review .d-flex.justify-content-end {
        justify-content: stretch !important;
    }

    .halaman-daftar-review .d-flex.justify-content-end .input-group {
        max-width: 100% !important;
        width: 100%;
    }
}

/* =====================================
   RESPONSIVE TABLET
===================================== */

@media (min-width: 768px) and (max-width: 991.98px) {

    .halaman-daftar-review {
        max-width: 100%;
        padding-left: 15px;
        padding-right: 15px;
    }
}

/* PAKSA WARNA TABEL E-HIBAH - TANPA ABU-ABU */

/* Seluruh header tabel */
.halaman-daftar-review .table thead th {
    background: #e8f5ed !important;
    color: #216b45 !important;
    border-color: #d9e9df !important;
}

/* Semua isi tabel putih */
.halaman-daftar-review .table tbody tr td {
    background: #ffffff !important;
    color: #495057;
    border-color: #edf1ee !important;
}

/* Hilangkan efek belang dari Bootstrap */
.halaman-daftar-review .table-striped > tbody > tr:nth-of-type(odd) > * {
    background: #ffffff !important;
    color: #495057 !important;
    box-shadow: none !important;
}

/* Hover tetap hijau sangat muda */
.halaman-daftar-review .table-hover > tbody > tr:hover > * {
    background: #f5fbf7 !important;
    color: #495057 !important;
    box-shadow: none !important;
}


</style>
@endpush


{{-- =====================================
     JAVASCRIPT PENCARIAN
===================================== --}}
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('table-search');

    if (!searchInput) return;

    searchInput.addEventListener('keyup', function () {

        let term = this.value.toLowerCase();

        document.querySelectorAll(
            '.halaman-daftar-review tbody tr'
        ).forEach(row => {

            row.style.display = row.innerText
                .toLowerCase()
                .includes(term) ? '' : 'none';

        });

    });

});
</script>
@endpush
