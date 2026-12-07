@extends('layouts.app')

@section('content')
<style>
    body { background-color: #f0fdf4; } /* Latar belakang hijau lembut tema YARSI */

    .main-card {
        background: white;
        border-radius: 20px;
        padding: 20px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        margin-top: 20px;
        border: none;
    }

    .page-title { font-weight: 800; font-size: 24px; color: #333; }
    .page-subtitle { color: #777; font-size: 14px; }

    /* Search Box styling */
    .search-wrapper {
        position: relative;
        max-width: 350px;
        float: right;
        margin-bottom: 25px;
    }
    .search-wrapper input {
        border-radius: 12px;
        padding-left: 45px;
        height: 45px;
        border: 1px solid #e0e0e0;
        background: #fff;
    }
    .search-wrapper i {
        position: absolute;
        left: 15px;
        top: 13px;
        color: #aaa;
        font-size: 18px;
    }

    /* Table styling - Identik dengan halaman Sedang Direview */
    .table thead th {
        border: none;
        color: #888;
        font-size: 12px;
        text-transform: none; /* ✅ dulu uppercase, sekarang normal */
        letter-spacing: 1px;
        padding: 15px;
        text-align: center;
    }
    .table tbody td {
        padding: 15px;
        vertical-align: middle;
        border-bottom: 1px solid #f2f2f2;
    }

    /* Skor styling */
    .skor-akhir {
        color: #007bff;
        font-weight: 800;
        font-size: 17px;
        margin-bottom: 0;
        line-height: 1;
    }
    .skor-label {
        font-size: 9px;
        color: #999;
        font-weight: 600;
        text-transform: none; /* ✅ dulu uppercase, sekarang normal */
    }

    /* Action buttons PDF */
    .btn-pdf {
        border: 1px solid #ffcccc;
        color: #ff5b5b;
        background: white;
        font-size: 11px;
        font-weight: 700;
        padding: 5px 9px;
        border-radius: 8px;
        margin-bottom: 5px;
        display: flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: 0.3s;
    }
    .btn-pdf:hover {
        background: #fff5f5;
        color: #d94545;
    }

    /* Custom select pendanaan */
    .select-pendanaan {
        border-radius: 10px;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 8px;
        cursor: pointer;
        width: 100%;
        min-width: 0;
    }

    /* TABEL (BUG #1 uji ke-4, 28 Nov): TANPA table-layout: fixed —
       kolom menyesuaikan isi (lebar minimum di <th>). Anggaran lebar
       minimum total ~735px di konten efektif ~950px (viewport 1341
       - sidebar 220 - padding konten & .main-card 20px).
       Perbaikan utama: placeholder select "Status Pendanaan"
       dipersingkat "-- Pilih Keputusan --" → "-- Pilih --" karena
       teks placeholder itulah yang menentukan lebar minimum select
       (~180px, paling lebar di tabel); "Disetujui"/"Ditolak"/
       "Direvisi" tetap tampil utuh. Skor akhir 20px→17px supaya
       "453.00" muat di 76px; Judul 220→170px, Reviewer 130→104px,
       Hasil Review 150→132px; tombol Hasil Review boleh melipat. */
    .table-responsive .table {
        width: 100%;
    }
    #mainContent .table .btn-pdf {
        white-space: normal;
        line-height: 1.35;
    }

    .nav-btn {
        font-size: 12px;
        font-weight: 600;
        border-radius: 10px;
        padding: 8px 16px;
        transition: 0.3s;
    }

    .badge-status-selesai {
        background-color: #e0f2ff;
        color: #007bff;
        font-size: 10px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        text-transform: none; /* ✅ dulu uppercase, sekarang normal */
    }
</style>

<div class="container pb-5">
    <div class="main-card">
        {{-- B6: pesan hasil keputusan harus terlihat menetap di halaman ini.
             Sebelumnya satu-satunya umpan balik adalah toast JS di layout
             yang menutup sendiri setelah 5 detik, sehingga keputusan yang
             tersimpan tampak tanpa konfirmasi. --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
        {{-- Validasi keputusan (temuan #18): catatan revisi wajib bila
             Direvisi — kegagalan validasi kembali ke halaman ini
             dengan $errors, jadi harus ditampilkan di sini (bukan
             hanya lewat toast). --}}
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        {{-- HEADER --}}
        <div class="row align-items-center mb-2">
            <div class="col-md-8">
                <h4 class="page-title">Daftar Review Selesai — Universitas YARSI</h4>
                <p class="page-subtitle">Rangkuman hasil penilaian dan pendanaan dicatat di sini oleh admin berdasarkan keputusan Yayasan, dengan mempertimbangkan hasil penilaian reviewer dan kebijakan pendanaan yang berlaku.</p>
            </div>
            <div class="col-md-4">
                <div class="search-wrapper w-100">
                    <i class="bi bi-search"></i>
                    <input type="text" id="table-search" class="form-control shadow-sm" placeholder="Cari judul atau pengusul...">
                </div>
            </div>
        </div>

        {{-- TABLE --}}
        <div class="table-responsive mt-3">
            <table class="table table-compact align-middle">
                <thead>
                    <tr>
                        <th style="width: 36px;">No</th>
                        <th class="text-start" style="min-width: 150px;">Judul Proposal & Pengusul</th>
                        <th class="text-start" style="min-width: 90px;">Reviewer</th>
                        <th style="min-width: 76px;">Skor Akhir</th>
                        <th style="min-width: 120px;">Rangkuman Pendanaan (Yayasan)</th>
                        <th style="min-width: 120px;">Hasil Review</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($proposals as $index => $proposal)
                    @php
                        // Skor rata-rata dari review PUTARAN BERJALAN
                        // saja (F2) — review putaran lama adalah riwayat
                        // dan tidak boleh mengencerkan rata-rata
                        // penilaian ulang.
                        $proposalReviews = ($proposal->reviews ?? collect())->where('putaran', $proposal->putaran_review);
                        $avgScore = $proposalReviews->avg('total_score') ?? 0;
                        $isDone = !is_null($proposal->status_pendanaan);
                    @endphp
                    <tr>
                        <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>

                        {{-- JUDUL & PENGUSUL
                             G2 (Batch 2, anonimitas pengusul dari
                             reviewer — WAJIB per konfirmasi LPPM
                             8 Des 2026): reviewer hanya melihat label
                             netral "Pengusul". --}}
                        <td>
                            <div class="fw-bold text-dark" style="font-size: 14px; line-height: 1.4;">{{ $proposal->judul }}</div>
                            <div class="text-primary small mt-1" style="font-size: 12px;">
                                <i class="bi bi-person me-1"></i>{{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : ($proposal->user->name ?? $proposal->nama_ketua) }}
                            </div>
                            <span class="badge badge-status-selesai mt-2">Selesai</span>
                        </td>

                        {{-- REVIEWER LIST
                             G1 (Batch 1): nama reviewer disembunyikan dari
                             pengusul — hanya label netral "Reviewer".
                             Batch 1b: diperluas — identitas reviewer hanya
                             untuk LPPM/admin; sesama reviewer juga hanya
                             melihat label netral. --}}
                        <td>
                            @forelse($proposalReviews as $rev)
                                <div class="small text-dark mb-2 d-flex align-items-center">
                                    <i class="bi bi-person-circle me-2 text-primary"></i>
                                    {{ in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true) ? ($rev->reviewer->name ?? 'Reviewer') : 'Reviewer' }}
                                </div>
                            @empty
                                <span class="text-muted small">-</span>
                            @endforelse
                        </td>

                        {{-- SKOR AKHIR --}}
                        <td class="text-center">
                            <p class="skor-akhir">{{ number_format($avgScore, 2) }}</p>
                            <span class="skor-label">Rata-rata</span>
                        </td>

                        {{-- STATUS PENDANAAN --}}
                         <td>
                            {{-- 1. Definisikan variabel di paling atas baris <td> --}}
                            @php
                                $isDone = in_array($proposal->status, ['Disetujui', 'Ditolak', 'Direvisi']);
                                // H4 (Batch 2): proposal yang sudah diranking
                                // LPPM menunggu keputusan Yayasan — bukan
                                // keputusan akhir, tapi juga bukan "belum
                                // dipilih" (placeholder tidak boleh terpilih
                                // bersamanya).
                                $isMenungguKeputusan = $proposal->status === 'Menunggu Keputusan';
                            @endphp

                            @if(Auth::user()->role === 'admin')
                                <form action="{{ route('proposal.keputusan', $proposal->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status_pendanaan" aria-label="Rangkuman Pendanaan (Yayasan)"
                                            class="form-select keputusan-select shadow-sm border-{{ $proposal->status == 'Disetujui' ? 'success' : ($proposal->status == 'Ditolak' ? 'danger' : 'primary') }}">

                                        <option value="" disabled {{ ! $isDone && ! $isMenungguKeputusan ? 'selected' : '' }}>-- Pilih --</option>
                                        <option value="Menunggu Keputusan" {{ $isMenungguKeputusan ? 'selected' : '' }}>Menunggu Keputusan</option>
                                        <option value="Disetujui" {{ $proposal->status == 'Disetujui' ? 'selected' : '' }}>Disetujui</option>
                                        <option value="Ditolak" {{ $proposal->status == 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
                                        <option value="Direvisi" {{ $proposal->status == 'Direvisi' ? 'selected' : '' }}>Direvisi</option>
                                    </select>
                                    {{-- Catatan revisi (temuan uji manual #18): ditulis
                                         admin saat memutuskan Direvisi, tampil di
                                         kotak "Catatan revisi" dashboard pengaju.
                                         Selalu tampil (form-control biasa, responsif)
                                         agar admin bisa menuliskannya sebelum memilih
                                         keputusan; wajib hanya bila Direvisi. --}}
                                    {{-- old() TIDAK dipakai di sini (uji manual #22):
                                         old('catatan_revisi') bersifat global —
                                         setelah satu submit keputusan gagal
                                         validasi, SEMUA baris menampilkan nilai
                                         lama yang sama, sehingga satu nilai
                                         nyasar ("e") mengotori seluruh kotak
                                         catatan. Tampilkan hanya nilai
                                         tersimpan proposal ini; catatan yang
                                         gagal terkirim diketik ulang. --}}
                                    <textarea name="catatan_revisi" rows="2" aria-label="Catatan revisi"
                                            class="form-control form-control-sm mt-2"
                                            placeholder="Catatan revisi — wajib bila keputusan Direvisi">{{ $proposal->catatan_revisi }}</textarea>
                                    <div class="catatan-revisi-hint small text-danger d-none mt-1">Isi dulu catatan revisinya sebelum menyimpan keputusan Direvisi.</div>
                                </form>
                            @else
                                {{-- Tampilan untuk User --}}
                                <div class="text-center">
                                    <span class="badge {{ $isDone ? ($proposal->status == 'Disetujui' ? 'bg-success' : 'bg-danger') : 'bg-secondary' }} p-2 shadow-sm">
                                        {{ $proposal->status ?? 'PROSES' }}
                                    </span>
                                </div>
                            @endif
                        </td>

                        {{-- BERKAS PDF --}}
                       <td>
                            @foreach($proposalReviews as $rev)
                                <a href="{{ route('review.pdf', $rev->id) }}" class="btn-pdf shadow-sm" target="_blank">
                                    <i class="bi bi-file-earmark-pdf-fill"></i> PDF Rev {{ $loop->iteration }}
                                </a>
                                <button type="button" class="btn-pdf shadow-sm" data-preview-url="{{ route('review.preview', $rev->id) }}" data-previewable="1" data-preview-title="Hasil Review {{ $loop->iteration }} - {{ $proposal->judul }}" data-download-url="{{ route('review.pdf', $rev->id) }}">
                                    <i class="bi bi-eye"></i> Preview Rev {{ $loop->iteration }}
                                </button>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted small">Belum ada data review selesai.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- NAVIGATION BOTTOM --}}

    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('table-search').addEventListener('keyup', function() {
        let term = this.value.toLowerCase();
        document.querySelectorAll('tbody tr').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(term) ? '' : 'none';
        });
    });

    // Keputusan pendanaan: tanya dulu lewat modal bersama (pengganti
    // confirm() browser). Bila batal, kembalikan pilihan semula —
    // confirm() lama membiarkan select menunjuk keputusan yang batal.
    document.querySelectorAll('.keputusan-select').forEach(function (select) {
        // L7 (uji manual #20): isi nilai awal SEKALI saat halaman
        // dimuat — handler focus di bawah tidak jalan bila nilai
        // diubah tanpa fokus dulu (mis. isian programatik / keyboard),
        // sehingga pembatalan modal dulu mengembalikan '' ("-- Pilih --")
        // padahal keputusan sudah tersimpan.
        select.dataset.nilaiSebelumnya = select.value;
        select.addEventListener('focus', function () {
            select.dataset.nilaiSebelumnya = select.value;
        });
        select.addEventListener('change', function () {
            var pilihan = select.value;
            var label = select.options[select.selectedIndex]
                ? select.options[select.selectedIndex].textContent.trim()
                : pilihan;
            // Nilai kosong ("-- Pilih --") bukan keputusan: jangan buka
            // modal dan jangan submit. Submit kosong hanya menghasilkan
            // error validasi ("The status pendanaan field is required.")
            // dan old() catatannya mengotori semua baris (uji manual #22).
            if (!pilihan) {
                select.value = select.dataset.nilaiSebelumnya || '';
                return;
            }
            // Catatan revisi wajib bila Direvisi (temuan uji manual
            // #18): jangan buka modal konfirmasi dulu — arahkan admin
            // mengisi catatannya, lalu kembalikan pilihan semula.
            var noteInput = select.form ? select.form.querySelector('textarea[name="catatan_revisi"]') : null;
            var noteHint = select.form ? select.form.querySelector('.catatan-revisi-hint') : null;
            if (pilihan === 'Direvisi' && noteInput && !noteInput.value.trim()) {
                if (noteHint) {
                    noteHint.classList.remove('d-none');
                }
                noteInput.focus();
                select.value = select.dataset.nilaiSebelumnya || '';
                return;
            }
            if (noteHint) {
                noteHint.classList.add('d-none');
            }
            // Temuan 1 (uji manual regresi #9, 29 Nov 2026): bila
            // ehibahConfirm tidak tersedia (mis. skrip layout gagal
            // dimuat), JANGAN diam — kirim form langsung. Pilihan di
            // select ini sudah merupakan niat admin; modal konfirmasi
            // hanya pengaman tambahan, bukan syarat tersimpannya
            // keputusan.
            if (typeof window.ehibahConfirm !== 'function') {
                select.form.submit();
                return;
            }
            ehibahConfirm({
                title: 'Simpan Rangkuman Pendanaan',
                message: 'Simpan rangkuman pendanaan "' + label + '" untuk proposal ini?',
                okLabel: 'Simpan Rangkuman',
                okClass: 'btn-success',
                // L7 (uji manual #20): konfirmasi ini BUKAN destruktif,
                // jadi fokus ke tombol aksi — sebelumnya modal selalu
                // memfokuskan "Batal", sehingga Enter (yang wajar
                // ditekan setelah memilih lewat keyboard) justru
                // membatalkan dan mengembalikan select ke "-- Pilih --".
                focusOk: true
            }).then(function (ok) {
                if (ok) {
                    select.form.submit();
                } else {
                    select.value = select.dataset.nilaiSebelumnya || '';
                }
            });
        });
    });
</script>
@endpush
