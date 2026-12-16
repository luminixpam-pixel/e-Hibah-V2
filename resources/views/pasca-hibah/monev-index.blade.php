@extends('layouts.app')

@section('title', 'Temuan Monev')

@section('content')
<style>
/* ===== HALAMAN TEMUAN MONEV (dirapikan 15 Des 2026) ===== */
.halaman-monev .main-card {
    background: #fff;
    border: 1px solid #e5eee7;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
}
.halaman-monev h4 { color: #216b45; }
.halaman-monev h5 { color: #216b45; }

.halaman-monev .ringkasan-monev {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 18px;
}
.halaman-monev .ringkasan-item {
    flex: 1 1 140px;
    background: #f4faf5;
    border: 1px solid #e2eee5;
    border-radius: 12px;
    padding: 12px 14px;
}
.halaman-monev .ringkasan-item .label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: #64756a;
    font-weight: 700;
}
.halaman-monev .ringkasan-item .nilai {
    font-size: 22px;
    font-weight: 800;
    color: #216b45;
    line-height: 1.2;
}

.halaman-monev .cari-monev { max-width: 420px; margin-bottom: 16px; }

.halaman-monev .table-responsive {
    width: 100%;
    overflow-x: auto;
    border-radius: 14px;
    border: 1px solid #dcebe1;
}
.halaman-monev .table { width: 100%; margin-bottom: 0; }
.halaman-monev .table thead th {
    background-color: #e8f5ed;
    color: #216b45;
    font-size: 13px;
    font-weight: 700;
    text-align: center;
    vertical-align: middle;
    padding: 12px;
    white-space: nowrap;
    border-bottom: 1px solid #d9e9df;
}
.halaman-monev .table tbody td {
    color: #495057;
    font-size: 13px;
    padding: 12px;
    vertical-align: middle;
    border-bottom: 1px solid #edf1ee;
}
.halaman-monev .table tbody tr:last-child td { border-bottom: none; }
.halaman-monev .table tbody tr:hover td { background-color: #f5fbf7; }

.halaman-monev .badge-status {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.halaman-monev .badge-open { background: #fff3cd; color: #856404; border: 1px solid #ffe69c; }
.halaman-monev .badge-in-review { background: #cfe2ff; color: #084298; border: 1px solid #b6d4fe; }
.halaman-monev .badge-closed { background: #d1e7dd; color: #0f5132; border: 1px solid #a3cfbb; }

.halaman-monev .aksi-monev {
    display: flex;
    flex-wrap: nowrap;
    gap: 6px;
    justify-content: flex-end;
    white-space: nowrap;
}
.halaman-monev .btn-lihat,
.halaman-monev .btn-monev-file {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 11px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
}
.halaman-monev .btn-lihat {
    background: #198754;
    border: 1px solid #198754;
    color: #fff;
}
.halaman-monev .btn-lihat:hover { background: #146c43; color: #fff; }
.halaman-monev .btn-monev-file {
    background: #fff;
    border: 1px solid #b8d9c1;
    color: #216b45;
}
.halaman-monev .btn-monev-file:hover { background: #e8f5ed; color: #216b45; }

@media (max-width: 768px) {
    .halaman-monev .main-card { padding: 16px; }
    .halaman-monev .cari-monev { max-width: 100%; }
    .halaman-monev .table thead th,
    .halaman-monev .table tbody td { font-size: 12px; padding: 10px 9px; }
    .halaman-monev .aksi-monev { justify-content: flex-start; }
}
</style>

<div class="container-fluid px-0 py-4 halaman-monev">
    <div class="main-card">
        {{-- HEADER --}}
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Temuan Monitoring &amp; Evaluasi</h4>
                <p class="text-muted small mb-0">Temuan monev pada proposal yang sudah Disetujui, beserta tindak lanjut RTL.</p>
            </div>
            <div class="text-success small fw-bold text-nowrap">
                <i class="bi bi-calendar-check me-1"></i> {{ now()->translatedFormat('d F Y') }}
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
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            </div>
        @endif

        {{-- RINGKASAN --}}
        <div class="ringkasan-monev">
            <div class="ringkasan-item">
                <div class="label">Total Temuan</div>
                <div class="nilai">{{ $findings->count() }}</div>
            </div>
            <div class="ringkasan-item">
                <div class="label">Open</div>
                <div class="nilai">{{ $findings->where('status_temuan', 'Open')->count() }}</div>
            </div>
            <div class="ringkasan-item">
                <div class="label">In Review</div>
                <div class="nilai">{{ $findings->where('status_temuan', 'In_Review')->count() }}</div>
            </div>
            <div class="ringkasan-item">
                <div class="label">Closed</div>
                <div class="nilai">{{ $findings->where('status_temuan', 'Closed')->count() }}</div>
            </div>
            <div class="ringkasan-item">
                <div class="label">Didanai Tanpa Temuan</div>
                <div class="nilai">{{ $proposalTanpaTemuan->count() }}</div>
            </div>
        </div>

        <div class="cari-monev">
            <input type="text" id="cari-monev" class="form-control" autocomplete="off"
                   placeholder="Cari judul proposal, pengusul, atau uraian temuan...">
        </div>

        {{-- TABEL TEMUAN --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle" style="min-width: 880px;">
                <thead>
                    <tr>
                        <th style="width: 44px;">No</th>
                        <th class="text-start" style="min-width: 220px;">Judul Proposal &amp; Pengusul</th>
                        <th class="text-start" style="min-width: 240px;">Uraian Temuan</th>
                        <th>Status Temuan</th>
                        <th>Diperbarui</th>
                        <th class="text-end pe-3" style="min-width: 560px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($findings as $index => $finding)
                        <tr class="baris-monev">
                            <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>
                            <td>
                                <div class="fw-bold text-dark mb-1">{{ Str::limit($finding->proposal->judul ?? '-', 70) }}</div>
                                <div class="text-primary small">
                                    <i class="bi bi-person-circle me-1"></i> {{ $finding->proposal->user->name ?? '-' }}
                                </div>
                            </td>
                            <td>{{ Str::limit($finding->uraian_temuan, 120) }}</td>
                            <td class="text-center">
                                @if ($finding->status_temuan === 'Open')
                                    <span class="badge-status badge-open">Open</span>
                                @elseif ($finding->status_temuan === 'In_Review')
                                    <span class="badge-status badge-in-review">In Review</span>
                                @else
                                    <span class="badge-status badge-closed">Closed</span>
                                @endif
                            </td>
                            <td class="text-center small text-muted text-nowrap">{{ $finding->updated_at->translatedFormat('d M Y') }}</td>
                            <td class="pe-3">
                                <div class="aksi-monev">
                                    <a href="{{ route('monev.show', $finding->proposal_id) }}" class="btn-lihat">
                                        <i class="bi bi-eye-fill"></i><span>Lihat</span>
                                    </a>
                                    {{-- Berkas RTL & bukti perbaikan: tombol
                                         Preview + Unduh mengikuti pola
                                         ehibahPreview yang sama dengan halaman
                                         lain (atribut data-preview-*; handler
                                         global di layouts/app.blade.php yang
                                         membuka modal bersama). Hanya tampil
                                         bila berkasnya ada. --}}
                                    @if ($finding->file_rtl)
                                        <button type="button" class="btn-monev-file" data-preview-url="{{ route('monev.preview', [$finding, 'rtl']) }}" data-previewable="{{ in_array(strtolower(pathinfo($finding->file_rtl ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}" data-preview-title="RTL - {{ $finding->proposal->judul ?? '' }}" data-download-url="{{ route('monev.download', [$finding, 'rtl']) }}">
                                            <i class="bi bi-eye-fill"></i><span>Preview RTL</span>
                                        </button>
                                        <a href="{{ route('monev.download', [$finding, 'rtl']) }}" class="btn-monev-file">
                                            <i class="bi bi-file-earmark-arrow-down-fill"></i><span>Unduh RTL</span>
                                        </a>
                                    @endif
                                    @if ($finding->bukti_perbaikan)
                                        <button type="button" class="btn-monev-file" data-preview-url="{{ route('monev.preview', [$finding, 'bukti']) }}" data-previewable="{{ in_array(strtolower(pathinfo($finding->bukti_perbaikan ?? '', PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx'], true) ? '1' : '0' }}" data-preview-title="Bukti Perbaikan - {{ $finding->proposal->judul ?? '' }}" data-download-url="{{ route('monev.download', [$finding, 'bukti']) }}">
                                            <i class="bi bi-eye-fill"></i><span>Preview Bukti</span>
                                        </button>
                                        <a href="{{ route('monev.download', [$finding, 'bukti']) }}" class="btn-monev-file">
                                            <i class="bi bi-file-earmark-arrow-down-fill"></i><span>Unduh Bukti</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-clipboard-check fs-1 d-block mb-2"></i>
                                Belum ada temuan monev.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Proposal yang sudah didanai tapi BELUM punya temuan monev:
             jalan masuk ke form "Catat Temuan Monev Baru" di
             monev.show untuk LPPM; peran lain hanya melihat. --}}
        @if ($proposalTanpaTemuan->isNotEmpty())
            <div class="mt-5">
                <h5 class="fw-bold mb-1">
                    Proposal Didanai Tanpa Temuan
                    <span class="badge bg-success ms-1">{{ $proposalTanpaTemuan->count() }}</span>
                </h5>
                <p class="text-muted small mb-3">Proposal yang sudah Disetujui pendanaannya dan belum memiliki temuan monev.</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle" style="min-width: 560px;">
                        <thead>
                            <tr>
                                <th style="width: 44px;">No</th>
                                <th class="text-start">Judul Proposal &amp; Pengusul</th>
                                <th class="text-end pe-3" style="width: 170px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($proposalTanpaTemuan as $index => $proposal)
                                <tr class="baris-monev">
                                    <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark mb-1">{{ Str::limit($proposal->judul ?? '-', 90) }}</div>
                                        <div class="text-primary small">
                                            <i class="bi bi-person-circle me-1"></i> {{ $proposal->user->name ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('monev.show', $proposal->id) }}" class="btn-lihat">
                                            <i class="bi bi-clipboard-plus-fill"></i>
                                            <span>{{ $user->role === 'lppm' ? 'Catat Temuan' : 'Lihat' }}</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('cari-monev');
    if (!input) return;
    input.addEventListener('input', function () {
        const keyword = this.value.toLowerCase().trim();
        document.querySelectorAll('.baris-monev').forEach(function (row) {
            row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
        });
    });
});
</script>
@endsection
