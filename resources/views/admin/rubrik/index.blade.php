@extends('layouts.app')

@section('title','Rubrik Penilaian')

@section('content')
<h4>Rubrik Penilaian</h4>
<p class="text-muted small">Rubrik penilaian reviewer per track, dikelola dari database (Tier 2, 30 Nov 2026). Total nilai dihitung dari rubrik ini — bukan dari konstanta di kode. Review yang sudah tersimpan memakai snapshot rubrik saat submit, jadi perubahan di sini tidak mengubah rincian review lama. Rubrik baru memakai track = nama kategori skema huruf kecil (mis. kompetisi, pembinaan) dan langsung dipakai proposal berkategori itu; bila suatu kategori belum punya rubrik sendiri, dipakai rubrik penelitian.</p>

<div class="mb-3">
    <a href="{{ route('admin.rubrik.create') }}" class="btn btn-success">+ Tambah Rubrik</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@forelse($rubriks as $rubrik)
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>{{ $rubrik->nama }}</strong>
        <span>
            <span class="badge bg-secondary">Track: {{ $rubrik->track }}</span>
            <span class="badge {{ $rubrik->aktif ? 'bg-success' : 'bg-danger' }}">{{ $rubrik->aktif ? 'Aktif' : 'Nonaktif' }}</span>
            <span class="badge bg-secondary">Skala 0–{{ $rubrik->skala }}</span>
            <span class="badge bg-secondary">Skor maks {{ $rubrik->skor_maks }}</span>
            <span class="badge bg-secondary">Skor diizinkan: {{ implode(', ', $rubrik->skor_diizinkan ?? []) }}</span>
            <a href="{{ route('admin.rubrik.edit', $rubrik) }}" class="btn btn-sm btn-warning ms-2">Ubah</a>
            <form action="{{ route('admin.rubrik.toggle', $rubrik) }}" method="POST" style="display:inline;" data-ehibah-confirm="{{ $rubrik->aktif ? ($rubrik->track === 'penelitian' ? 'Nonaktifkan rubrik Penelitian (Umum)? Rubrik ini adalah fallback untuk semua proposal yang tidak punya rubrik track sendiri — form review proposal penelitian akan menolak penilaian sampai rubrik diaktifkan lagi.' : 'Nonaktifkan rubrik '.$rubrik->nama.'? Form review untuk track '.$rubrik->track.' akan menolak penilaian sampai rubrik diaktifkan lagi.') : 'Aktifkan rubrik '.$rubrik->nama.'? Penilaian track '.$rubrik->track.' bisa dipakai lagi.' }}" data-ehibah-confirm-title="{{ $rubrik->aktif ? 'Nonaktifkan Rubrik' : 'Aktifkan Rubrik' }}" data-ehibah-confirm-label="{{ $rubrik->aktif ? 'Nonaktifkan' : 'Aktifkan' }}" data-ehibah-confirm-btn="btn-warning">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm {{ $rubrik->aktif ? 'btn-outline-warning' : 'btn-outline-success' }}">{{ $rubrik->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
            @if ($rubrik->track !== 'penelitian')
            <form action="{{ route('admin.rubrik.destroy', $rubrik) }}" method="POST" style="display:inline;" data-ehibah-confirm="Hapus rubrik {{ $rubrik->nama }} beserta seluruh kriterianya? Tindakan ini tidak bisa dibatalkan. Rubrik yang masih dirujuk review tidak bisa dihapus." data-ehibah-confirm-title="Hapus Rubrik" data-ehibah-confirm-label="Hapus" data-ehibah-confirm-btn="btn-danger">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
            @endif
        </span>
    </div>
    <table class="table table-bordered mb-0">
        <thead>
            <tr>
                <th style="width: 60px;">No</th>
                <th>Kriteria</th>
                <th style="width: 120px;">Bobot (%)</th>
                <th style="width: 100px;">Aktif</th>
                <th style="width: 90px;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rubrik->kriterias as $kriteria)
            <tr>
                <td>{{ $kriteria->urutan }}</td>
                <td>{{ $kriteria->nama }}</td>
                <td>{{ number_format($kriteria->bobot, 2, ',', '.') }}</td>
                <td>{{ $kriteria->aktif ? 'Ya' : 'Tidak' }}</td>
                <td>
                    @if (! $kriteria->aktif)
                    <form action="{{ route('admin.rubrik.kriteria.destroy', $kriteria) }}" method="POST" style="display:inline;" data-ehibah-confirm="Hapus kriteria {{ $kriteria->nama }} dari rubrik {{ $rubrik->nama }}? Tindakan ini tidak bisa dibatalkan." data-ehibah-confirm-title="Hapus Kriteria" data-ehibah-confirm-label="Hapus" data-ehibah-confirm-btn="btn-danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center text-muted">Belum ada kriteria.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@empty
<div class="alert alert-warning">Belum ada rubrik. Jalankan <code>php artisan db:seed --class=RubrikSeeder</code>.</div>
@endforelse
@endsection
