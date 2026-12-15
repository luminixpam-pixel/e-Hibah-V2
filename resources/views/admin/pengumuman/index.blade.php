@extends('layouts.app')

@section('title', 'Kelola Pengumuman')

@section('content')
<div class="container mt-4">

    {{-- ===================== HEADER ==================== --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 bg-white p-3 rounded shadow-sm border">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Kelola Pengumuman</h4>
            <p class="text-muted small mb-0">
                Pengumuman tampil di landing page (maksimal 5 terbaru) setelah tanggal terbitnya tiba.
                Tanggal terbit di masa depan berarti pengumuman terjadwal dan belum tampil.
            </p>
        </div>
        <a href="{{ route('admin.pengumuman.create') }}" class="btn btn-success text-nowrap">
            <i class="bi bi-plus-circle me-1"></i> Buat Pengumuman
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif

    {{-- ===================== TABEL PENGUMUMAN ==================== --}}
    <div class="card border-0 shadow-sm overflow-hidden">
        @if ($pengumuman->isEmpty())
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-megaphone fs-1 d-block mb-2"></i>
                Belum ada pengumuman.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="min-width: 960px;">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4" style="min-width: 200px;">Judul</th>
                            <th class="text-nowrap">Kategori</th>
                            <th class="text-nowrap">Tanggal Terbit</th>
                            <th class="text-nowrap">Status Tampil</th>
                            <th class="text-nowrap">Dibuat Oleh</th>
                            <th class="text-end pe-4 text-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengumuman as $item)
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">{{ $item->judul }}</td>
                                <td>
                                    <span class="badge {{ $item->kategori === 'eksternal' ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' }} text-nowrap">
                                        {{ $item->kategori === 'eksternal' ? 'Eksternal' : 'Internal' }}
                                    </span>
                                </td>
                                <td class="text-nowrap">
                                    @if ($item->published_at)
                                        {{ $item->published_at->format('d M Y') }}
                                        <div class="text-muted small">{{ $item->published_at->format('H:i') }} WIB</div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if ($item->published_at && $item->published_at->isFuture())
                                        <span class="badge bg-warning text-dark text-nowrap">Terjadwal</span>
                                        <div class="small text-muted mt-1">Belum tampil di landing page, tampil mulai {{ $item->published_at->format('d M Y H:i') }}.</div>
                                    @elseif ($item->published_at)
                                        <span class="badge bg-success text-nowrap">Tampil di landing page</span>
                                    @else
                                        <span class="badge bg-secondary text-nowrap">Belum diterbitkan</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $item->creator?->name ?? '-' }}</td>
                                <td class="text-end pe-4">
                                    <div class="d-flex flex-nowrap gap-1 justify-content-end">
                                        @if ($item->file)
                                            <a href="{{ asset('storage/' . $item->file) }}" class="btn btn-sm btn-outline-primary text-nowrap" target="_blank" rel="noopener">Unduh File</a>
                                        @endif
                                        <a href="{{ route('admin.pengumuman.edit', $item) }}" class="btn btn-sm btn-warning text-nowrap">Ubah</a>
                                        <form action="{{ route('admin.pengumuman.destroy', $item) }}" method="POST" class="d-inline" data-ehibah-confirm="Hapus pengumuman ini?" data-ehibah-confirm-title="Hapus Pengumuman" data-ehibah-confirm-label="Hapus" data-ehibah-confirm-btn="btn-danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger text-nowrap">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
