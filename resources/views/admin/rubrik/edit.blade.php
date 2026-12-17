@extends('layouts.app')

@section('title','Ubah Rubrik Penilaian')

@section('content')
<h4>Ubah Rubrik — {{ $rubrik->nama }}</h4>
<p class="text-muted small">Track rubrik tidak bisa diubah. Total bobot kriteria aktif harus 100. Perubahan tidak memengaruhi review yang sudah tersimpan — review lama memakai snapshot rubrik saat submit.</p>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('admin.rubrik.update', $rubrik) }}" method="POST">
@csrf
@method('PUT')

<div class="mb-3">
    <label>Track</label>
    <input type="text" class="form-control" value="{{ $rubrik->track }}" disabled title="Track rubrik tidak bisa diubah">
</div>

<div class="mb-3">
    <label>Nama rubrik</label>
    <input type="text" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $rubrik->nama) }}" required>
    @error('nama')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Skala (total nilai maksimal)</label>
    <input type="number" name="skala" class="form-control @error('skala') is-invalid @enderror" value="{{ old('skala', $rubrik->skala) }}" min="1" required>
    @error('skala')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Skor maksimal per kriteria</label>
    <input type="number" name="skor_maks" class="form-control @error('skor_maks') is-invalid @enderror" value="{{ old('skor_maks', $rubrik->skor_maks) }}" min="2" max="10" required>
    @error('skor_maks')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Skor yang diizinkan (pisahkan dengan koma, mis. 1,2,4,5)</label>
    <input type="text" name="skor_diizinkan" class="form-control @error('skor_diizinkan') is-invalid @enderror" value="{{ old('skor_diizinkan', implode(',', $rubrik->skor_diizinkan ?? [])) }}" required>
    @error('skor_diizinkan')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<h5 class="fw-bold mt-4">Kriteria</h5>
<table class="table table-bordered">
<thead>
<tr>
    <th style="width: 50px;">No</th>
    <th>Nama kriteria</th>
    <th style="width: 140px;">Bobot (%)</th>
    <th style="width: 120px;">Aktif</th>
</tr>
</thead>
<tbody>
@foreach($rubrik->kriterias as $index => $kriteria)
<tr>
    <td>{{ $kriteria->urutan }}</td>
    <td>
        <input type="hidden" name="kriteria[{{ $index }}][id]" value="{{ $kriteria->id }}">
        <input type="text" name="kriteria[{{ $index }}][nama]" class="form-control @error('kriteria.'.$index.'.nama') is-invalid @enderror" value="{{ old('kriteria.'.$index.'.nama', $kriteria->nama) }}" required>
    </td>
    <td>
        <input type="number" name="kriteria[{{ $index }}][bobot]" class="form-control @error('kriteria.'.$index.'.bobot') is-invalid @enderror" value="{{ old('kriteria.'.$index.'.bobot', $kriteria->bobot) }}" min="0" max="100" step="0.01" required>
    </td>
    <td>
        <select name="kriteria[{{ $index }}][aktif]" class="form-select">
            <option value="1" {{ old('kriteria.'.$index.'.aktif', $kriteria->aktif ? '1' : '0') === '1' ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ old('kriteria.'.$index.'.aktif', $kriteria->aktif ? '1' : '0') === '0' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </td>
</tr>
@endforeach
</tbody>
</table>
<p class="form-text">Rumus total: round( Σ (skor ÷ skor maks × bobot × skala ÷ 100) ) atas kriteria aktif saja.</p>

<div class="d-flex flex-wrap gap-2">
    <button class="btn btn-success">Simpan Perubahan</button>
    <a href="{{ route('admin.rubrik.index') }}" class="btn btn-secondary">Batal</a>
</div>
</form>
@endsection
