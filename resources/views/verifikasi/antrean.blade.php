@extends('layouts.app')

@section('content')
<div class="container-fluid px-0 mt-4">
    <div class="card shadow-sm" style="border-radius: 12px;">
        <div class="card-body">
            <h4 class="fw-bold mb-1" style="color:#216b45;">
                <i class="bi bi-hourglass-split me-1"></i> Antrean Verifikasi Fakultas
            </h4>
            <p class="text-muted mb-4">
                Menunggu verifikasi: {{ $menunggu->count() }} ·
                Lolos Verifikasi Fakultas: {{ $lolos->count() }} ·
                Revisi Verifikasi Fakultas: {{ $revisi->count() }}
            </p>

            @foreach ([
                ['Menunggu Verifikasi', $menunggu, true],
                ['Lolos Verifikasi Fakultas', $lolos, false],
                ['Revisi Verifikasi Fakultas', $revisi, false],
            ] as [$judulKelompok, $daftar, $perluAksi])
                <h5 class="fw-bold mt-4 mb-2" style="color:#216b45;">
                    {{ $judulKelompok }}
                    <span class="badge bg-success ms-1">{{ $daftar->count() }}</span>
                </h5>
                <div class="table-responsive shadow-sm mb-3" style="border-radius: 12px;">
                    <table class="table table-bordered table-hover align-middle bg-white mb-0">
                        <thead class="table-light text-center">
                            <tr>
                                <th style="width:32px;">No</th>
                                <th style="min-width:100px;">No. Pengajuan</th>
                                <th>Judul Proposal</th>
                                <th style="min-width:120px;">Pengusul</th>
                                <th style="min-width:140px;">Fakultas</th>
                                <th style="min-width:110px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $i => $p)
                                <tr>
                                    <td class="text-center">{{ $i + 1 }}</td>
                                    <td class="text-center text-nowrap">{{ $p->no_pengajuan ?? '—' }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $p->judul }}</div>
                                        @if ($p->skema)
                                            <small class="text-muted d-block">{{ $p->skema->label() }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $p->user->name ?? '-' }}</td>
                                    <td>{{ $p->fakultas->nama_fakultas ?? '-' }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('proposal.tinjau', $p->id) }}"
                                           class="btn btn-sm {{ $perluAksi ? 'btn-success' : 'btn-outline-success' }}">
                                            {{ $perluAksi ? 'Tinjau & Verifikasi' : 'Tinjau' }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        Tidak ada proposal pada kelompok ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
