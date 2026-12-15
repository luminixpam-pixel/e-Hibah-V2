{{-- Pagination E-Hibah (15 Des 2026): teks Indonesia, jendela halaman
     ringkas (halaman pertama, sekitar halaman aktif, halaman terakhir),
     teks info dan tombol sejajar dengan jarak yang cukup. Menggantikan
     tampilan bawaan bootstrap-5 yang menampilkan 1-10 lalu "..." dan
     teks "Showing 1 to 20 of 314 results" mepet tombol. --}}
@if ($paginator->total() > 0)
    @once
        <style>
            .ehibah-pagination {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px 20px;
                flex-wrap: wrap;
                width: 100%;
                margin-top: 16px;
            }
            .ehibah-pagination-info {
                font-size: 13px;
                color: #5b6b60;
                white-space: nowrap;
            }
            .ehibah-pagination-pages {
                display: flex;
                align-items: center;
                gap: 4px;
                margin: 0;
                padding: 0;
                list-style: none;
            }
            .ehibah-pagination-pages .page-link {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 32px;
                height: 32px;
                padding: 0 8px;
                border: 1px solid #d9e4dc;
                border-radius: 6px;
                background: #fff;
                color: #198754;
                font-size: 12px;
                line-height: 1;
                text-decoration: none;
            }
            .ehibah-pagination-pages a.page-link:hover {
                background: #eef6f0;
            }
            .ehibah-pagination-pages .active .page-link {
                background: #198754;
                border-color: #198754;
                color: #fff;
                font-weight: 700;
            }
            .ehibah-pagination-pages .disabled .page-link {
                color: #a7b5ab;
                background: #f4f7f5;
                pointer-events: none;
            }
            .ehibah-pagination-pages .ellipsis {
                padding: 0 2px;
                color: #8a9a8f;
                font-size: 12px;
            }
            @media (max-width: 575.98px) {
                .ehibah-pagination {
                    justify-content: center;
                }
            }
        </style>
    @endonce

    @php
        $halamanAktif = $paginator->currentPage();
        $halamanTerakhir = $paginator->lastPage();
        $daftarHalaman = collect([1, $halamanAktif - 1, $halamanAktif, $halamanAktif + 1, $halamanTerakhir])
            ->filter(fn ($h) => $h >= 1 && $h <= $halamanTerakhir)
            ->unique()
            ->sort()
            ->values();
    @endphp

    <nav class="ehibah-pagination" aria-label="Navigasi halaman">
        <div class="ehibah-pagination-info">
            Menampilkan {{ $paginator->firstItem() ?? 0 }}&ndash;{{ $paginator->lastItem() ?? 0 }}
            dari {{ $paginator->total() }} data
        </div>

        @if ($paginator->hasPages())
            <ul class="ehibah-pagination-pages">
                <li class="{{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                    @if ($paginator->onFirstPage())
                        <span class="page-link" aria-hidden="true">&lsaquo;</span>
                    @else
                        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">&lsaquo;</a>
                    @endif
                </li>

                @foreach ($daftarHalaman as $i => $halaman)
                    @if ($i > 0 && $halaman - $daftarHalaman[$i - 1] > 1)
                        <li><span class="ellipsis" aria-hidden="true">&hellip;</span></li>
                    @endif
                    <li class="{{ $halaman === $halamanAktif ? 'active' : '' }}">
                        @if ($halaman === $halamanAktif)
                            <span class="page-link" aria-current="page">{{ $halaman }}</span>
                        @else
                            <a class="page-link" href="{{ $paginator->url($halaman) }}">{{ $halaman }}</a>
                        @endif
                    </li>
                @endforeach

                <li class="{{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                    @if ($paginator->hasMorePages())
                        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">&rsaquo;</a>
                    @else
                        <span class="page-link" aria-hidden="true">&rsaquo;</span>
                    @endif
                </li>
            </ul>
        @endif
    </nav>
@endif
