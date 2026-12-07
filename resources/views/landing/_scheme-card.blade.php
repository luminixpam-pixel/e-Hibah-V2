{{-- Kartu satu skema di landing (dipakai grup Penelitian dan grup Pengmas).
     Variabel: $skema (Skema), $nomor (int, nomor urut di dalam grup). --}}
@php
    // Teks rinci komposisi tim untuk popup detail:
    // bisa diubah admin per skema (kolom
    // komposisi_tim); bila kosong, pakai teks bawaan
    // sesuai kategori (Skema::teksKomposisiTim()).
    $timRinci = $skema->teksKomposisiTim();
    $kuotaTeks = $skema->kuota > 0 ? $skema->kuota . ' proposal' : 'Belum ditetapkan';
@endphp
<div class="scheme-card scheme-card--{{ strtolower($skema->kategori) }}"
    role="button" tabindex="0"
    aria-label="Lihat detail skema {{ $skema->label() }}"
    data-scheme-label="{{ $skema->label() }}"
    data-scheme-kategori="{{ $skema->kategori }}"
    data-scheme-plafon="Rp{{ number_format((float) $skema->plafon, 0, ',', '.') }}"
    data-scheme-tim="{{ $timRinci }}"
    data-scheme-kuota="{{ $kuotaTeks }}">
    <div class="scheme-card-head">
        <div class="scheme-number">{{ $nomor }}</div>
        <span class="scheme-badge scheme-badge--{{ strtolower($skema->kategori) }}">{{ $skema->kategori }}</span>
    </div>
    <h3>{{ $skema->label() }}</h3>
    <p class="scheme-plafon">Pagu maks. Rp{{ number_format((float) $skema->plafon, 0, ',', '.') }}</p>
    <p>
        @if ($skema->kategori === 'Kompetisi')
            Maks. 3 orang per proposal (2 ketua + 1 anggota, atau sebaliknya).
        @elseif ($skema->kategori === 'Khusus')
            1 orang sebagai ketua (tanpa anggota).
        @else
            Jumlah anggota tidak dibatasi.
        @endif
        Kuota: {{ $skema->kuota > 0 ? $skema->kuota . ' proposal' : 'Belum ditetapkan' }}.
    </p>
    <p class="scheme-detail-hint">Lihat Detail <i class="bi bi-arrow-right-circle"></i></p>
    {{-- Syarat terstruktur (Skema::syaratHtml()): dirender
         server ke div tersembunyi agar modal bisa
         menyalin HTML-nya. Tidak ditaruh di data-attribute
         karena normalisasi atribut HTML menghilangkan
         baris baru yang menjadi pemisah bagian. --}}
    <div class="scheme-syarat-html" hidden>{!! $skema->syaratHtml() !!}</div>
</div>
