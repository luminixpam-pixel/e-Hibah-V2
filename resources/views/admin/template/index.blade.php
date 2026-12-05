@extends('layouts.app')

@section('title','Template Laporan')

@section('content')
<h4>Template Laporan</h4>
<p class="text-muted">Unggah template laporan kemajuan dan laporan akhir. Satu jenis hanya punya satu template aktif — mengunggah jenis yang sama akan menggantikan template lama.</p>

<form action="{{ route('admin.template.upload') }}" method="POST" enctype="multipart/form-data">
@csrf
<div class="mb-3">
    <label>Jenis Template</label>
    <select name="jenis" class="form-control" required>
        <option value="laporan_kemajuan">Laporan Kemajuan</option>
        <option value="laporan_akhir">Laporan Akhir</option>
    </select>
</div>

<div class="mb-3">
    <label>File Template</label>
    <input type="file" name="file_template" class="form-control" accept=".docx,.doc,.pdf,.xlsx" required>
    <small class="form-text text-muted">Format: DOCX, DOC, PDF, atau XLSX. Maksimal 5 MB.</small>
</div>

<button class="btn btn-success">Upload</button>
</form>

<hr>

<table class="table table-bordered">
<thead>
<tr>
    <th>Jenis</th>
    <th>Nama File</th>
    <th>Tanggal</th>
    <th>Aksi</th>
</tr>
</thead>
<tbody>
@forelse($templates as $template)
<tr>
    <td>{{ $template->jenis === 'laporan_akhir' ? 'Laporan Akhir' : 'Laporan Kemajuan' }}</td>
    <td>{{ $template->nama_template }}</td>
    <td>{{ $template->created_at->format('d M Y') }}</td>
    <td>
        <a href="{{ route('template.preview', $template->id) }}" class="btn btn-sm btn-info" target="_blank">Preview</a>
        <a href="{{ route('template.download', $template->id) }}" class="btn btn-sm btn-primary">Unduh</a>
        <form action="{{ route('admin.template.destroy', $template->id) }}" method="POST" style="display:inline;" data-ehibah-confirm="Hapus template {{ $template->jenis === 'laporan_akhir' ? 'Laporan Akhir' : 'Laporan Kemajuan' }}?" data-ehibah-confirm-title="Hapus Template" data-ehibah-confirm-label="Hapus" data-ehibah-confirm-btn="btn-danger">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
        </form>
    </td>
</tr>
@empty
<tr>
    <td colspan="4" class="text-center text-muted">Belum ada template yang diunggah.</td>
</tr>
@endforelse
</tbody>
</table>
@endsection
