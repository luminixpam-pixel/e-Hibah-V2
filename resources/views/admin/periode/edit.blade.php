@extends('layouts.app')

@section('title','Ubah Periode')

@section('content')
<h4>Ubah Periode — {{ $periode->nama }}</h4>

<form action="{{ route('admin.periode.update', $periode) }}" method="POST">
@csrf
@method('PUT')
<div class="mb-3">
    <label>Nama Periode</label>
    <input type="text" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $periode->nama) }}" placeholder="mis. 2026 Ganjil" required>
    @error('nama')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Tanggal Mulai</label>
    <input type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror" value="{{ old('start_date', $periode->start_date ? $periode->start_date->format('Y-m-d') : '') }}" required>
    @error('start_date')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Tanggal Selesai</label>
    <input type="date" name="end_date" class="form-control @error('end_date') is-invalid @enderror" value="{{ old('end_date', $periode->end_date ? $periode->end_date->format('Y-m-d') : '') }}" required>
    @error('end_date')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Track Periode</label>
    <select name="track" class="form-control @error('track') is-invalid @enderror" required>
        @foreach(\App\Models\HibahPeriod::TRACKS as $track)
            <option value="{{ $track }}" {{ old('track', $periode->track) === $track ? 'selected' : '' }}>{{ \App\Models\HibahPeriod::LABEL_TRACK[$track] }}</option>
        @endforeach
    </select>
    <small class="text-muted">Penelitian: hanya skema penelitian/Khusus. PkM: hanya skema PkM. Semua: kedua track.</small>
    @error('track')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="d-flex flex-wrap gap-2">
    <button class="btn btn-success">Simpan Perubahan</button>
    <a href="{{ route('admin.periode.index') }}" class="btn btn-secondary">Batal</a>
</div>
</form>
@endsection
