@extends('layouts.app')

@section('title', 'Penilaian Monev PkM')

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

    .table thead th {
        background-color: #28a745;
        color: white;
        border: none;
        font-size: 13px;
        font-weight: 600;
        padding: 15px;
        text-align: center;
    }

    .table tbody td {
        padding: 15px;
        vertical-align: middle;
        font-size: 13px;
    }
</style>

<div class="container py-4">
    <div class="main-card">
        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-extrabold text-dark mb-1">Penilaian Monev PkM</h4>
                <p class="text-muted small mb-0">Penilaian Monev I / Monev II untuk proposal PkM yang didanai (DRAF Panduan Hibah Internal PkM UY 2027, 7.4–7.7).</p>
            </div>
        </div>

        {{-- ALERT MESSAGES --}}
        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i> {{ session('error') }}
            </div>
        @endif

        {{-- TABEL PROPOSAL --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th width="5%" style="border-top-left-radius: 15px;">No</th>
                        <th class="text-start" width="32%">Judul Proposal</th>
                        <th width="15%">Pengusul</th>
                        <th width="16%">Skema</th>
                        <th width="12%">Monev I</th>
                        <th width="12%">Monev II</th>
                        <th width="8%" style="border-top-right-radius: 15px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($proposals as $index => $proposal)
                        @php
                            $monevI = $proposal->monevPenilaians->firstWhere('jenis', 'Monev I');
                            $monevII = $proposal->monevPenilaians->firstWhere('jenis', 'Monev II');
                        @endphp
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="text-start">
                                {{ $proposal->judul }}
                                @if ($proposal->no_pengajuan)
                                    <br><small class="text-muted">{{ $proposal->no_pengajuan }}</small>
                                @endif
                            </td>
                            <td>{{ $proposal->user->name ?? '-' }}</td>
                            <td>{{ $proposal->skema?->label() ?? '-' }}</td>
                            <td class="text-center">
                                @if ($monevI)
                                    <strong>{{ number_format((float) $monevI->total, 2, ',', '.') }}</strong>
                                    <br><small class="text-muted">{{ $monevI->kategori }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($monevII)
                                    <strong>{{ number_format((float) $monevII->total, 2, ',', '.') }}</strong>
                                    <br><small class="text-muted">{{ $monevII->kategori }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('monev-penilaian.show', $proposal) }}" class="btn btn-sm btn-success px-3" style="border-radius: 8px;">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada proposal PkM yang didanai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
