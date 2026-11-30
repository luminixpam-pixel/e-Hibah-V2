@extends('layouts.app')

@section('title','Rubrik Penilaian')

@section('content')
<h4>Rubrik Penilaian</h4>
<p class="text-muted small">Rubrik penilaian reviewer per track, dikelola dari database (Tier 2, 30 Nov 2026). Total nilai dihitung dari rubrik ini — bukan dari konstanta di kode. Review yang sudah tersimpan memakai snapshot rubrik saat submit, jadi perubahan di sini tidak mengubah rincian review lama.</p>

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
            <span class="badge bg-secondary">Skala 0–{{ $rubrik->skala }}</span>
            <span class="badge bg-secondary">Skor maks {{ $rubrik->skor_maks }}</span>
            <span class="badge bg-secondary">Skor diizinkan: {{ implode(', ', $rubrik->skor_diizinkan ?? []) }}</span>
            <a href="{{ route('admin.rubrik.edit', $rubrik) }}" class="btn btn-sm btn-warning ms-2">Ubah</a>
        </span>
    </div>
    <table class="table table-bordered mb-0">
        <thead>
            <tr>
                <th style="width: 60px;">No</th>
                <th>Kriteria</th>
                <th style="width: 120px;">Bobot (%)</th>
                <th style="width: 100px;">Aktif</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rubrik->kriterias as $kriteria)
            <tr>
                <td>{{ $kriteria->urutan }}</td>
                <td>{{ $kriteria->nama }}</td>
                <td>{{ number_format($kriteria->bobot, 2, ',', '.') }}</td>
                <td>{{ $kriteria->aktif ? 'Ya' : 'Tidak' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center text-muted">Belum ada kriteria.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@empty
<div class="alert alert-warning">Belum ada rubrik. Jalankan <code>php artisan db:seed --class=RubrikSeeder</code>.</div>
@endforelse
@endsection
