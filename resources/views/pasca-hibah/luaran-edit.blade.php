@extends('layouts.app')

@section('title', 'Ubah Luaran')

@section('content')
<style>
    body { background-color: #f0fdf4; } /* Tema Hijau YARSI */

    .main-card {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        border: none;
    }

    .form-section {
        background: #fcfdfd;
        border-radius: 15px;
        border: 1px solid #eef2f3;
        padding: 25px;
    }
</style>

<div class="container py-4">
    <div class="main-card">
        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-extrabold text-dark mb-1">Ubah Luaran</h4>
                <p class="text-muted small mb-0">{{ $proposal->judul }}</p>
            </div>
            <a href="{{ route('luaran.show', $proposal) }}" class="btn btn-sm btn-outline-secondary px-3" style="border-radius: 8px;">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

        {{-- ALERT MESSAGES --}}
        @if (session('error'))
            <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i> {{ session('error') }}
            </div>
        @endif

        <div class="form-section">
            <form action="{{ route('luaran.update', $luaran) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold small text-muted">Jenis Luaran</label>
                        <select name="jenis" id="jenis-luaran" class="form-select @error('jenis') is-invalid @enderror" required style="border-radius: 10px; padding: 10px;">
                            @foreach (\App\Models\Luaran::JENIS as $jenis)
                                <option value="{{ $jenis }}" {{ old('jenis', $luaran->jenis) == $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                            @endforeach
                        </select>
                        @error('jenis')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold small text-muted">Status</label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required style="border-radius: 10px; padding: 10px;">
                            @foreach (['Draft', 'Submitted', 'Published', 'Granted'] as $status)
                                <option value="{{ $status }}" {{ old('status', $luaran->status) == $status ? 'selected' : '' }}>{{ $status }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    {{-- L12 (uji manual #20): kolom file dilebarkan
                         col-md-4 → col-md-8 supaya nama file tampil
                         lebih lengkap. --}}
                    <div class="col-md-8 mb-3">
                        <label class="form-label fw-bold small text-muted" id="label-file-luaran">File Baru (PDF, maks 2 MB, opsional — file lama dihapus bila diganti)</label>
                        <input type="file" name="file" id="file-luaran" class="form-control @error('file') is-invalid @enderror" accept=".pdf" style="border-radius: 10px; padding: 10px;">
                        <small id="petunjuk-file-luaran" class="form-text text-muted">Hanya file PDF, maksimal 2 MB.</small>
                        @error('file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @if ($luaran->file)
                            <div class="mt-2 small">
                                File saat ini:
                                <a href="{{ route('luaran.download', $luaran) }}" class="fw-bold">Unduh file</a>
                                <button type="button" class="btn btn-link btn-sm fw-bold p-0" data-preview-url="{{ route('luaran.preview', $luaran) }}" data-previewable="{{ in_array(strtolower(pathinfo($luaran->file ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}" data-preview-title="{{ $luaran->judul }}" data-download-url="{{ route('luaran.download', $luaran) }}"><i class="bi bi-eye"></i> Preview</button>
                            </div>
                        @endif
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label fw-bold small text-muted">Tautan / Alamat Web Jurnal (Opsional)</label>
                        <input type="url" name="tautan_jurnal" class="form-control @error('tautan_jurnal') is-invalid @enderror" value="{{ old('tautan_jurnal', $luaran->tautan_jurnal) }}" placeholder="Contoh: https://jurnal.yarsi.ac.id/index.php/.../article/view/123" maxlength="2048" style="border-radius: 10px; padding: 10px;">
                        @error('tautan_jurnal')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 mb-4">
                        <label class="form-label fw-bold small text-muted">Judul Luaran</label>
                        <input type="text" name="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul', $luaran->judul) }}" maxlength="255" required style="border-radius: 10px; padding: 10px;">
                        @error('judul')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <button type="submit" class="btn btn-success px-5 fw-bold shadow-sm" style="border-radius: 10px; height: 45px;">
                    <i class="bi bi-check-circle me-2"></i>Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var jenisSelect = document.getElementById('jenis-luaran');
    var fileInput = document.getElementById('file-luaran');
    var fileLabel = document.getElementById('label-file-luaran');
    var fileHint = document.getElementById('petunjuk-file-luaran');
    if (!jenisSelect || !fileInput) return;

    // Atribut accept + petunjuk mengikuti jenis yang dipilih (UX saja —
    // validasi server di LuaranController tetap menjadi otoritas).
    function sesuaikanFileLuaran() {
        if (jenisSelect.value === 'Video') {
            fileInput.setAttribute('accept', '.mp4,.mov,.avi,.webm');
            if (fileLabel) fileLabel.textContent = 'File Baru (Video: mp4, mov, avi, webm — maks 8 MB, opsional — file lama dihapus bila diganti)';
            if (fileHint) fileHint.textContent = 'Hanya file video (mp4, mov, avi, webm), maksimal 8 MB.';
        } else {
            fileInput.setAttribute('accept', '.pdf');
            if (fileLabel) fileLabel.textContent = 'File Baru (PDF, maks 2 MB, opsional — file lama dihapus bila diganti)';
            if (fileHint) fileHint.textContent = 'Hanya file PDF, maksimal 2 MB.';
        }
    }

    jenisSelect.addEventListener('change', sesuaikanFileLuaran);
    sesuaikanFileLuaran();
});
</script>
@endpush
