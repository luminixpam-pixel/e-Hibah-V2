@extends('layouts.blank')

@section('content')
<style>
    .laporan { font-family: sans-serif; font-size: 12px; color: #111; }
    .kop { text-align: center; margin-bottom: 14px; border-bottom: 3px double #000; padding-bottom: 10px; }
    .kop img.logo-yarsi { width: 230px; margin-bottom: 6px; }
    .kop h2 { margin: 0; font-size: 16px; letter-spacing: 1px; }
    .kop h3 { margin: 2px 0 0 0; font-size: 14px; }
    .kop p { margin: 3px 0; }
    .meta { width: 100%; border-collapse: collapse; margin: 10px 0 14px 0; }
    .meta td { padding: 3px 6px; vertical-align: top; font-size: 11px; }
    .meta td.k { width: 24%; font-weight: bold; }
    .ringkasan { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    .ringkasan td { border: 1px solid #bbb; padding: 8px; width: 25%; vertical-align: top; }
    .ringkasan .label { font-size: 10px; text-transform: uppercase; color: #555; letter-spacing: 0.5px; }
    .ringkasan .nilai { font-size: 15px; font-weight: bold; margin-top: 2px; }
    .ringkasan .kecil { font-size: 11px; color: #333; }
    .tabel { width: 100%; border-collapse: collapse; }
    .tabel th, .tabel td { border: 1px solid #999; padding: 5px 6px; font-size: 11px; vertical-align: top; }
    .tabel th { background-color: #e8f3ec; text-align: center; }
    .tabel tr { page-break-inside: avoid; }
    .tengah { text-align: center; }
    .kanan { text-align: right; }
    .total td { background-color: #eef3f0; font-weight: bold; }
    .catatan { margin-top: 14px; font-size: 10px; color: #555; }
    .kaki { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 9px; color: #888; }
</style>

<div class="laporan">
    <div class="kop">
        @if(file_exists(public_path('image/logo-universitas-yarsi.png')))
            <img class="logo-yarsi" src="{{ public_path('image/logo-universitas-yarsi.png') }}" alt="Logo Universitas YARSI">
        @else
            <h2>UNIVERSITAS YARSI</h2>
        @endif
        <p>LEMBAGA PENELITIAN DAN PENGABDIAN KEPADA MASYARAKAT (LPPM)</p>
        <h3>LAPORAN INDEKS PRODUKTIVITAS DOSEN</h3>
        <p>Analisis riwayat hibah dan efektivitas usulan penelitian</p>
    </div>

    <table class="meta">
        <tr>
            <td class="k">Tanggal Cetak</td>
            <td>: {{ $dicetakPada->translatedFormat('d F Y, H:i') }} WIB</td>
            <td class="k">Dicetak Oleh</td>
            <td>: {{ $dicetakOleh }}</td>
        </tr>
        <tr>
            <td class="k">Filter Pencarian</td>
            <td>: {{ $search !== '' ? $search : 'Semua dosen' }}</td>
            <td class="k">Jumlah Dosen</td>
            <td>: {{ number_format($riwayatDosen->count(), 0, ',', '.') }} dosen</td>
        </tr>
    </table>

    @php
        $totalPengajuan = $riwayatDosen->sum('total_pengajuan');
        $totalDiterima = $riwayatDosen->sum('total_disetujui');
        $totalDana = $riwayatDosen->sum('total_dana');
        $rataRataDana = $riwayatDosen->avg('total_dana') ?? 0;
        $topDosen = $riwayatDosen->first();
    @endphp

    <table class="ringkasan">
        <tr>
            <td>
                <div class="label">Total Pengajuan</div>
                <div class="nilai">{{ number_format($totalPengajuan, 0, ',', '.') }}</div>
                <div class="kecil">{{ number_format($totalDiterima, 0, ',', '.') }} diterima</div>
            </td>
            <td>
                <div class="label">Total Anggaran Terpakai</div>
                <div class="nilai">Rp {{ number_format($totalDana, 0, ',', '.') }}</div>
                <div class="kecil">dari proposal yang disetujui</div>
            </td>
            <td>
                <div class="label">Rata-rata Dana / Dosen</div>
                <div class="nilai">Rp {{ number_format($rataRataDana, 0, ',', '.') }}</div>
                <div class="kecil">dari {{ number_format($riwayatDosen->count(), 0, ',', '.') }} dosen</div>
            </td>
            <td>
                <div class="label">Dosen Paling Aktif</div>
                <div class="nilai" style="font-size: 13px;">{{ $topDosen->name ?? '-' }}</div>
                <div class="kecil">{{ number_format($topDosen->total_pengajuan ?? 0, 0, ',', '.') }} total pengajuan</div>
            </td>
        </tr>
    </table>

    <table class="tabel">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 28%;">Nama Dosen</th>
                <th style="width: 14%;">NIDN</th>
                <th style="width: 21%;">Fakultas</th>
                <th style="width: 9%;">Total Aju</th>
                <th style="width: 9%;">Diterima</th>
                <th style="width: 14%;">Success Rate</th>
                <th style="width: 16%;">Dana Terserap</th>
            </tr>
        </thead>
        <tbody>
            @forelse($riwayatDosen as $i => $dosen)
                @php
                    $rate = $dosen->total_pengajuan > 0
                        ? ($dosen->total_disetujui / $dosen->total_pengajuan) * 100
                        : 0;
                @endphp
                <tr>
                    <td class="tengah">{{ $i + 1 }}</td>
                    <td>{{ $dosen->name }}</td>
                    <td class="tengah">{{ $dosen->nidn ?? '-' }}</td>
                    <td>{{ $dosen->getRelationValue('fakultas')?->nama_fakultas ?? $dosen->fakultas ?? '-' }}</td>
                    <td class="tengah">{{ number_format($dosen->total_pengajuan, 0, ',', '.') }}</td>
                    <td class="tengah">{{ number_format($dosen->total_disetujui, 0, ',', '.') }}</td>
                    <td class="tengah">{{ number_format($rate, 1, ',', '.') }}%</td>
                    <td class="kanan">Rp {{ number_format($dosen->total_dana ?? 0, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="tengah">Tidak ada data dosen yang sesuai filter.</td>
                </tr>
            @endforelse
            @if($riwayatDosen->isNotEmpty())
                <tr class="total">
                    <td colspan="4" class="kanan">TOTAL</td>
                    <td class="tengah">{{ number_format($totalPengajuan, 0, ',', '.') }}</td>
                    <td class="tengah">{{ number_format($totalDiterima, 0, ',', '.') }}</td>
                    <td class="tengah">{{ $totalPengajuan > 0 ? number_format(($totalDiterima / $totalPengajuan) * 100, 1, ',', '.') : '0,0' }}%</td>
                    <td class="kanan">Rp {{ number_format($totalDana, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <p class="catatan">
        Catatan: urutan tabel adalah ranking produktivitas (total pengajuan terbanyak,
        lalu dana terserap terbesar). Success rate adalah persentase pengajuan yang
        disetujui dari total pengajuan. Dana terserap dihitung dari biaya proposal
        berstatus pendanaan Disetujui.
    </p>

    <div class="kaki">
        Dokumen dihasilkan otomatis oleh Sistem Informasi E-Hibah Universitas YARSI
        pada {{ $dicetakPada->translatedFormat('d F Y, H:i') }} WIB.
    </div>
</div>
@endsection
