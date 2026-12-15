@extends('layouts.app')

@section('title','Template Dokumen')

@section('content')
<h4>Template Dokumen</h4>
<p class="text-muted">Unggah template proposal penelitian, proposal PkM, laporan kemajuan penelitian, laporan kemajuan PkM, laporan kemajuan (generik, dipakai bila template kategori belum diunggah), dan laporan akhir. Satu jenis hanya punya satu template aktif — mengunggah jenis yang sama akan menggantikan template lama.</p>

<form action="{{ route('admin.template.upload') }}" method="POST" enctype="multipart/form-data">
@csrf
<div class="mb-3">
    <label>Jenis Template</label>
    <select name="jenis" class="form-control" required>
        <option value="proposal_penelitian">Proposal Penelitian</option>
        <option value="proposal_pkm">Proposal PkM</option>
        <option value="laporan_kemajuan_penelitian">Laporan Kemajuan Penelitian</option>
        <option value="laporan_kemajuan_pkm">Laporan Kemajuan PkM</option>
        <option value="laporan_kemajuan">Laporan Kemajuan (Generik)</option>
        <option value="laporan_akhir">Laporan Akhir</option>
        <option value="laporan_akhir_penelitian">Laporan Akhir Penelitian</option>
        <option value="laporan_akhir_pkm">Laporan Akhir PkM</option>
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
    <td>{{ \App\Http\Controllers\TemplateController::LABEL_JENIS_TEMPLATE[$template->jenis] ?? ucwords(str_replace('_', ' ', $template->jenis)) }}</td>
    <td>{{ $template->nama_template }}</td>
    <td>{{ $template->created_at->format('d M Y') }}</td>
    <td>
        <div class="d-flex flex-wrap gap-2">
            {{-- Preview template (8 Des 2026): memakai alur modal pratinjau
                 bersama di layouts/app (data-preview-url) seperti tombol
                 preview di halaman laporan kemajuan — bukan lagi anchor
                 target=_blank ke route preview. Untuk DOCX/DOC/XLSX
                 (data-previewable="0") handler menampilkan pesan
                 "Pratinjau tidak tersedia" di dalam modal, bukan tab
                 kosong; untuk PDF/gambar modal menampilkan isi berkas. --}}
            <button type="button" class="btn btn-sm btn-info"
                    data-preview-url="{{ route('template.preview', $template->id) }}"
                    data-previewable="{{ $template->isi_html || in_array(strtolower(pathinfo($template->file_path ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}"
                    data-preview-title="{{ $template->nama_template }}"
                    data-download-url="{{ route('template.download', $template->id) }}">Preview</button>
            <a href="{{ route('template.download', $template->id) }}" class="btn btn-sm btn-primary">Unduh</a>
            <a href="{{ route('admin.template.edit', $template->id) }}" class="btn btn-sm btn-warning">Edit Isi</a>
            <form action="{{ route('admin.template.destroy', $template->id) }}" method="POST" style="display:inline;" data-ehibah-confirm="Hapus template {{ \App\Http\Controllers\TemplateController::LABEL_JENIS_TEMPLATE[$template->jenis] ?? ucwords(str_replace('_', ' ', $template->jenis)) }}?" data-ehibah-confirm-title="Hapus Template" data-ehibah-confirm-label="Hapus" data-ehibah-confirm-btn="btn-danger">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
        </div>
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
