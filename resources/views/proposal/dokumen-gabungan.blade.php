@extends(isset($is_pdf) && $is_pdf ? 'layouts.blank' : 'layouts.app')

@section('content')
<style>
    .dg { font-family: sans-serif; font-size: 12px; color: #111; }
    .dg h2 { margin: 0; font-size: 18px; letter-spacing: 1px; }
    .dg h3 { margin: 0; font-size: 14px; }
    .dg h4 { font-size: 14px; margin: 18px 0 8px 0; text-transform: uppercase; border-bottom: 2px solid #000; padding-bottom: 4px; }
    .dg h5 { font-size: 12px; margin: 14px 0 6px 0; }
    .kop { text-align: center; margin-bottom: 16px; border-bottom: 3px double #000; padding-bottom: 10px; }
    .kop img { width: 170px; margin-bottom: 6px; }
    .kop img.logo-yarsi { width: 230px; }
    .kop p { margin: 3px 0; }
    .info { width: 100%; border-collapse: collapse; margin-top: 6px; }
    .info td { padding: 4px 6px; vertical-align: top; }
    .info td.k { width: 30%; font-weight: bold; }
    .tabel { width: 100%; border-collapse: collapse; margin-top: 6px; }
    .tabel th, .tabel td { border: 1px solid #333; padding: 6px; font-size: 11px; vertical-align: top; }
    .tabel th { background-color: #f2f2f2; text-align: center; }
    .kanan { text-align: right; }
    .tengah { text-align: center; }
    .subtotal td { background-color: #f9f9f9; font-weight: bold; }
    .grand td { background-color: #e8e8e8; font-weight: bold; }
    .catatan { border: 1px solid #333; background-color: #fff8e1; padding: 10px; margin-top: 10px; font-size: 11px; }
    /* Page-break ditempel pada judul bagian (h4), BUKAN pada div
       kosong: div kosong dengan page-break-before adalah pemicu
       halaman kosong di DomPDF bila konten sebelumnya berakhir
       tepat di batas halaman (teramati pada dokumen gabungan
       EH-2026-0015: halaman Bagian B kosong padahal isinya
       selalu di-render dan nama berkasnya ada di sistem). */
    .halaman-baru { page-break-before: always; }
    .ttd { width: 100%; border-collapse: collapse; margin-top: 30px; }
    .ttd td { width: 50%; text-align: center; vertical-align: top; padding: 4px; }
    .ttd .ruang { height: 70px; }
    .kecil { font-size: 11px; color: #555; }
</style>

<div class="dg">
    <div class="kop">
        @if(file_exists(public_path('image/logo-universitas-yarsi.png')))
            <img class="logo-yarsi" src="{{ public_path('image/logo-universitas-yarsi.png') }}" alt="Logo Universitas YARSI">
        @else
            @if(file_exists(public_path('image/logo-e-hibah.png')))
                <img src="{{ public_path('image/logo-e-hibah.png') }}" alt="Logo E-Hibah">
            @endif
            <h2>UNIVERSITAS YARSI</h2>
        @endif
        <p>LEMBAGA PENELITIAN DAN PENGABDIAN KEPADA MASYARAKAT (LPPM)</p>
        <h3>DOKUMEN GABUNGAN PROPOSAL</h3>
        <p>Nomor Pengajuan: <strong>{{ $proposal->no_pengajuan ?? '-' }}</strong></p>
    </div>

    {{-- ============================================================
         BAGIAN A — HALAMAN SISTEM
         ============================================================ --}}
    <h4>Bagian A — Identitas Usulan</h4>
    <table class="info">
        <tr><td class="k">Judul Proposal</td><td>: {{ $proposal->judul ?? '-' }}</td></tr>
        <tr><td class="k">Nama Ketua</td><td>: {{ $proposal->nama_ketua ?? '-' }}</td></tr>
        <tr><td class="k">Fakultas / Program Studi</td><td>: {{ $proposal->fakultas->nama_fakultas ?? ($proposal->fakultas_prodi ?? '-') }}</td></tr>
        <tr><td class="k">Skema</td><td>: {{ $proposal->skema ? $proposal->skema->label() : '-' }}</td></tr>
        <tr><td class="k">Plafon Skema</td><td>: {{ $proposal->skema && $proposal->skema->plafon !== null ? 'Rp '.number_format((float) $proposal->skema->plafon, 0, ',', '.') : '-' }}</td></tr>
        <tr><td class="k">Periode</td><td>: {{ $periodeLabel }}</td></tr>
        <tr><td class="k">Nomor Pengajuan</td><td>: {{ $proposal->no_pengajuan ?? '-' }}</td></tr>
        <tr><td class="k">Tanggal Pengajuan</td><td>: {{ $proposal->created_at ? $proposal->created_at->format('d M Y') : '-' }}</td></tr>
        <tr><td class="k">Status Usulan</td><td>: {{ $proposal->status ?? '-' }}</td></tr>
        <tr><td class="k">Target Luaran</td><td>: {{ $proposal->target_luaran ?? '-' }}</td></tr>
    </table>

    <h5>Anggota Tim</h5>
    @if($proposal->members->isNotEmpty())
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 30%;">Nama</th>
                    <th style="width: 15%;">Peran</th>
                    <th style="width: 20%;">Jabatan</th>
                    <th style="width: 20%;">Fakultas / Prodi</th>
                    <th style="width: 10%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($proposal->members as $member)
                    <tr>
                        <td class="tengah">{{ $loop->iteration }}</td>
                        <td>{{ $member->user->name ?? '-' }}</td>
                        <td>{{ $member->peran ?? '-' }}</td>
                        <td>{{ $member->user->jabatan ?? '-' }}</td>
                        <td>{{ $member->user->program_studi ?? ($member->user->fakultas ?? '-') }}</td>
                        <td class="tengah">{{ $member->status_konfirmasi ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif(!empty($proposal->anggota) && is_array($proposal->anggota))
        <table class="tabel">
            <thead>
                <tr><th style="width: 5%;">No</th><th>Nama</th></tr>
            </thead>
            <tbody>
                @foreach($proposal->anggota as $namaAnggota)
                    <tr><td class="tengah">{{ $loop->iteration }}</td><td>{{ $namaAnggota }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>-</p>
    @endif

    <h5>Rencana Anggaran Biaya (RAB)</h5>
    @if($proposal->rabItems->isNotEmpty())
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 32%;">Komponen</th>
                    <th style="width: 10%;">Satuan</th>
                    <th style="width: 9%;">Volume</th>
                    <th style="width: 16%;">Harga Satuan</th>
                    <th style="width: 16%;">Total</th>
                    <th style="width: 12%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @php $nomorItem = 0; @endphp
                @foreach($rabPerBucket as $bucket)
                    @if(!empty($bucket['items']))
                        <tr><td colspan="7" style="background-color: #f2f2f2; font-weight: bold;">{{ $bucket['label'] }}</td></tr>
                        @foreach($bucket['items'] as $baris)
                            @php $nomorItem++; @endphp
                            <tr>
                                <td class="tengah">{{ $nomorItem }}</td>
                                <td>{{ $baris['item']->nama_komponen }}</td>
                                <td class="tengah">{{ $baris['item']->satuan ?? '-' }}</td>
                                <td class="tengah">{{ $baris['item']->volume !== null ? rtrim(rtrim(number_format((float) $baris['item']->volume, 2, ',', '.'), '0'), ',') : '-' }}</td>
                                <td class="kanan">{{ $baris['item']->harga_satuan !== null ? 'Rp '.number_format((float) $baris['item']->harga_satuan, 0, ',', '.') : '-' }}</td>
                                <td class="kanan">Rp {{ number_format((float) $baris['jumlah'], 0, ',', '.') }}</td>
                                <td>{{ $baris['item']->keterangan ?? '-' }}</td>
                            </tr>
                        @endforeach
                        <tr class="subtotal">
                            <td colspan="5" class="kanan">Subtotal {{ $bucket['label'] }}</td>
                            <td class="kanan">Rp {{ number_format((float) $bucket['subtotal'], 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    @endif
                @endforeach
                <tr class="grand">
                    <td colspan="5" class="kanan">Total RAB</td>
                    <td class="kanan">Rp {{ number_format((float) $rabGrandTotal, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        <p class="kecil">Item tanpa rincian satuan / volume / harga satuan menampilkan '-' pada kolom tersebut dan memakai jumlah tersimpan sebagai totalnya.</p>
    @else
        <p>Total RAB (Biaya Diajukan): <strong>{{ $proposal->biaya !== null ? 'Rp '.number_format((float) $proposal->biaya, 0, ',', '.') : '-' }}</strong> (rincian per item belum tersimpan di sistem).</p>
    @endif

    {{-- Varian PkM: hanya field yang memang ada di sistem. ID Sinta
         per anggota dan Bidang Tugas per anggota TIDAK ada di sistem
         (tidak ada kolomnya), jadi tidak dicantumkan di sini. --}}
    @if($track === 'pkm')
        <h5>Informasi Pengabdian kepada Masyarakat (PkM)</h5>
        <table class="info">
            <tr><td class="k">Jalur Koordinasi</td><td>: {{ $proposal->jalur_koordinasi ?? '-' }}</td></tr>
            <tr><td class="k">Mitra</td><td>: {{ $proposal->mitra_nama ?? '-' }}</td></tr>
            <tr><td class="k">Kontribusi Mitra</td><td>: {{ $proposal->mitra_kontribusi ?? '-' }}</td></tr>
            <tr><td class="k">SDG</td><td>: {{ $proposal->sdg ?? '-' }}{{ $proposal->sdg_target ? ' — Target: '.$proposal->sdg_target : '' }}</td></tr>
            <tr><td class="k">Tema Unggulan</td><td>: {{ $proposal->tema_unggulan ?? '-' }}</td></tr>
            <tr><td class="k">Mahasiswa Terlibat</td><td>: {{ $proposal->mahasiswa_jumlah !== null ? $proposal->mahasiswa_jumlah.' orang' : '-' }}{{ $proposal->mahasiswa_peran ? ' ('.$proposal->mahasiswa_peran.')' : '' }}</td></tr>
            <tr><td class="k">Target Luaran</td><td>: {{ $proposal->target_luaran ?? '-' }}</td></tr>
        </table>
    @endif

    {{-- ============================================================
         BAGIAN B — ISIAN SUBSTANSI (PENANDA, BUKAN ISI PDF)
         ============================================================ --}}
    <h4 class="halaman-baru">Bagian B — Isian Substansi Proposal</h4>
    <div class="catatan">
        <strong>Catatan:</strong> isi substansi proposal (latar belakang, tujuan,
        metode, dan seterusnya) berada di dalam berkas yang diunggah pengusul
        dan <strong>tidak ikut tercetak</strong> di dokumen gabungan ini, karena
        sistem belum dapat menggabungkan halaman berkas PDF yang sudah
        diunggah ke dalam satu PDF. Unduh berkas substansi melalui tautan di
        bawah ini.
    </div>
    <table class="info">
        <tr><td class="k">Nama Berkas Substansi</td><td>: {{ $proposal->file_path ? basename($proposal->file_path) : 'Belum ada berkas diunggah' }}</td></tr>
        <tr><td class="k">Tanggal Pengajuan</td><td>: {{ $proposal->created_at ? $proposal->created_at->format('d M Y') : '-' }}</td></tr>
        @if($proposal->file_path)
            <tr><td class="k">Unduh Berkas Substansi</td><td>: {{ route('proposal.download', $proposal->id) }}</td></tr>
        @endif
    </table>

    {{-- ============================================================
         BAGIAN C — PERSETUJUAN
         ============================================================ --}}
    <h4 class="halaman-baru">Bagian C — Persetujuan</h4>
    @php
        $keputusan = $proposal->status_pendanaan;
        // Batch 3: keputusan akhir hanya Disetujui / Ditolak.
        // 'Direvisi' tidak lagi ditampilkan sebagai keputusan akhir —
        // proposal lama yang masih berstatus_pendanaan 'Direvisi'
        // ditandai sebagai keputusan lama (bukan final) di bawah.
        $sudahDiputuskan = in_array($keputusan, ['Disetujui', 'Ditolak'], true);
        $keputusanLamaDirevisi = $keputusan === 'Direvisi';
        $menungguYayasan = $proposal->status === 'Menunggu Keputusan';
    @endphp
    <table class="info">
        <tr><td class="k">Status Keputusan Pendanaan</td><td>:
            @if($sudahDiputuskan)
                <strong>{{ $keputusan }}</strong>
            @elseif($keputusanLamaDirevisi)
                <strong>Belum diputuskan</strong> — keputusan lama "Direvisi" (sebelum Batch 3) bukan keputusan akhir; keputusan akhir hanya Disetujui atau Ditolak.
            @elseif($menungguYayasan)
                <strong>Menunggu Keputusan Yayasan</strong> — proposal telah diranking LPPM dan menunggu keputusan pendanaan dari Yayasan.
            @else
                <strong>Menunggu Keputusan / Belum diputuskan</strong>
            @endif
        </td></tr>
        @if($sudahDiputuskan)
            <tr><td class="k">Tanggal Keputusan</td><td>: {{ $logKeputusan ? $logKeputusan->created_at->format('d M Y H:i').' WIB (per data sistem)' : '-' }}</td></tr>
            <tr><td class="k">Dicatat di Sistem oleh</td><td>: {{ $logKeputusan && $logKeputusan->user ? $logKeputusan->user->name : '-' }}</td></tr>
            @if($keputusan === 'Disetujui' && $proposal->dana_disetujui !== null)
                <tr><td class="k">Dana Disetujui</td><td>: Rp {{ number_format((float) $proposal->dana_disetujui, 0, ',', '.') }}</td></tr>
            @endif
        @endif
        @if($keputusanLamaDirevisi && $proposal->catatan_revisi)
            <tr><td class="k">Catatan Revisi (keputusan lama)</td><td>: {{ $proposal->catatan_revisi }}</td></tr>
        @endif
    </table>

    {{-- Pengesahan (Batch 3, revisi pasca-demo LPPM 7 Des 2026):
         Dekan mengesahkan saat verifikasi fakultas (tombol Sahkan +
         pernyataan tanggung jawab); Kepala LPPM mengesahkan saat
         ranking selesai (status jadi 'Menunggu Keputusan'). Nama +
         waktu pengesahan tercatat di proposals; bila belum ada,
         tampil 'Belum disahkan' (bukan garis kosong). --}}
    <table class="ttd">
        <tr>
            <td>
                <p>Mengetahui,<br>Kepala LPPM Universitas YARSI</p>
                <div class="ruang"></div>
                <p><strong>{{ $proposal->disahkan_kepala_lppm_oleh ?? 'Belum disahkan' }}</strong><br><span class="kecil">{{ $proposal->disahkan_kepala_lppm_pada ? $proposal->disahkan_kepala_lppm_pada->format('d M Y H:i').' WIB' : '' }}</span></p>
            </td>
            <td>
                <p>Jakarta, {{ $proposal->disahkan_dekan_pada ? $proposal->disahkan_dekan_pada->format('d M Y') : now()->format('d M Y') }}<br>Ketua Fakultas</p>
                <div class="ruang"></div>
                <p><strong>{{ $proposal->disahkan_dekan_oleh ?? 'Belum disahkan' }}</strong><br><span class="kecil">{{ $proposal->disahkan_dekan_pada ? $proposal->disahkan_dekan_pada->format('d M Y H:i').' WIB' : '' }}</span></p>
            </td>
        </tr>
    </table>

    <p class="kecil" style="margin-top: 30px;">Dokumen ini digenerate otomatis dari sistem E-Hibah Universitas YARSI pada {{ now()->format('d M Y H:i') }} WIB. Bagian A memuat data sistem, Bagian B menandai berkas substansi yang diunggah pengusul, dan Bagian C memuat status keputusan pendanaan per data sistem.</p>
</div>
@endsection
