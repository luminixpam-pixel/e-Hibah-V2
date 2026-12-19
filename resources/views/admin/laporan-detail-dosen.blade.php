@extends('layouts.blank')

@section('content')
<style>
    .laporan { font-family: sans-serif; font-size: 12px; color: #111; }
    .kop { text-align: center; margin-bottom: 14px; border-bottom: 3px double #000; padding-bottom: 10px; }
    .kop img.logo-yarsi { width: 230px; margin-bottom: 6px; }
    .kop h2 { margin: 0; font-size: 16px; letter-spacing: 1px; }
    .kop h3 { margin: 2px 0 0 0; font-size: 14px; }
    .kop p { margin: 3px 0; }
    .info { width: 100%; border-collapse: collapse; margin: 10px 0 14px 0; }
    .info td { padding: 3px 6px; vertical-align: top; font-size: 11px; }
    .info td.k { width: 22%; font-weight: bold; }
    .ringkasan { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    .ringkasan td { border: 1px solid #bbb; padding: 8px; vertical-align: top; }
    .ringkasan .label { font-size: 10px; text-transform: uppercase; color: #555; letter-spacing: 0.5px; }
    .ringkasan .nilai { font-size: 15px; font-weight: bold; margin-top: 2px; }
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
        <h3>LAPORAN DETAIL PRODUKTIVITAS DOSEN</h3>
        <p>Ringkasan dan daftar pengajuan hibah dosen</p>
    </div>

    @php
        $fakultasTampil = $dosen->getRelationValue('fakultas')?->nama_fakultas ?? $dosen->fakultas;
    @endphp

    <table class="info">
        <tr><td class="k">Nama Dosen</td><td>: {{ $dosen->name }}</td>
            <td class="k">Tanggal Cetak</td><td>: {{ $dicetakPada->translatedFormat('d F Y, H:i') }} WIB</td></tr>
        <tr><td class="k">NIDN</td><td>: {{ $dosen->nidn ?? '-' }}</td>
            <td class="k">Dicetak Oleh</td><td>: {{ $dicetakOleh }}</td></tr>
        @if(!empty($dosen->jabatan))
            <tr><td class="k">Jabatan</td><td colspan="3">: {{ $dosen->jabatan }}</td></tr>
        @endif
        @if(!empty($dosen->program_studi))
            <tr><td class="k">Program Studi</td><td colspan="3">: {{ $dosen->program_studi }}</td></tr>
        @endif
        @if(!empty($fakultasTampil))
            <tr><td class="k">Fakultas</td><td colspan="3">: {{ $fakultasTampil }}</td></tr>
        @endif
    </table>

    <table class="ringkasan">
        <tr>
            <td style="width: 16%;">
                <div class="label">Total Pengajuan</div>
                <div class="nilai">{{ number_format($stats['totalPengajuan'] ?? 0, 0, ',', '.') }}</div>
            </td>
            <td style="width: 16%;">
                <div class="label">Disetujui</div>
                <div class="nilai">{{ number_format($stats['totalDisetujui'] ?? 0, 0, ',', '.') }}</div>
            </td>
            <td style="width: 16%;">
                <div class="label">Ditolak</div>
                <div class="nilai">{{ number_format($stats['totalDitolak'] ?? 0, 0, ',', '.') }}</div>
            </td>
            <td style="width: 16%;">
                <div class="label">Direvisi</div>
                <div class="nilai">{{ number_format($stats['totalDirevisi'] ?? 0, 0, ',', '.') }}</div>
            </td>
            <td style="width: 20%;">
                <div class="label">Success Rate</div>
                <div class="nilai">{{ number_format($stats['successRate'] ?? 0, 1, ',', '.') }}%</div>
            </td>
            <td style="width: 16%;">
                <div class="label">Dana Terserap</div>
                <div class="nilai" style="font-size: 12px;">Rp {{ number_format($stats['totalDana'] ?? 0, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="tabel">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 42%;">Judul Proposal</th>
                <th style="width: 13%;">Periode</th>
                <th style="width: 16%;">Status</th>
                <th style="width: 16%;">Status Pendanaan</th>
                <th style="width: 16%;">Biaya</th>
            </tr>
        </thead>
        <tbody>
            @forelse($proposals as $i => $p)
                <tr>
                    <td class="tengah">{{ $i + 1 }}</td>
                    <td>
                        {{ $p->judul }}
                        <div style="font-size: 10px; color: #555;">Fakultas/Prodi: {{ $p->fakultas->nama_fakultas ?? '-' }}</div>
                    </td>
                    <td class="tengah">{{ $p->getAttribute('periode') ?? '-' }}</td>
                    <td class="tengah">{{ $p->labelStatus() ?: '-' }}</td>
                    <td class="tengah">{{ $p->status_pendanaan ? \App\Models\Proposal::labelStatusDari($p->status_pendanaan) : '-' }}</td>
                    <td class="kanan">Rp {{ number_format($p->biaya ?? 0, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="tengah">Belum ada proposal untuk dosen ini.</td>
                </tr>
            @endforelse
            @if($proposals->isNotEmpty())
                <tr class="total">
                    <td colspan="5" class="kanan">TOTAL DANA TERSERAP (DISETUJUI)</td>
                    <td class="kanan">Rp {{ number_format($stats['totalDana'] ?? 0, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <p class="catatan">
        Catatan: daftar proposal diurutkan dari yang terbaru. Success rate adalah
        persentase pengajuan yang disetujui dari total pengajuan. Dana terserap
        dihitung dari biaya proposal berstatus pendanaan Disetujui.
    </p>

    <div class="kaki">
        Dokumen dihasilkan otomatis oleh Sistem Informasi E-Hibah Universitas YARSI
        pada {{ $dicetakPada->translatedFormat('d F Y, H:i') }} WIB.
    </div>
</div>
@endsection
