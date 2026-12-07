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

                            <button type="button" class="btn btn-primary btn-action" data-preview-url="{{ route('proposal.preview', $proposal->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($proposal->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? '1' : '0' }}" data-preview-title="{{ $proposal->judul ?? '-' }}" data-download-url="{{ route('proposal.download', $proposal->id) }}">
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
