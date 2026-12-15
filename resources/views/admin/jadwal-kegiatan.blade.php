@extends('layouts.app')

@section('title', 'Edit Jadwal Kegiatan')

@section('content')
<div class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 bg-white p-3 rounded shadow-sm border">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Edit Jadwal Kegiatan</h4>
            <p class="text-muted small mb-0">
                Ubah judul, tanggal, dan warna kegiatan yang tampil di kalender &amp; timeline hibah.
                Tanggal selesai boleh dikosongkan untuk kegiatan satu hari.
            </p>
        </div>
        <a href="{{ route('monitoring.kalender') }}" class="btn btn-sm btn-outline-secondary text-nowrap">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Kalender
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="alert alert-info">
        <strong>Penerimaan Proposal</strong>
        @if($hibahPeriod)
            ({{ $hibahPeriod->start_date?->format('d M Y') }} – {{ $hibahPeriod->end_date?->format('d M Y') }})
        @endif
        tidak diedit di sini karena tanggalnya juga mengatur buka/tutup pengajuan.
        Ubah lewat form periode di halaman kalender.
    </div>

    <form action="{{ route('monitoring.kalender.jadwal.update') }}" method="POST">
        @csrf
        @method('PUT')
        <div class="card border-0 shadow-sm overflow-hidden mb-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="min-width: 860px;">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4" style="min-width: 260px;">Judul Kegiatan</th>
                            <th class="text-nowrap">Tanggal Mulai</th>
                            <th class="text-nowrap">Tanggal Selesai</th>
                            <th class="text-nowrap">Warna</th>
                            <th class="text-center pe-4">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($jadwal as $i => $item)
                            <tr>
                                <td class="ps-4">
                                    <input type="hidden" name="jadwal[{{ $i }}][id]" value="{{ $item->id }}">
                                    <input type="text" name="jadwal[{{ $i }}][judul]" class="form-control"
                                           value="{{ old("jadwal.$i.judul", $item->judul) }}" maxlength="255">
                                </td>
                                <td>
                                    <input type="date" name="jadwal[{{ $i }}][tanggal_mulai]" class="form-control"
                                           value="{{ old("jadwal.$i.tanggal_mulai", $item->tanggal_mulai?->format('Y-m-d')) }}">
                                </td>
                                <td>
                                    <input type="date" name="jadwal[{{ $i }}][tanggal_selesai]" class="form-control"
                                           value="{{ old("jadwal.$i.tanggal_selesai", $item->tanggal_selesai?->format('Y-m-d')) }}">
                                </td>
                                <td>
                                    <input type="color" name="jadwal[{{ $i }}][warna]" class="form-control form-control-color"
                                           value="{{ old("jadwal.$i.warna", $item->warna) }}" title="Warna balok kalender">
                                </td>
                                <td class="text-center pe-4">
                                    <input type="checkbox" name="jadwal[{{ $i }}][hapus]" value="1" class="form-check-input"
                                           title="Centang lalu Simpan untuk menghapus kegiatan ini">
                                </td>
                            </tr>
                        @endforeach
                        @php $baru = $jadwal->count(); @endphp
                        <tr class="table-light">
                            <td class="ps-4">
                                <input type="text" name="jadwal[{{ $baru }}][judul]" class="form-control"
                                       value="{{ old("jadwal.$baru.judul") }}" maxlength="255"
                                       placeholder="Kegiatan baru (kosongkan bila tidak menambah)">
                            </td>
                            <td>
                                <input type="date" name="jadwal[{{ $baru }}][tanggal_mulai]" class="form-control"
                                       value="{{ old("jadwal.$baru.tanggal_mulai") }}">
                            </td>
                            <td>
                                <input type="date" name="jadwal[{{ $baru }}][tanggal_selesai]" class="form-control"
                                       value="{{ old("jadwal.$baru.tanggal_selesai") }}">
                            </td>
                            <td>
                                <input type="color" name="jadwal[{{ $baru }}][warna]" class="form-control form-control-color"
                                       value="{{ old("jadwal.$baru.warna", '#2e7d32') }}" title="Warna balok kalender">
                            </td>
                            <td class="text-center pe-4 text-muted small">baru</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <button type="submit" class="btn btn-success">
            <i class="bi bi-save me-1"></i> Simpan Jadwal
        </button>
    </form>
</div>
@endsection
