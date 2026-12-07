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
        <h4 class="fw-bold mt-4 mb-1">Hasil Review Proposal</h4>
        <p class="text-muted mb-4">Hasil penilaian reviewer atas proposal yang sudah direview.</p>

        @if($reviews->isEmpty())
            <div class="card">
                <div class="card-body text-center py-5">
                    <h6 class="fw-bold">Belum ada data hasil review</h6>
                    <p class="text-muted small mb-0">Hasil review akan tampil di sini setelah reviewer mengisi penilaian.</p>
                </div>
            </div>
        @endif
    @endif

    @foreach ($reviews as $r)
        @php
            // Rincian kriteria dari Review::kriteriaPenilaian():
            // snapshot saat submit bila ada, rubrik live bila ada
            // rubrik_id, atau 7 kriteria lama bila keduanya null.
            $penilaian = $r->kriteriaPenilaian();
        @endphp
        <div style="margin-bottom: 10px; font-size: 12px;">
            <strong>Judul Proposal:</strong> {{ $r->proposal->judul }} <br>
            {{-- G2 (Batch 2, anonimitas pengusul dari reviewer — WAJIB
                 per konfirmasi LPPM 8 Des 2026): PDF hasil review ini
                 bisa diunduh reviewer sendiri (ProposalController::
                 downloadReviewPdf) — reviewer hanya melihat label
                 netral "Pengusul", tanpa nama ketua. --}}
            <strong>Nama Pengusul:</strong> {{ $r->proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $r->proposal->nama_ketua }} <br>
            {{-- G1 (Batch 1; diperketat 8 Des 2026): nama reviewer
                 disembunyikan dari pengusul DAN dari sesama reviewer
                 — PDF hasil review ini bisa diunduh pengusul sendiri
                 (ProposalController::downloadReviewPdf) maupun
                 reviewer yang ditugaskan; hanya admin/lppm/
                 kepala_lppm yang boleh melihat nama reviewer. --}}
            <strong>Reviewer:</strong> {{ in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true) ? ($r->reviewer->name ?? 'Reviewer') : 'Reviewer' }} <br>
            <strong>Putaran Penilaian:</strong> {{ $r->putaran ?? 1 }}
        </div>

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
                <tr style="background-color: #f9f9f9; font-weight: bold;">
                    <td colspan="4" class="text-start">TOTAL NILAI AKHIR (SKALA 0-{{ $penilaian['skala'] }})</td>
                    <td class="text-center" style="font-size: 14px;">{{ $r->total_score }}</td>
                </tr>
            </tbody>
        </table>

        @if($penilaian['skala'] === 500)
        <div style="margin-top: 10px; font-size: 12px;">
            <strong>Hasil Klasifikasi:</strong>
            @php
                $score = $r->total_score;
                // F1 (uji manual 29 Nov 2026): kategori dari satu sumber
                // (ReviewerController::kategoriNilai) — 0-100 Sangat Kurang,
                // 101-200 Kurang, 201-300 Sedang, 301-400 Baik, 401-500 Baik Sekali.
                // Hanya berlaku pada skala 0–500 (penelitian/khusus).
                $kat = \App\Http\Controllers\ReviewerController::kategoriNilai((int) $score);
                if ($kat === 'Baik Sekali') { $cls = 'bg-success'; }
                elseif ($kat === 'Baik') { $cls = 'bg-primary'; }
                elseif ($kat === 'Sedang' || $kat === 'Kurang') { $cls = 'bg-warning'; }
                else { $cls = 'bg-danger'; }
            @endphp
            <span class="badge {{ $cls }}">{{ $kat }}</span>
        </div>
        @endif

        @if($r->rekomendasi)
            <div style="margin-top: 10px; font-size: 12px;">
                <strong>Rekomendasi Kelayakan:</strong> {{ $r->rekomendasi }}
            </div>
        @endif

        @if($r->rekomendasi_biaya)
            <div style="margin-top: 10px; font-size: 12px;">
                <strong>Rekomendasi Biaya:</strong> Rp {{ number_format($r->rekomendasi_biaya, 0, ',', '.') }}
            </div>
        @endif

        @if($r->catatan)
            <div style="margin-top: 15px; border: 1px solid #ddd; padding: 10px; font-size: 11px;">
                <strong>Catatan Reviewer:</strong><br>
                <em>{{ $r->catatan }}</em>
            </div>
        @endif

        @if(isset($is_pdf) && $is_pdf)
            <div style="margin-top: 30px; text-align: right; font-size: 12px;">
                Jakarta, {{ date('d F Y') }} <br>
                Reviewer, <br><br><br><br>
                <strong>({{ in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true) ? ($r->reviewer->name ?? 'Reviewer') : 'Reviewer' }})</strong>
            </div>
        @endif
    @endforeach
</div>
@endsection
