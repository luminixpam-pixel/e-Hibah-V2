@extends(isset($is_pdf) && $is_pdf ? 'layouts.blank' : 'layouts.app')

@section('content')
<style>
    .table { width: 100%; border-collapse: collapse; margin-top: 15px; font-family: sans-serif; }
    .table th, .table td { border: 1px solid #333; padding: 8px; font-size: 11px; }
    .table-success { background-color: #f2f2f2; }
    .text-center { text-align: center; }
    .text-start { text-align: left; }
    .kop-surat { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
    .badge { padding: 4px 8px; border-radius: 4px; color: white; font-size: 10px; text-transform: uppercase; border: none; }
    .bg-success { background-color: #198754; }
    .bg-primary { background-color: #0d6efd; }
    .bg-warning { background-color: #ffc107; color: black; }

/* =================================
   TEMA E-HIBAH - HASIL REVIEW
   ================================= */

/* Judul halaman */
.review-page-title {
    color: #176b3a;
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 6px;
}

.review-page-subtitle {
    color: #6b7280;
    font-size: 14px;
    margin-bottom: 20px;
}

/* Kolom pencarian */
.review-search-wrapper {
    position: relative;
    max-width: 420px;
    margin-bottom: 20px;
}

.review-search-wrapper i {
    position: absolute;
    left: 14px;
    top: 13px;
    color: #26834b;
    font-size: 17px;
}

.review-search {
    height: 44px;
    padding-left: 42px;
    border: 1px solid #d8e8dc;
    border-radius: 10px;
    font-size: 13px;
}

.review-search:focus {
    border-color: #26834b;
    box-shadow: 0 0 0 3px rgba(38, 131, 75, 0.12);
}

/* Kartu masing-masing hasil review */
.review-card {
    background: #fff;
    border: 1px solid #e2eee5;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 22px;
    box-shadow: 0 5px 16px rgba(23, 107, 58, 0.06);
}

.review-card-header {
    padding-bottom: 14px;
    margin-bottom: 15px;
    border-bottom: 1px solid #e8f1ea;
}

.review-card-header h6 {
    color: #176b3a;
    font-weight: 700;
    font-size: 15px;
    margin-bottom: 12px;
}

.review-info {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.review-info-item {
    background: #f4faf5;
    border-radius: 9px;
    padding: 10px 12px;
    font-size: 12px;
    color: #374151;
    overflow-wrap: anywhere;
}

.review-info-item strong {
    display: block;
    color: #176b3a;
    margin-bottom: 4px;
}

/* Tabel penilaian */
.review-card .table-responsive {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e2eee5;
    border-radius: 10px;
}

.review-card .table {
    min-width: 580px;
    margin-bottom: 0;
    font-family: sans-serif;
}

.review-card .table th {
    background: #e8f5ec;
    color: #176b3a;
    font-weight: 700;
    border: 1px solid #d5e9da;
    text-align: center;
}

.review-card .table td {
    border: 1px solid #e5eee7;
    color: #374151;
}

.review-card .table tbody tr:hover {
    background: #f4faf5;
}

/* Total nilai */
.review-card .total-row {
    background: #e8f5ec;
    color: #176b3a;
    font-weight: 800;
}

/* Informasi hasil */
.review-result {
    background: #f4faf5;
    border-left: 4px solid #26834b;
    border-radius: 8px;
    padding: 12px 15px;
    margin-top: 12px;
    font-size: 13px;
    color: #374151;
}

.review-note {
    background: #f8faf9;
    border: 1px solid #e2eee5;
    border-radius: 9px;
    padding: 14px;
    margin-top: 14px;
    font-size: 13px;
    color: #4b5563;
}

.review-empty {
    background: white;
    border: 1px dashed #b8d9c1;
    border-radius: 14px;
    padding: 35px 15px;
    text-align: center;
    color: #6b7280;
}

.review-empty i {
    font-size: 35px;
    color: #26834b;
    display: block;
    margin-bottom: 10px;
}

.review-no-result {
    display: none;
    background: #fff;
    border: 1px dashed #b8d9c1;
    border-radius: 10px;
    padding: 20px;
    text-align: center;
    color: #6b7280;
}

/* Grup per proposal: daftar ringkas, klik untuk membuka hasil */
.review-group {
    background: #fff;
    border: 1px solid #e2eee5;
    border-radius: 14px;
    margin-bottom: 14px;
    box-shadow: 0 5px 16px rgba(23, 107, 58, 0.06);
    overflow: hidden;
}

.review-group-header {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 14px;
    text-align: left;
    background: #fff;
    border: none;
    padding: 16px 20px;
    cursor: pointer;
}

.review-group-header:hover {
    background: #f4faf5;
}

.review-group-title {
    color: #176b3a;
    font-weight: 700;
    font-size: 15px;
    margin-bottom: 3px;
    overflow-wrap: anywhere;
}

.review-group-meta {
    color: #6b7280;
    font-size: 12px;
}

.review-group-chevron {
    margin-left: auto;
    color: #26834b;
    font-size: 18px;
    transition: transform .2s ease;
    flex-shrink: 0;
}

.review-group-header[aria-expanded="true"] .review-group-chevron {
    transform: rotate(180deg);
}

.review-group-body {
    padding: 4px 20px 6px;
    border-top: 1px solid #e8f1ea;
    background: #fbfdfb;
}

.review-group-body .review-card {
    box-shadow: none;
}

/* Tampilan HP */
@media (max-width: 767.98px) {
    .review-page-title {
        font-size: 19px;
    }

    .review-card {
        padding: 13px;
        border-radius: 11px;
    }

    .review-info {
        grid-template-columns: 1fr;
    }

    .review-search-wrapper {
        max-width: 100%;
    }
}

</style>

<div class="container">
    @if(isset($is_pdf) && $is_pdf)
        <div class="kop-surat">
            <h2 style="margin:0; font-size: 18px;">UNIVERSITAS YARSI</h2>
            <p style="margin:5px 0;">Lembaga Penelitian dan Pengabdian Kepada Masyarakat (LPPM)</p>
            <h3 style="margin:0; font-size: 14px;">LEMBAR HASIL PENILAIAN PROPOSAL</h3>
        </div>
    @endif

    {{-- Judul + empty-state untuk tampilan web (bukan PDF): sebelumnya halaman
         ini hanya berisi @foreach, jadi saat belum ada review tampil kotak
         putih kosong tanpa judul maupun pesan. --}}
    @if(!isset($is_pdf) || !$is_pdf)

<div class="mb-3">
    <h4 class="review-page-title">Hasil Review Proposal</h4>
    <p class="review-page-subtitle">
        Daftar hasil penilaian proposal yang telah direview oleh reviewer.
    </p>
</div>

<div class="review-search-wrapper">
    <i class="bi bi-search"></i>
    <input
        type="text"
        id="review-search"
        class="form-control review-search"
        placeholder="Cari judul proposal, pengusul, atau reviewer..."
        autocomplete="off">
</div>

<div id="review-no-result" class="review-no-result">
    <i class="bi bi-search"></i>
    <p class="mb-0">Data hasil review tidak ditemukan.</p>
</div>

        @if($reviews->isEmpty())
            <div class="card">
                <div class="card-body text-center py-5">
                    <h6 class="fw-bold">Belum ada data hasil review</h6>
                    <p class="text-muted small mb-0">Hasil review akan tampil di sini setelah reviewer mengisi penilaian.</p>
                </div>
            </div>
        @endif
    @endif


@php
    $tampilanWeb = !isset($is_pdf) || !$is_pdf;
    // Web: hasil review dikelompokkan per proposal (klik judul
    // proposal untuk membuka hasil penilaiannya). PDF tetap daftar
    // datar seperti sebelumnya.
    $grupPerProposal = $tampilanWeb ? $reviews->groupBy('proposal_id') : collect();
    $reviewsTampil = $tampilanWeb ? $grupPerProposal->flatten(1) : $reviews;
    $proposalSebelumnya = null;
@endphp

@foreach ($reviewsTampil as $r)
    @php
        $penilaian = $r->kriteriaPenilaian();
    @endphp

    @if($tampilanWeb && $r->proposal_id !== $proposalSebelumnya)
        @if($proposalSebelumnya !== null)
                </div>
            </div>
        </div>
        @endif
        @php
            $proposalSebelumnya = $r->proposal_id;
            $grupReview = $grupPerProposal[$r->proposal_id];
            $proposalGrup = $r->proposal;
            $namaPengusulGrup = $proposalGrup->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $proposalGrup->nama_ketua;
            $namaReviewerGrup = in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true)
                ? $grupReview->map(fn ($item) => $item->reviewer->name ?? 'Reviewer')->implode(' ')
                : 'Reviewer';
        @endphp
        <div class="review-group" data-search="{{ strtolower($proposalGrup->judul.' '.$namaPengusulGrup.' '.$namaReviewerGrup) }}">
            <button type="button" class="review-group-header" data-bs-toggle="collapse"
                    data-bs-target="#review-grup-{{ $r->proposal_id }}" aria-expanded="false"
                    aria-controls="review-grup-{{ $r->proposal_id }}">
                <span>
                    <span class="review-group-title d-block">
                        <i class="bi bi-file-earmark-text me-2"></i>{{ $proposalGrup->judul }}
                    </span>
                    <span class="review-group-meta d-block">
                        Pengusul: {{ $namaPengusulGrup }}
                        &middot; {{ $grupReview->count() }} hasil penilaian
                        &middot; Rata-rata nilai akhir: {{ number_format($grupReview->avg('total_score') ?? 0, 1, ',', '.') }}
                    </span>
                </span>
                <i class="bi bi-chevron-down review-group-chevron"></i>
            </button>
            <div class="collapse" id="review-grup-{{ $r->proposal_id }}">
                <div class="review-group-body">
    @endif

    {{-- KARTU HASIL REVIEW UNTUK TAMPILAN WEB --}}
    @if(!isset($is_pdf) || !$is_pdf)
        <div class="review-card">
            <div class="review-card-header">
                <h6>
                    <i class="bi bi-clipboard-check me-2"></i>
                    Hasil Penilaian Proposal
                </h6>

                <div class="review-info">
                    <div class="review-info-item">
                        <strong>Judul Proposal</strong>
                        {{ $r->proposal->judul }}
                    </div>

                    <div class="review-info-item">
                        <strong>Nama Pengusul</strong>
                        {{ $r->proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $r->proposal->nama_ketua }}
                    </div>

                    <div class="review-info-item">
                        <strong>Reviewer</strong>
                        {{ in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true) ? ($r->reviewer->name ?? 'Reviewer') : 'Reviewer' }}
                    </div>

                    <div class="review-info-item">
                        <strong>Putaran Penilaian</strong>
                        Putaran {{ $r->putaran ?? 1 }}
                    </div>
                </div>
            </div>
    @else
        {{-- INFORMASI UNTUK PDF --}}
        <div style="margin-bottom: 10px; font-size: 12px;">
            <strong>Judul Proposal:</strong> {{ $r->proposal->judul }} <br>

            <strong>Nama Pengusul:</strong>
            {{ $r->proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $r->proposal->nama_ketua }} <br>

            <strong>Reviewer:</strong>
            {{ in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true) ? ($r->reviewer->name ?? 'Reviewer') : 'Reviewer' }} <br>

            <strong>Putaran Penilaian:</strong> {{ $r->putaran ?? 1 }}
        </div>
    @endif

    {{-- TABEL PENILAIAN --}}
    <div class="{{ (!isset($is_pdf) || !$is_pdf) ? 'table-responsive' : '' }}">
        <table class="table">
            <thead class="table-success text-center">
                <tr>
                    <th width="5%">No</th>
                    <th width="50%">Komponen Penilaian</th>
                    <th width="10%">Bobot</th>
                    <th width="15%">Skor (0-{{ $penilaian['skor_maks'] }})</th>
                    <th width="20%">Nilai (B x S)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($penilaian['kriteria'] as $index => $item)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="text-start">{{ $item['nama'] }}</td>
                        <td class="text-center">{{ number_format($item['bobot'], 0) }}</td>
                        <td class="text-center">{{ $item['skor'] }}</td>
                        <td class="text-center">{{ $item['nilai'] }}</td>
                    </tr>
                @endforeach

                <tr class="{{ (!isset($is_pdf) || !$is_pdf) ? 'total-row' : '' }}"
                    style="{{ (isset($is_pdf) && $is_pdf) ? 'background-color: #f9f9f9; font-weight: bold;' : '' }}">
                    <td colspan="4" class="text-start">
                        TOTAL NILAI AKHIR (SKALA 0-{{ $penilaian['skala'] }})
                    </td>
                    <td class="text-center" style="font-size: 14px;">
                        {{ $r->total_score }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- HASIL KLASIFIKASI --}}
    @if($penilaian['skala'] === 500)
        <div class="{{ (!isset($is_pdf) || !$is_pdf) ? 'review-result' : '' }}"
             style="{{ (isset($is_pdf) && $is_pdf) ? 'margin-top: 10px; font-size: 12px;' : '' }}">
            <strong>Hasil Klasifikasi:</strong>

            @php
                $score = $r->total_score;
                $kat = \App\Http\Controllers\ReviewerController::kategoriNilai((int) $score);

                if ($kat === 'Baik Sekali') {
                    $cls = 'bg-success';
                } elseif ($kat === 'Baik') {
                    $cls = 'bg-primary';
                } elseif ($kat === 'Sedang' || $kat === 'Kurang') {
                    $cls = 'bg-warning';
                } else {
                    $cls = 'bg-danger';
                }
            @endphp

            <span class="badge {{ $cls }}">{{ $kat }}</span>
        </div>
    @endif

    {{-- REKOMENDASI KELAYAKAN --}}
    @if($r->rekomendasi)
        <div class="{{ (!isset($is_pdf) || !$is_pdf) ? 'review-result' : '' }}"
             style="{{ (isset($is_pdf) && $is_pdf) ? 'margin-top: 10px; font-size: 12px;' : '' }}">
            <strong>Rekomendasi Kelayakan:</strong>
            {{ $r->rekomendasi }}
        </div>
    @endif

    {{-- REKOMENDASI BIAYA --}}
    @if($r->rekomendasi_biaya)
        <div class="{{ (!isset($is_pdf) || !$is_pdf) ? 'review-result' : '' }}"
             style="{{ (isset($is_pdf) && $is_pdf) ? 'margin-top: 10px; font-size: 12px;' : '' }}">
            <strong>Rekomendasi Biaya:</strong>
            Rp {{ number_format($r->rekomendasi_biaya, 0, ',', '.') }}
        </div>
    @endif

    {{-- CATATAN REVIEWER --}}
    @if($r->catatan)
        <div class="{{ (!isset($is_pdf) || !$is_pdf) ? 'review-note' : '' }}"
             style="{{ (isset($is_pdf) && $is_pdf) ? 'margin-top: 15px; border: 1px solid #ddd; padding: 10px; font-size: 11px;' : '' }}">
            <strong>Catatan Reviewer:</strong><br>
            <em>{{ $r->catatan }}</em>
        </div>
    @endif

    {{-- TANDA TANGAN PDF --}}
    @if(isset($is_pdf) && $is_pdf)
        <div style="margin-top: 30px; text-align: right; font-size: 12px;">
            Jakarta, {{ date('d F Y') }} <br>
            Reviewer, <br><br><br><br>
            <strong>
                ({{ in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true) ? ($r->reviewer->name ?? 'Reviewer') : 'Reviewer' }})
            </strong>
        </div>
    @endif

    {{-- PENUTUP KARTU WEB --}}
    @if(!isset($is_pdf) || !$is_pdf)
        </div>
    @endif

@endforeach

@if($tampilanWeb && $proposalSebelumnya !== null)
                </div>
            </div>
        </div>
@endif

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('review-search');
    const noResult = document.getElementById('review-no-result');

    if (!searchInput) return;

    searchInput.addEventListener('input', function () {
        const keyword = this.value.toLowerCase().trim();
        const groups = document.querySelectorAll('.review-group');
        let visibleCount = 0;

        groups.forEach(function (group) {
            const cocok = (group.dataset.search || '').includes(keyword);

            group.style.display = cocok ? '' : 'none';

            // Saat mencari, grup yang cocok langsung dibuka supaya
            // hasil penilaiannya terlihat tanpa klik tambahan.
            const collapse = group.querySelector('.collapse');
            const header = group.querySelector('.review-group-header');
            if (collapse && header) {
                const buka = keyword !== '' && cocok;
                collapse.classList.toggle('show', buka);
                header.setAttribute('aria-expanded', buka ? 'true' : 'false');
            }

            if (cocok) visibleCount++;
        });

        if (noResult) {
            noResult.style.display =
                visibleCount === 0 ? 'block' : 'none';
        }
    });
});
</script>
@endpush

