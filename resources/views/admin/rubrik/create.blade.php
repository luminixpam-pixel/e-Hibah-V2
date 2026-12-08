@extends('layouts.app')

@section('title','Tambah Rubrik Penilaian')

@section('content')
<h4>Tambah Rubrik Penilaian</h4>
<p class="text-muted small">Track adalah nama kategori skema dalam huruf kecil (mis. kompetisi, pembinaan, khusus, pkm) — rubrik ini langsung dipakai proposal yang skemanya berkategori tersebut. Bila suatu kategori belum punya rubrik sendiri, dipakai rubrik penelitian. Total bobot kriteria aktif harus 100. Baris kriteria yang namanya dikosongkan dianggap tidak ada.</p>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('admin.rubrik.store') }}" method="POST">
@csrf

<div class="mb-3">
    <label>Track (huruf kecil, tanpa spasi)</label>
    <input type="text" name="track" list="daftar-kategori" class="form-control @error('track') is-invalid @enderror" value="{{ old('track') }}" placeholder="mis. kompetisi" required>
    <datalist id="daftar-kategori">
        @foreach($kategoris as $kategori)
            <option value="{{ strtolower($kategori) }}">{{ $kategori }}</option>
        @endforeach
    </datalist>
    @error('track')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Nama rubrik</label>
    <input type="text" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama') }}" required>
    @error('nama')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Skala (total nilai maksimal)</label>
    <input type="number" name="skala" class="form-control @error('skala') is-invalid @enderror" value="{{ old('skala', 500) }}" min="1" required>
    @error('skala')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Skor maksimal per kriteria</label>
    <input type="number" name="skor_maks" class="form-control @error('skor_maks') is-invalid @enderror" value="{{ old('skor_maks', 5) }}" min="2" max="10" required>
    @error('skor_maks')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Skor yang diizinkan (pisahkan dengan koma, mis. 1,2,4,5)</label>
    <input type="text" name="skor_diizinkan" class="form-control @error('skor_diizinkan') is-invalid @enderror" value="{{ old('skor_diizinkan', '1,2,4,5') }}" required>
    @error('skor_diizinkan')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Status rubrik</label>
    <select name="aktif" class="form-select">
        <option value="1" {{ old('aktif', '1') === '1' ? 'selected' : '' }}>Aktif — langsung bisa dipakai penilaian</option>
        <option value="0" {{ old('aktif') === '0' ? 'selected' : '' }}>Nonaktif — belum dipakai sampai diaktifkan</option>
    </select>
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
<tbody id="kriteria-body">
@for($i = 0; $i < 4; $i++)
<tr>
    <td>{{ $i + 1 }}</td>
    <td>
        <input type="text" name="kriteria[{{ $i }}][nama]" class="form-control @error('kriteria.'.$i.'.nama') is-invalid @enderror" value="{{ old('kriteria.'.$i.'.nama') }}">
    </td>
    <td>
        <input type="number" name="kriteria[{{ $i }}][bobot]" class="form-control @error('kriteria.'.$i.'.bobot') is-invalid @enderror" value="{{ old('kriteria.'.$i.'.bobot') }}" min="0" max="100" step="0.01">
    </td>
    <td>
        <select name="kriteria[{{ $i }}][aktif]" class="form-select">
            <option value="1" selected>Aktif</option>
            <option value="0">Nonaktif</option>
        </select>
    </td>
</tr>
@endfor
</tbody>
</table>
<button type="button" class="btn btn-outline-secondary btn-sm" id="tambah-kriteria">+ Tambah kriteria</button>
<p class="form-text mt-2">Rumus total: round( Σ (skor ÷ skor maks × bobot × skala ÷ 100) ) atas kriteria aktif saja.</p>

<div class="mt-3">
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-success">Simpan Rubrik</button>
        <a href="{{ route('admin.rubrik.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</div>
</form>

<script>
(function () {
    var tambahBtn = document.getElementById('tambah-kriteria');
    if (!tambahBtn) return;

    tambahBtn.addEventListener('click', function () {
        var body = document.getElementById('kriteria-body');
        var index = body.rows.length;
        var row = body.rows[body.rows.length - 1].cloneNode(true);

        row.cells[0].textContent = index + 1;
        row.querySelectorAll('input, select').forEach(function (el) {
            el.name = el.name.replace(/kriteria\[\d+\]/, 'kriteria[' + index + ']');
            if (el.tagName === 'INPUT') el.value = '';
            if (el.tagName === 'SELECT') el.value = '1';
        });

        body.appendChild(row);
    });
})();
</script>
@endsection
