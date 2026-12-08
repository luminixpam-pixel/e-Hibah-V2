@extends('layouts.app')

@section('title','Ubah Skema')

@section('content')
<h4>Ubah Skema — {{ $skema->label() }}</h4>

<form action="{{ route('admin.skema.update', $skema) }}" method="POST">
@csrf
@method('PUT')
<div class="mb-3">
    <label>Kategori</label>
    <select name="kategori" class="form-control @error('kategori') is-invalid @enderror" required>
        @foreach(['Pembinaan', 'Kompetisi', 'Khusus', 'PkM'] as $kategori)
            <option value="{{ $kategori }}" {{ old('kategori', $skema->kategori) === $kategori ? 'selected' : '' }}>{{ $kategori }}</option>
        @endforeach
    </select>
    @error('kategori')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Bidang (kosongkan untuk Khusus dan PkM)</label>
    <select name="bidang" class="form-control @error('bidang') is-invalid @enderror">
        <option value="">— Tanpa bidang —</option>
        @foreach(['Kesehatan', 'Humaniora'] as $bidang)
            <option value="{{ $bidang }}" {{ old('bidang', $skema->bidang) === $bidang ? 'selected' : '' }}>{{ $bidang }}</option>
        @endforeach
    </select>
    @error('bidang')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Jalur (wajib untuk PkM, kosongkan untuk kategori lain)</label>
    <select name="jalur" class="form-control @error('jalur') is-invalid @enderror">
        <option value="">— Tanpa jalur —</option>
        @foreach(\App\Models\Skema::JALURS as $jalur)
            <option value="{{ $jalur }}" {{ old('jalur', $skema->jalur) === $jalur ? 'selected' : '' }}>{{ $jalur }}</option>
        @endforeach
    </select>
    @error('jalur')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Plafon (Rp)</label>
    <input type="number" name="plafon" class="form-control @error('plafon') is-invalid @enderror" value="{{ old('plafon', $skema->plafon) }}" min="0" step="0.01" required>
    @error('plafon')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Kuota (maks keikutsertaan per dosen per kategori)</label>
    <input type="number" name="kuota" class="form-control @error('kuota') is-invalid @enderror" value="{{ old('kuota', $skema->kuota) }}" min="0" required>
    @error('kuota')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Maks Tim (orang, ketua + anggota)</label>
    <input type="number" name="maks_tim" class="form-control @error('maks_tim') is-invalid @enderror" value="{{ old('maks_tim', $skema->maks_tim) }}" min="1">
    <small class="form-text text-muted">Kosongkan untuk memakai aturan baku kategori — Kompetisi 3, Khusus 1, lainnya tanpa batas.</small>
    @error('maks_tim')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Komposisi Tim (tampil di popup detail skema)</label>
    <textarea name="komposisi_tim" class="form-control @error('komposisi_tim') is-invalid @enderror" rows="2">{{ old('komposisi_tim', $skema->komposisi_tim) }}</textarea>
    <small class="form-text text-muted">Kosongkan untuk memakai teks bawaan sesuai kategori (mis. Kompetisi: total 3 orang per proposal).</small>
    @error('komposisi_tim')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Deskripsi</label>
    <textarea name="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="3">{{ old('deskripsi', $skema->deskripsi) }}</textarea>
    @error('deskripsi')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label>Persyaratan (per point — tampil di popup detail skema)</label>
    <small class="form-text text-muted d-block mb-2">Ubah tiap point terpisah. Kosongkan sebuah point untuk menghapusnya. Tulis "Label: isi" untuk paragraf berlabel, atau "Label:" lalu baris "- butir" untuk daftar.</small>
    @php
        $blokSyarat = old('syarat_blok', $skema->blokSyarat());
        // Satu kolom kosong untuk menambah point baru.
        $blokSyarat[] = '';
    @endphp
    <div id="daftarBlokSyarat">
        @foreach ($blokSyarat as $indeks => $blok)
            @php
                $labelBlok = $blok !== '' ? \App\Models\Skema::labelBlokSyarat($blok) : null;
            @endphp
            <div class="mb-2">
                <label class="small text-muted">{{ $labelBlok ?? ($blok === '' ? 'Bagian baru' : 'Bagian') }}</label>
                <textarea name="syarat_blok[]" class="form-control @error('syarat_blok.'.$indeks) is-invalid @enderror" rows="{{ min(6, max(2, substr_count($blok, "\n") + 1)) }}">{{ $blok }}</textarea>
                @error('syarat_blok.'.$indeks)
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        @endforeach
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="tambahBlokSyarat">+ Tambah point persyaratan</button>
    @error('syarat_blok')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div class="d-flex flex-wrap gap-2">
    <button class="btn btn-success">Simpan Perubahan</button>
    <a href="{{ route('admin.skema.index') }}" class="btn btn-secondary">Batal</a>
</div>
</form>

<script>
document.getElementById('tambahBlokSyarat').addEventListener('click', function () {
    var wadah = document.getElementById('daftarBlokSyarat');
    var div = document.createElement('div');
    div.className = 'mb-2';
    div.innerHTML = '<label class="small text-muted">Bagian baru</label>' +
        '<textarea name="syarat_blok[]" class="form-control" rows="3"></textarea>';
    wadah.appendChild(div);
});
</script>
@endsection
