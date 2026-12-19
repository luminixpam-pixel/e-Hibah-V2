@extends('layouts.app')

@section('title', 'Laporkan Error')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Laporkan Error</h4>
        <p class="text-muted small mb-0">Jelaskan kendala dan sertakan kode kejadian jika tersedia. Jangan mencantumkan kata sandi atau token.</p>
    </div>

    {{-- B7: konfirmasi pengiriman harus langsung terlihat di halaman ini —
         formulir yang terkirim sebelumnya tampak hanya dikosongkan tanpa
         pesan. Alert dibuat dismissible dengan penanda "Berhasil!" agar
         tidak terlewat. --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><strong>Berhasil!</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <form action="{{ route('error-report.store') }}" method="POST">
        @csrf
        <div class="mb-3">
            <label class="form-label">Judul Error</label>
            <input type="text" name="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Tidak bisa mengunggah proposal" required>
            @error('judul')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="5" placeholder="Jelaskan apa yang terjadi, di halaman mana, dan langkah apa yang dilakukan sebelum error muncul." required>{{ old('deskripsi', is_string(request('kode')) && preg_match('/^[A-Z0-9]{10}$/', request('kode')) ? 'Kode kejadian '.request('kode')."\n" : '') }}</textarea>
            @error('deskripsi')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-success">Kirim Laporan</button>
    </form>
</div>
@endsection
