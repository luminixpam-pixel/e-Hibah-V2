@extends('layouts.app')

@section('title','Master Skema')

@section('content')
{{-- L3 (uji manual #21): tabel memakai table-layout: fixed + colgroup
     (Deskripsi mengambil sisa lebar dan melipat) supaya total lebar
     TERKUNCI 100% wadah — layout otomatis sebelumnya memberi
     Deskripsi lebar sebesar kontennya sehingga Aksi terdorong keluar
     kartu. Deskripsi dipangkas 2 baris + ellipsis (teks utuh di
     title); tombol Aksi ditumpuk vertikal supaya kolomnya ramping. --}}
<style>
    .table-skema { table-layout: fixed; }
    .skema-deskripsi {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>
<h4>Master Skema</h4>
<p class="text-muted small">Plafon dan kuota per skema dipakai validasi pengajuan proposal (Fase 2). Plafon mengikuti angka resmi LPPM; kuota 0 berarti belum ditetapkan LPPM.</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<a href="{{ route('admin.skema.create') }}" class="btn btn-success mb-3">Tambah Skema</a>

{{-- L3 (uji manual #20): tabel dibungkus .table-responsive supaya
     kolom Aksi tidak terpotong / kolom "Skema" tidak terjepit
     ("an/n") di lebar normal; sebelumnya tabel tanpa pembungkus dan
     hanya mengandalkan aturan global display:block di layout. --}}
<div class="table-responsive">
<table class="table table-bordered table-compact table-skema">
<colgroup>
    <col style="width: 135px;">
    <col style="width: 85px;">
    <col style="width: 75px;">
    <col style="width: 100px;">
    <col style="width: 55px;">
    <col>
    <col style="width: 70px;">
</colgroup>
<thead>
<tr>
    <th>Skema</th>
    <th>Bidang</th>
    <th>Jalur</th>
    <th>Plafon (Rp)</th>
    <th>Kuota</th>
    <th>Deskripsi</th>
    <th>Aksi</th>
</tr>
</thead>
<tbody>
@forelse($skemas as $skema)
<tr>
    <td>{{ $skema->label() }}</td>
    <td>{{ $skema->bidang ?? '—' }}</td>
    <td>{{ $skema->jalur ?? '—' }}</td>
    <td>{{ number_format($skema->plafon, 0, ',', '.') }}</td>
    <td>{{ $skema->kuota }}</td>
    <td><div class="skema-deskripsi" title="{{ $skema->deskripsi }}">{{ $skema->deskripsi }}</div></td>
    <td>
        <div class="d-flex flex-column gap-1">
            <a href="{{ route('admin.skema.edit', $skema) }}" class="btn btn-sm btn-warning w-100">Ubah</a>
            <form action="{{ route('admin.skema.destroy', $skema) }}" method="POST" style="display:inline;" data-ehibah-confirm="Hapus skema {{ $skema->kategori }}? Proposal yang memakai skema ini akan kehilangan skemanya." data-ehibah-confirm-title="Hapus Skema" data-ehibah-confirm-label="Hapus" data-ehibah-confirm-btn="btn-danger">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger w-100">Hapus</button>
            </form>
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="7" class="text-center text-muted">Belum ada skema. Tambahkan lima skema: Pembinaan Kesehatan, Pembinaan Humaniora, Kompetisi Kesehatan, Kompetisi Humaniora, Khusus.</td>
</tr>
@endforelse
</tbody>
</table>
</div>
@endsection
