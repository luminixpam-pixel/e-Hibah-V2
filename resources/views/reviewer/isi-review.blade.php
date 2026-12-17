@extends('layouts.app')

@section('content')
<div class="container mt-4">

    {{-- Breadcrumb / Judul --}}
    <h4 class="fw-bold mb-1">Isi Review dan Penilaian</h4>
    <p class="text-muted" style="margin-top:-6px;">
        Reviewer: {{ auth()->user()->name }} <br>
        {{-- G2 (Batch 2, anonimitas pengusul dari reviewer — WAJIB
             per konfirmasi LPPM 8 Des 2026): reviewer hanya melihat
             label netral "Pengusul", tanpa nama ketua. --}}
        Pengusul: <strong>{{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $proposal->nama_ketua }}</strong> <br>
        Judul Proposal: <strong>{{ $proposal->judul }}</strong>
    </p>

    {{-- TENGGAT WAKTU REVIEW --}}
    @if($proposal->review_deadline)
        @php
            $tenggat = \Carbon\Carbon::parse($proposal->review_deadline);
            $tenggatLewat = now()->greaterThan($tenggat);
            $tenggatMendesak = ! $tenggatLewat && now()->diffInHours($tenggat, false) <= 24;
        @endphp
        <p class="text-danger fw-bold mb-1">
            Tenggat Waktu: {{ $tenggat->format('d M Y H:i') }}
        </p>
        {{-- Penjaga di ReviewerController sudah menolak membuka form ini
             bila tenggat lewat; peringatan di sini untuk keadaan mendesak
             (≤24 jam) dan sebagai pertahanan tampilan bila halaman ini
             sempat dirender setelah tenggat. --}}
        @if($tenggatLewat)
            <div class="alert alert-danger py-2" role="alert">
                Tenggat penilaian sudah lewat — review tidak dapat dikirim lagi untuk proposal ini.
            </div>
        @elseif($tenggatMendesak)
            <div class="alert alert-warning py-2" role="alert">
                Tenggat penilaian kurang dari 24 jam lagi. Segera kirim review Anda.
            </div>
        @endif
    @endif

    {{-- Tombol Download --}}
    <div class="text-end mb-3">
        <a href="{{ route('proposal.download', $proposal->id) }}" class="btn btn-success btn-sm">
            <i class="bi bi-download"></i> Download Proposal
        </a>
        <button type="button" class="btn btn-success btn-sm"
                data-preview-url="{{ route('proposal.preview', $proposal->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($proposal->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                data-preview-title="{{ $proposal->judul }}"
                data-download-url="{{ route('proposal.download', $proposal->id) }}">
            <i class="bi bi-eye"></i> Preview Proposal
        </button>
        {{-- F19: tautan detail proposal memakai route tinjau (GET).
             GET /proposal/{id} bukan route (hanya PUT update dan
             DELETE destroy) sehingga tautan ke sana memberi 405. --}}
        <a href="{{ route('proposal.tinjau', $proposal->id) }}" class="btn btn-info btn-sm">
            <i class="bi bi-file-earmark-text"></i> Detail Proposal
        </a>
    </div>

    {{-- FORM REVIEW --}}
    <form action="{{ route('review.simpan', $proposal->id) }}" method="POST">
        @csrf

        {{-- Uji manual #23: tampilkan error validasi server (mis. skor
             di luar skor_diizinkan rubrik). Sebelumnya form kembali
             diam-diam tanpa pesan apa pun karena $errors tidak pernah
             dirender di halaman ini — layout hanya menampilkan
             session('success')/session('error'), bukan $errors. --}}
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Periksa kembali formulir Anda.</strong>
                <ul class="mb-0 mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- TABEL PENILAIAN --}}
        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center">
                <thead class="table-success">
                    <tr>
                        <th>KOMPONEN</th>
                        <th>BOBOT</th>
                        <th>NILAI</th>
                        <th>SCORE</th>
                    </tr>
                </thead>

                <tbody>
                    @php
                        // Kriteria + bobot dari rubrik database
                        // (ReviewerController::isiReview via
                        // Rubrik::untukProposal) — satu sumber dengan
                        // perhitungan backend, bukan konstanta di kode.
                    @endphp

                    @foreach($kriterias as $kriteria)
                    <tr>
                        <td class="text-start">{{ $kriteria->nama }}</td>
                        <td>{{ number_format($kriteria->bobot, 0) }}</td>
                        <td>
                            {{-- F18: type="text" + inputmode, bukan
                                 type="number". Input number bawaan
                                 browser bisa membuang ketikan yang
                                 belum lolos validasi native-nya
                                 (min/max/step) sehingga angka tidak
                                 menempel; dengan type text setiap
                                 ketikan digit masuk, lalu JS di bawah
                                 membuang non-digit dan menjepit
                                 0–skor maks. Validasi akhir tetap di
                                 server (integer, hanya skor yang
                                 diizinkan rubrik). --}}
                            <input type="text" name="nilai[{{ $kriteria->id }}]"
                                class="form-control form-control-sm input-nilai"
                                inputmode="numeric" pattern="[0-9]" autocomplete="off"
                                placeholder="0–{{ $rubrik->skor_maks }}"
                                value="{{ old('nilai.'.$kriteria->id) }}">
                            @error('nilai.'.$kriteria->id)
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </td>
                        <td id="score_{{ $kriteria->id }}">-</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- KOMENTAR — G3 (Batch 1): wajib, minimal 20 karakter. --}}
        <div class="mt-3">
            <label for="komentar" class="form-label"><strong>Komentar Reviewer:</strong> <span class="text-danger">*</span></label>
            <textarea name="komentar" id="komentar" rows="4" class="form-control @error('komentar') is-invalid @enderror" placeholder="Tulis komentar..." required minlength="20">{{ old('komentar') }}</textarea>
            <small class="text-muted">Wajib diisi, minimal 20 karakter — jelaskan alasan penilaian Anda.</small>
            @error('komentar')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        {{-- REKOMENDASI BIAYA --}}
        <div class="mt-3">
            <label for="rekomendasi_biaya" class="form-label"><strong>Rekomendasi Biaya (Rp):</strong></label>
            {{-- F18: type="text" + inputmode="decimal" (alasan sama
                 dengan kolom Nilai di atas) — ketik angka langsung
                 masuk; JS membuang karakter non-angka. --}}
            <input type="text" name="rekomendasi_biaya" id="rekomendasi_biaya"
                class="form-control" inputmode="decimal" autocomplete="off"
                value="{{ old('rekomendasi_biaya') }}"
                placeholder="Contoh: 4500000">
            <div class="form-text">Biaya yang direkomendasikan untuk proposal ini (opsional, kosongkan bila tidak ada rekomendasi).</div>
            {{-- Minor (b) uji manual regresi #9: rekomendasi di atas
                 total RAB (mis. Rp12jt vs RAB Rp5jt) diterima server
                 tanpa peringatan — validasi server memang hanya min:0,
                 jadi ini peringatan tampilan saja; submit tetap
                 diizinkan. Total RAB = kolom biaya (total RAB saat
                 submit). Ditampilkan JS di bawah bila nilai melebihi. --}}
            @php $totalRab = (float) ($proposal->biaya ?? 0); @endphp
            <div id="peringatan-biaya" class="alert alert-warning py-2 mt-2 d-none" role="alert"
                 data-total-rab="{{ (int) $totalRab }}">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Rekomendasi biaya <strong class="nilai-rekomendasi"></strong> melebihi total RAB proposal
                (<strong>Rp {{ number_format($totalRab, 0, ',', '.') }}</strong>).
                Periksa kembali sebelum mengirim — nilai ini tetap bisa disimpan.
            </div>
        </div>

        {{-- TOTAL NILAI --}}
        <div class="mt-3 p-3 rounded" style="background:#e6ffe6; border:1px solid #c8e8c8;">
            <h5 class="fw-bold">Total Nilai: <span id="total_nilai">0</span></h5>
        </div>

        {{-- REKOMENDASI KELAYAKAN (hanya track PkM) --}}
        @if($rubrik->track === 'pkm')
        <div class="mt-3">
            <label for="rekomendasi" class="form-label fw-bold">Rekomendasi Kelayakan:</label>
            <select name="rekomendasi" id="rekomendasi" class="form-select" required>
                <option value="">Pilih Rekomendasi</option>
                <option value="Layak" {{ old('rekomendasi') === 'Layak' ? 'selected' : '' }}>Layak</option>
                <option value="Layak dengan Revisi" {{ old('rekomendasi') === 'Layak dengan Revisi' ? 'selected' : '' }}>Layak dengan Revisi</option>
                <option value="Tidak Layak" {{ old('rekomendasi') === 'Tidak Layak' ? 'selected' : '' }}>Tidak Layak</option>
            </select>
        </div>
        @endif

        {{-- CATATAN UMUM --}}
        <div class="mt-3 p-3 rounded" style="background:#f2fff1; border:1px solid #cfeccc;">
            <strong>Catatan:</strong><br>
            Rubrik: {{ $rubrik->nama }}<br>
            Skor yang diizinkan: {{ implode(', ', $rubrik->skor_diizinkan ?? []) }} (maks {{ $rubrik->skor_maks }})<br>
            Nilai = Bobot × Skor<br>
            Total Nilai = Σ (Skor ÷ Skor Maks × Bobot × Skala ÷ 100) — skala 0–{{ $rubrik->skala }}
            @if($rubrik->skala === 500)
            <br><br>
            <strong>Rentang Nilai (skala 0–500):</strong><br>
            • Baik Sekali: 401 - 500 <br>
            • Baik: 301 - 400 <br>
            • Sedang: 201 - 300 <br>
            • Kurang: 101 - 200 <br>
            • Sangat Kurang: 0 - 100
            @endif
            <br><br>
            Penilaian reviewer hanya menilai kualitas/kelayakan proposal.
            Keputusan akhir pendanaan adalah kewenangan Yayasan dan
            dicatat admin di halaman review selesai.
        </div>

        {{-- TOMBOL SUBMIT --}}
        <div class="text-end mt-3">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Simpan Review
            </button>
        </div>
    </form>

    {{-- TOMBOL NAVIGASI --}}
    <div class="d-flex justify-content-between my-4">
        <a href="{{ route('monitoring.reviewSelesai') }}" class="btn btn-light border">
            <i class="bi bi-chevron-left"></i> Hasil Review
        </a>

        <a href="{{ route('monitoring.proposalSedangDireview') }}" class="btn btn-light border">
            <i class="bi bi-chevron-left"></i> Sedang Direview
        </a>
    </div>

    {{-- SCRIPT PERHITUNGAN --}}
