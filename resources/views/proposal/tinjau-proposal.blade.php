@extends('layouts.app')

@section('content')
<div class="container mt-4">

    <h4 class="mb-3">Detail Proposal — {{ $proposal->judul }}</h4>

    <div class="card mb-3">
        <div class="card-body">
            <p><strong>Judul:</strong> {{ $proposal->judul }}</p>
            {{-- G2 (Batch 2, anonimitas pengusul dari reviewer — WAJIB
                 per konfirmasi LPPM 8 Des 2026): halaman ini dipakai
                 bersama dekan/admin/LPPM/reviewer/pengaju —
                 reviewer hanya melihat label netral "Pengusul",
                 tanpa nama ketua. Peran lain tetap melihat nama. --}}
            <p><strong>Nama Ketua:</strong> {{ $proposal->sembunyikanPengusulDari(auth()->user()) ? 'Pengusul' : $proposal->nama_ketua }}</p>
            {{-- F1 (Batch 1): target luaran yang dituju pengusul. --}}
            <p><strong>Target Luaran:</strong> {{ $proposal->target_luaran ?? '-' }}</p>
            {{-- B4: label tegas "Total RAB" agar tidak tertukar dengan rekomendasi
                 biaya reviewer (angka berbeda, sumber berbeda). $proposal->biaya
                 adalah total komponen RAB yang diajukan pengusul. --}}
            <p><strong>Total RAB (Biaya Diajukan):</strong> {{ $proposal->biaya !== null ? 'Rp '.number_format($proposal->biaya, 0, ',', '.') : '-' }}</p>

            {{-- Rincian per item RAB (Batch 2 C1): dekan (dan
                 peran lain yang membuka halaman ini) melihat rincian
                 satuan / volume / harga satuan tiap komponen, bukan
                 hanya totalnya. Baris lama tanpa rincian menampilkan
                 '-' di kolom tersebut dan jumlah tersimpannya. --}}
            @if($proposal->rabItems->isNotEmpty())
                <p class="mb-1"><strong>Rincian RAB:</strong></p>
                <div class="table-responsive mb-2">
                    <table class="table table-sm table-bordered mb-0">
                        <thead>
                            <tr>
                                <th>Komponen</th>
                                <th>Satuan</th>
                                <th>Volume</th>
                                <th>Harga Satuan</th>
                                <th>Total</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($proposal->rabItems as $itemRab)
                                <tr>
                                    <td>{{ $itemRab->nama_komponen }}</td>
                                    <td>{{ $itemRab->satuan ?? '-' }}</td>
                                    <td>{{ $itemRab->volume !== null ? rtrim(rtrim(number_format((float) $itemRab->volume, 2, ',', '.'), '0'), ',') : '-' }}</td>
                                    <td>{{ $itemRab->harga_satuan !== null ? 'Rp '.number_format((float) $itemRab->harga_satuan, 0, ',', '.') : '-' }}</td>
                                    <td>Rp {{ number_format((float) $itemRab->jumlah, 0, ',', '.') }}</td>
                                    <td>{{ $itemRab->keterangan ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{-- Butir 21 uji manual menyeluruh 8 Des 2026: beri tahu
                     pembaca bila ada item tanpa rincian (tampil '-'),
                     memakai kalimat yang sama dengan footnote dokumen
                     gabungan. --}}
                @if($proposal->rabItems->contains(fn ($i) => $i->satuan === null || $i->volume === null || $i->harga_satuan === null))
                    <p class="text-muted small mb-0">Item tanpa rincian satuan / volume / harga satuan menampilkan '-' pada kolom tersebut dan memakai jumlah tersimpan sebagai totalnya.</p>
                @endif
            @else
                {{-- Rincian per item belum tersimpan sama sekali (proposal
                     lama): total di atas memakai kolom biaya. --}}
                <p class="text-muted small mb-0">Rincian per item belum tersimpan di sistem.</p>
            @endif
            <p><strong>Status:</strong> {{ $proposal->labelStatus() ?: '-' }}</p>

            {{-- Rekomendasi biaya dari reviewer ditampilkan terpisah dengan label
                 yang jelas — ini BUKAN total RAB proposal, melainkan usulan
                 biaya dari masing-masing reviewer. L5 (uji manual #20):
                 blok ini sebelumnya selalu tampil dengan "tidak ada
                 rekomendasi" karena field-nya opsional dan jarang diisi
                 reviewer — kini hanya tampil bila ada review yang
                 mengisinya, dan hanya review berisi nilai yang
                 dicantumkan. Field/fitur tidak dihapus dan tetap
                 opsional. --}}
            @php
                $reviewsDenganBiaya = $proposal->reviews->filter(fn ($r) => ! empty($r->rekomendasi_biaya));
                // G1 (Batch 1, revisi pasca-demo LPPM 7 Des 2026):
                // identitas reviewer WAJIB disembunyikan dari pengusul
                // — pengusul hanya melihat label netral "Reviewer".
                // Batch 1b: diperluas — hanya LPPM/admin yang boleh
                // melihat identitas reviewer (rapat 7 Des); sesama
                // reviewer dan dekan juga hanya melihat label netral.
                $sembunyikanNamaReviewer = ! in_array(auth()->user()?->role, ['admin', 'lppm', 'kepala_lppm'], true);
            @endphp
            @if($reviewsDenganBiaya->isNotEmpty())
                <p class="mb-1"><strong>Rekomendasi Biaya Reviewer:</strong></p>
                <ul class="mb-0">
                    @foreach($reviewsDenganBiaya as $review)
                        <li>
                            {{ $sembunyikanNamaReviewer ? 'Reviewer' : ($review->reviewer->name ?? 'Reviewer') }} (Putaran {{ $review->putaran ?? 1 }}):
                            Rp {{ number_format($review->rekomendasi_biaya, 0, ',', '.') }}
                        </li>
                    @endforeach
                </ul>
            @endif

            <p><strong>Anggota:</strong>
                {{--
                   Karena di Model Proposal.php sudah ada protected $casts = ['anggota' => 'array'],
                   kita tidak perlu lagi menggunakan json_decode().
                   Variabel $proposal->anggota sudah otomatis menjadi Array PHP.
                   G2 (Batch 2): nama anggota disembunyikan dari reviewer
                   — hanya label netral "Pengusul".
                --}}
                @if($proposal->sembunyikanPengusulDari(auth()->user()))
                    Pengusul
                @elseif(!empty($proposal->anggota) && is_array($proposal->anggota))
                    {{ implode(', ', $proposal->anggota) }}
                @else
                    -
                @endif
            </p>

            <hr>

            <div class="d-flex gap-2">
                @if($proposal->file_path)
                    <a href="{{ route('proposal.download', $proposal->id) }}"
                       class="btn btn-primary btn-sm">
                        <i class="bi bi-download"></i> Download Proposal
                    </a>
                    <button type="button" class="btn btn-primary btn-sm"
                            data-preview-url="{{ route('proposal.preview', $proposal->id) }}" data-previewable="{{ in_array(strtolower(pathinfo($proposal->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                            data-preview-title="{{ $proposal->judul }}"
                            data-download-url="{{ route('proposal.download', $proposal->id) }}">
                        <i class="bi bi-eye"></i> Preview Proposal
                    </button>
                @else
                    <span class="text-muted">File belum diupload</span>
                @endif

                {{-- D2 (Batch 2): dokumen gabungan gaya YARSI — hanya
                     ketua pengusul, admin, dan lppm. Reviewer tidak
                     melihat tombol ini karena dokumen memuat identitas
                     pengusul (butir 27 / Item 6). Batch 3: Kepala LPPM
                     dan Dekan (fakultasnya sendiri) juga boleh — keduanya
                     pengesah dokumen ini (Bagian C). --}}
                @if(in_array(auth()->user()->role, ['admin', 'lppm', 'kepala_lppm'], true) || (int) $proposal->user_id === (int) auth()->user()->id || (auth()->user()->role === 'dekan' && auth()->user()->fakultas_id && (int) $proposal->fakultas_prodi === (int) auth()->user()->fakultas_id))
                    {{-- Preview dokumen gabungan (8 Des 2026): route yang sama
                         sudah me-stream PDF inline (DomPDF stream), jadi
                         tombol ini membuka penampil PDF di tab baru — sama
                         seperti tautan Unduh di sebelahnya; bedanya hanya
                         label yang eksplisit sebagai pratinjau. --}}
                    <a href="{{ route('proposal.dokumenGabungan', $proposal->id) }}"
                       class="btn btn-outline-success btn-sm" target="_blank">
                        <i class="bi bi-eye"></i> Preview Dokumen Gabungan
                    </a>
                    <a href="{{ route('proposal.dokumenGabungan', $proposal->id) }}"
                       class="btn btn-success btn-sm" target="_blank">
                        <i class="bi bi-file-earmark-pdf"></i> Unduh Dokumen Gabungan
                    </a>
                @endif

                <a href="{{ route('proposal.index') }}" class="btn btn-outline-secondary btn-sm">
                    Kembali ke Daftar Proposal
                </a>
            </div>
        </div>
    </div>

    {{-- Formulir verifikasi fakultas (Batch 3, revisi pasca-demo LPPM
         7 Des 2026): hanya Dekan fakultas pengusul (atau LPPM sebagai
         override), proposal masih Dikirim. $bisaVerifikasiFakultas
         dihitung di ProposalController@tinjau. Mengesahkan (Lolos)
         WAJIB disertai centang pernyataan tanggung jawab; pengesahan
         Dekan (nama + waktu) tercatat dan tampil di Bagian C dokumen
         gabungan. --}}
    @if(($bisaVerifikasiFakultas ?? false) && $proposal->status === 'Dikirim')
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="mb-3">{{ auth()->user()->role === 'lppm' ? 'Verifikasi Fakultas (Override LPPM)' : 'Verifikasi Fakultas — Pengesahan Dekan' }}</h5>
            {{-- Pesan hasil verifikasi + pesan validasi: sebelumnya tidak dirender
                 di halaman ini, sehingga pengembalian tanpa alasan ditolak
                 diam-diam (select ter-reset tanpa penjelasan). --}}
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            <form action="{{ route('verifikasi.store', $proposal->id) }}" method="POST">
                @csrf
                <div class="mb-2">
                    <label class="form-label">Hasil pemeriksaan</label>
                    <select name="hasil" class="form-select @error('hasil') is-invalid @enderror" required>
                        <option value="">— Pilih hasil —</option>
                        <option value="Lolos" {{ old('hasil') === 'Lolos' ? 'selected' : '' }}>Lolos Verifikasi Fakultas (Sahkan)</option>
                        <option value="Revisi" {{ old('hasil') === 'Revisi' ? 'selected' : '' }}>Kembalikan untuk Revisi Verifikasi Fakultas</option>
                    </select>
                    @error('hasil')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-2">
                    <label class="form-label">Catatan / alasan pengembalian <span class="text-muted">(wajib bila dikembalikan)</span></label>
                    <textarea name="catatan" class="form-control @error('catatan') is-invalid @enderror" rows="3" placeholder="Tuliskan kekurangan berkas atau alasan pengembalian...">{{ old('catatan') }}</textarea>
                    @error('catatan')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-check mb-2">
                    <input type="checkbox" name="pernyataan_tanggung_jawab" value="1" id="pernyataanTanggungJawab"
                           class="form-check-input @error('pernyataan_tanggung_jawab') is-invalid @enderror"
                           {{ old('pernyataan_tanggung_jawab') ? 'checked' : '' }}>
                    <label class="form-check-label" for="pernyataanTanggungJawab">
                        Saya menyatakan bahwa proposal ini telah diperiksa sesuai ketentuan fakultas dan saya bertanggung jawab atas pengesahan ini. <span class="text-muted">(wajib dicentang bila mengesahkan)</span>
                    </label>
                    @error('pernyataan_tanggung_jawab')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="btn btn-success btn-sm">Simpan Hasil Verifikasi Fakultas</button>
            </form>
        </div>
    </div>
    @endif

    {{-- Riwayat verifikasi fakultas (Batch 3: pemeriksa adalah Dekan
         fakultas pengusul, atau LPPM sebagai override) --}}
    @if($proposal->verifications->isNotEmpty())
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="mb-3">Riwayat Verifikasi Fakultas</h5>
            @foreach($proposal->verifications->sortByDesc('created_at') as $v)
                <p class="mb-1">
                    <strong>{{ $v->hasil === 'Lolos' ? 'Lolos Verifikasi Fakultas' : 'Revisi Verifikasi Fakultas' }}</strong>
                    <small class="text-muted">— {{ $v->verifikator->name ?? '-' }}, {{ $v->created_at?->format('d M Y H:i') }}</small>
                    @if($v->hasil === 'Lolos' && $v->pernyataan_tanggung_jawab)
                        <small class="text-muted">· Disahkan dengan pernyataan tanggung jawab</small>
                    @endif
                </p>
                @if($v->catatan)
                    <p class="mb-2">{{ $v->catatan }}</p>
                @endif
            @endforeach
        </div>
    </div>
    @endif

    {{-- Perpanjangan tenggat laporan khusus proposal ini (17 Des
         2026): khusus admin. Kosong = ikut tenggat periode. --}}
    @if (auth()->user()?->role === 'admin' && $proposal->status_pendanaan === 'Disetujui')
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="mb-1">Tenggat Laporan Proposal Ini</h5>
                <p class="text-muted small mb-3">
                    Tenggat periode:
                    {{-- Kolom string proposals.periode menutupi relasi
                         periode(), jadi ambil lewat query relasi. --}}
                    @php $periodeTenggat = $proposal->periode()->first(); @endphp
                    Laporan Kemajuan {{ $periodeTenggat?->tenggat_laporan_kemajuan?->locale('id')->translatedFormat('d F Y') ?? 'belum diatur' }},
                    Laporan Akhir {{ $periodeTenggat?->tenggat_laporan_akhir?->locale('id')->translatedFormat('d F Y') ?? 'belum diatur' }}.
                    Isi di bawah hanya untuk perpanjangan khusus proposal ini; kosongkan untuk kembali mengikuti tenggat periode.
                </p>
                @if (session('success'))
                    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                @endif
                <form action="{{ route('proposal.tenggat-laporan', $proposal->id) }}" method="POST"
                      class="d-flex gap-3 align-items-end flex-wrap">
                    @csrf
                    @method('PATCH')
                    <div class="flex-grow-1">
                        <label class="fw-semibold" for="tenggat-proposal-kemajuan">Perpanjangan Laporan Kemajuan</label>
                        <input type="date" id="tenggat-proposal-kemajuan" name="tenggat_laporan_kemajuan" class="form-control"
                               value="{{ old('tenggat_laporan_kemajuan', $proposal->tenggat_laporan_kemajuan?->format('Y-m-d')) }}">
                    </div>
                    <div class="flex-grow-1">
                        <label class="fw-semibold" for="tenggat-proposal-akhir">Perpanjangan Laporan Akhir</label>
                        <input type="date" id="tenggat-proposal-akhir" name="tenggat_laporan_akhir" class="form-control"
                               value="{{ old('tenggat_laporan_akhir', $proposal->tenggat_laporan_akhir?->format('Y-m-d')) }}">
                    </div>
                    <button type="submit" class="btn btn-success">Simpan Tenggat Proposal</button>
                </form>
            </div>
        </div>
    @endif

    {{-- Riwayat rangkuman pendanaan (dari log aktivitas admin) --}}
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="mb-3">Riwayat Rangkuman Pendanaan</h5>
            @forelse($riwayatKeputusan ?? [] as $log)
                <p class="mb-1">
                    {{ $log->activity }}
                    <small class="text-muted">— {{ $log->user->name ?? '-' }}, {{ $log->created_at?->format('d M Y H:i') }}</small>
                </p>
            @empty
                <p class="text-muted mb-0">Belum ada rangkuman pendanaan untuk proposal ini.</p>
            @endforelse
            {{-- T6 uji manual regresi #12: rangkuman pendanaan sengaja
                 TIDAK dibuatkan form di halaman ini — titik pencatatan
                 yang dirancang adalah /proposal-selesai. Tautan ini
                 hanya tampil untuk admin dan Kepala LPPM (Batch 3:
                 Kepala LPPM meranking di sana). --}}
            @if (in_array(auth()->user()?->role, ['admin', 'kepala_lppm'], true))
                <a href="{{ route('monitoring.reviewSelesai') }}" class="btn btn-sm btn-outline-primary mt-2">
                    <i class="bi bi-check2-square me-1"></i>Rangkuman pendanaan dicatat di halaman Proposal Selesai
                </a>
            @endif
        </div>
    </div>

</div>
@endsection
