{{-- resources/views/admin/audit-log/index.blade.php --}}
{{-- Audit Log (AuditLogController@index) — baca saja, admin only --}}
@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
<div class="container mt-4 mb-5">
    <h4 class="fw-bold mb-1">Audit Log</h4>
    <p class="text-muted">Riwayat perubahan status dan data di sistem (siapa, apa, kapan, dari IP mana). Halaman ini hanya untuk dibaca.</p>

    <section class="d-flex flex-wrap gap-3 p-3 bg-success-subtle text-success-emphasis rounded-3 mb-3">
        <strong><i class="bi bi-shield-check"></i> Keamanan hari ini</strong>
        <span>{{ $ringkasan->total }} aktivitas</span>
        <span>{{ (int) $ringkasan->gagal }} login gagal pada akun terdaftar</span>
        <span>{{ (int) $ringkasan->ditolak }} akses ditolak</span>
    </section>
    <form class="row g-2 align-items-end mb-4" method="GET">
        <div class="col-md-4"><label for="cari">Pengguna</label><input id="cari" name="cari" class="form-control" placeholder="Nama atau username" value="{{ request('cari') }}"></div>
        <div class="col-md-3"><label for="jenis">Aktivitas</label>
            <select id="jenis" class="form-select" name="jenis">
                @foreach(['' => 'Semua aktivitas', 'keamanan' => 'Semua keamanan', 'login' => 'Login', 'akses' => 'Akses ditolak', 'peran' => 'Perubahan peran', 'sesi' => 'Sesi', 'unduhan' => 'Unduhan'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(request('jenis') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><label for="tanggal">Tanggal</label><input id="tanggal" type="date" name="tanggal" class="form-control" value="{{ request('tanggal') }}"></div>
        <div class="col-md-2"><button class="btn btn-success w-100"><i class="bi bi-funnel"></i> Terapkan</button></div>
    </form>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aktivitas</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="text-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                <td>{{ $log->user?->name ?? '—' }} <span class="text-muted small">({{ $log->user?->username ?? 'pengguna terhapus' }})</span></td>
                                <td>
                                    @if(str_starts_with($log->activity, 'Keamanan - '))
                                        <span class="badge bg-success-subtle text-success-emphasis">Keamanan</span>
                                    @endif
                                    {{ $log->activity }}
                                </td>
                                <td>{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">Belum ada aktivitas tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $logs->links('pagination.e-hibah') }}
            </div>
        </div>
    </div>
</div>
@endsection