<script>
    // Kriteria + bobot dari rubrik database (satu sumber dengan
    // backend). Total di sini hanya tampilan: backend menghitung
    // ulang dari komponen saat submit (Rubrik::hitungTotal), jadi
    // skor tersimpan selalu sama dengan rumus di bawah ini.
    // Rumus: round(Σ (skor ÷ skor_maks × bobot × skala ÷ 100)).
    const kriteria = @json($kriterias->map(fn ($k) => ['id' => $k->id, 'bobot' => (float) $k->bobot])->values()->all());
    const SKOR_MAKS = {{ $rubrik->skor_maks }};
    const SKALA = {{ $rubrik->skala }};

    // Nilai komponen hanya 0-skormaks: buang karakter non-digit lalu jepit.
    function batasiNilai(input) {
        let angka = input.value.replace(/[^0-9]/g, '');
        if (angka !== '') {
            angka = String(Math.min(SKOR_MAKS, Math.max(0, parseInt(angka, 10))));
        }
        if (input.value !== angka) {
            input.value = angka;
        }
    }

    // Rekomendasi biaya (Rp): hanya digit + satu titik desimal.
    function batasiBiaya(input) {
        let angka = input.value.replace(/[^0-9.]/g, '');
        const pisah = angka.split('.');
        if (pisah.length > 2) {
            angka = pisah[0] + '.' + pisah.slice(1).join('');
        }
        if (input.value !== angka) {
            input.value = angka;
        }
    }

    function hitung() {
        let total = 0;

        kriteria.forEach((item) => {
            let skor = parseInt(
                document.querySelector(`input[name="nilai[${item.id}]"]`).value
            ) || 0;

            let subtotal = skor * item.bobot;
            document.getElementById("score_" + item.id).innerText = subtotal;

            total += (skor / SKOR_MAKS) * item.bobot * SKALA / 100;
        });

        document.getElementById("total_nilai").innerText = Math.round(total);
    }

    document.querySelectorAll("input.input-nilai").forEach(el => {
        el.addEventListener("input", () => { batasiNilai(el); hitung(); });
    });

    const inputBiaya = document.getElementById("rekomendasi_biaya");
    const peringatanBiaya = document.getElementById("peringatan-biaya");
    // Minor (b) uji manual regresi #9: tampilkan peringatan bila
    // rekomendasi melebihi total RAB (data-total-rab di atas).
    // Hanya peringatan — server tidak menolak nilai di atas RAB.
    function cekBiaya() {
        if (!inputBiaya || !peringatanBiaya) return;
        const totalRab = parseFloat(peringatanBiaya.dataset.totalRab || '0') || 0;
        if (!totalRab) return;
        const nilai = parseFloat(inputBiaya.value.replace(/[^0-9.]/g, '')) || 0;
        const melebihi = nilai > totalRab;
        peringatanBiaya.classList.toggle('d-none', !melebihi);
        if (melebihi) {
            peringatanBiaya.querySelector('.nilai-rekomendasi').textContent =
                'Rp ' + new Intl.NumberFormat('id-ID').format(nilai);
        }
    }
    if (inputBiaya) {
        inputBiaya.addEventListener("input", () => { batasiBiaya(inputBiaya); cekBiaya(); });
        cekBiaya();
    }
</script>





</div>
@endsection
