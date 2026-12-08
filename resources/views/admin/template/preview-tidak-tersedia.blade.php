@extends('layouts.app')

@section('title', 'Pratinjau tidak tersedia')

@section('content')
{{-- Halaman pesan bila berkas template tidak bisa di-preview di browser
     (DOCX/DOC/XLSX, 8 Des 2026): sebelumnya route preview mengarahkan
     ke download sehingga tab preview yang dibuka hanya tampil kosong
     dan pesannya tidak pernah terlihat. Halaman ini dipakai bila route
     preview dibuka langsung (tanpa JS); di dalam aplikasi, tombol
     Preview yang sama menampilkan pesan ini lewat modal pratinjau
     bersama. --}}
<div class="card mx-auto" style="max-width: 560px;">
    <div class="card-body text-center py-5">
        <i class="bi bi-file-earmark-x display-4 text-muted"></i>
        <h5 class="fw-bold mt-3 mb-2">Pratinjau tidak tersedia</h5>
        <p class="text-muted mb-1">File <strong>{{ $template->nama_template }}</strong> tidak bisa ditampilkan di browser karena berformat .{{ $ekstensi }}.</p>
        <p class="text-muted">Silakan unduh untuk membukanya.</p>
        <div class="d-flex flex-wrap gap-2 justify-content-center">
            <a href="{{ route('template.download', $template->id) }}" class="btn btn-primary">
                <i class="bi bi-download me-1"></i> Unduh
            </a>
            <a href="{{ url()->previous() }}" class="btn btn-light">Kembali</a>
        </div>
    </div>
</div>
@endsection
