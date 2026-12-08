@extends('layouts.app')

@section('title', 'Penilaian Monev PkM — ' . Str::limit($proposal->judul, 40))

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

    .penilaian-card {
        background: #fcfdfd;
        border-radius: 15px;
        border: 1px solid #eef2f3;
        padding: 25px;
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

    .badge-kategori {
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 700;
    }

    .badge-sesuai { background-color: #e8f5e9; color: #2e7d32; }
    .badge-catatan { background-color: #e3f2fd; color: #1565c0; }
    .badge-perbaikan { background-color: #fff3cd; color: #856404; }
    .badge-perhatian { background-color: #fdecea; color: #b71c1c; }
</style>

<div class="container py-4">
    <div class="main-card">
        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-extrabold text-dark mb-1">Penilaian Monev PkM</h4>
                <p class="text-muted small mb-1">{{ $proposal->judul }}</p>
                <p class="text-muted small mb-0">
                    Pengusul: {{ $proposal->user->name ?? '-' }}
                    &middot; Skema: {{ $proposal->skema?->label() ?? '-' }}
                    @if ($proposal->no_pengajuan)
                        &middot; No. Pengajuan: {{ $proposal->no_pengajuan }}
                    @endif
                </p>
            </div>
            <a href="{{ route('monev-penilaian.index') }}" class="btn btn-sm btn-outline-secondary px-3" style="border-radius: 8px;">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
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
        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- PENILAIAN YANG SUDAH ADA --}}
        <h5 class="fw-bold text-dark mb-3">Penilaian yang Sudah Ada</h5>

        @forelse ($penilaians as $penilaian)
            @php
                $kelasBadge = match ($penilaian->kategori) {
                    'Sesuai Rencana' => 'badge-sesuai',
                    'Sesuai Rencana dengan Catatan' => 'badge-catatan',
                    'Perlu Perbaikan' => 'badge-perbaikan',
                    default => 'badge-perhatian',
                };
            @endphp
            <div class="penilaian-card mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">{{ $penilaian->jenis }}</h6>
                    <span>
                        <strong>Total: {{ number_format((float) $penilaian->total, 2, ',', '.') }}</strong>
                        <span class="badge-kategori {{ $kelasBadge }} ms-2">{{ $penilaian->kategori }}</span>
                    </span>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="text-start">Aspek</th>
                                <th width="12%">Bobot</th>
                                <th width="12%">Skor (1–4)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (\App\Models\MonevPenilaian::ASPEK as $field => $meta)
                                <tr>
                                    <td class="text-start">{{ $meta['label'] }}</td>
                                    <td class="text-center">{{ $meta['bobot'] }}%</td>
                                    <td class="text-center"><strong>{{ $penilaian->$field }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="small mb-1"><strong>Rekomendasi:</strong> {{ $penilaian->rekomendasi ?: '—' }}</p>
                <p class="small mb-1"><strong>Batas tindak lanjut:</strong> {{ $penilaian->batas_tindak_lanjut ? $penilaian->batas_tindak_lanjut->format('d M Y') : '—' }} <span class="text-muted">(umumnya 14–30 hari)</span></p>
                <p class="small mb-0 text-muted">
                    Dinilai oleh {{ $penilaian->penilai->name ?? '—' }} pada {{ $penilaian->created_at->format('d M Y H:i') }}
                    @if ($penilaian->jenis === 'Monev II' && $penilaian->seleksi_manual)
                        &middot; Dibuat atas keputusan selektif LPPM.
                    @endif
                </p>
            </div>
        @empty
            <p class="text-muted small mb-4">Belum ada penilaian Monev untuk proposal ini.</p>
        @endforelse

        {{-- FORM BUAT PENILAIAN (LPPM) --}}
        @if ($user->role === 'lppm')
        <div class="form-section">
            <h5 class="fw-bold text-dark mb-4">Buat Penilaian Monev</h5>
            <p class="small text-muted">Monev I: desk evaluation, 9 aspek berbobot, skor 1–4. Monev II bersifat selektif: hanya bisa dibuat setelah ada Monev I, dan bila total Monev I ≥ 65, wajib atas keputusan selektif LPPM (centang di bawah). Total dan kategori dihitung otomatis dari skor.</p>

            <form action="{{ route('monev-penilaian.store', $proposal) }}" method="POST">
                @csrf
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold small text-muted">Jenis Penilaian</label>
                        <select name="jenis" class="form-select @error('jenis') is-invalid @enderror" required style="border-radius: 10px; padding: 10px;">
                            <option value="">-- Pilih Jenis --</option>
                            @foreach (\App\Models\MonevPenilaian::JENIS as $jenis)
                                <option value="{{ $jenis }}" {{ old('jenis') == $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                            @endforeach
                        </select>
                        @error('jenis')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold small text-muted">Batas Tindak Lanjut</label>
                        <input type="date" name="batas_tindak_lanjut" class="form-control @error('batas_tindak_lanjut') is-invalid @enderror" value="{{ old('batas_tindak_lanjut') }}" style="border-radius: 10px; padding: 10px;">
                        @error('batas_tindak_lanjut')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input type="checkbox" name="seleksi_manual" value="1" class="form-check-input" id="seleksiManual" {{ old('seleksi_manual') ? 'checked' : '' }}>
                            <label class="form-check-label small fw-bold text-muted" for="seleksiManual">Keputusan selektif LPPM (untuk Monev II)</label>
                        </div>
                    </div>
                </div>

                <div class="row">
                    @foreach (\App\Models\MonevPenilaian::ASPEK as $field => $meta)
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold small text-muted">{{ $meta['label'] }} (bobot {{ $meta['bobot'] }}%)</label>
                            <select name="{{ $field }}" class="form-select @error($field) is-invalid @enderror" required style="border-radius: 10px; padding: 10px;">
                                <option value="">-- Skor 1–4 --</option>
                                @for ($skor = 1; $skor <= 4; $skor++)
                                    <option value="{{ $skor }}" {{ old($field) == $skor ? 'selected' : '' }}>{{ $skor }}</option>
                                @endfor
                            </select>
                            @error($field)
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold small text-muted">Rekomendasi</label>
                    <textarea name="rekomendasi" class="form-control @error('rekomendasi') is-invalid @enderror" rows="3" style="border-radius: 10px; padding: 10px;" placeholder="Rekomendasi dan tindak lanjut untuk tim pengusul..." required minlength="20" oninvalid="this.setCustomValidity(this.validity.valueMissing ? 'Rekomendasi wajib diisi.' : 'Rekomendasi minimal 20 karakter.')" oninput="this.setCustomValidity('')">{{ old('rekomendasi') }}</textarea>
                    <small class="text-muted">Wajib diisi, minimal 20 karakter.</small>
                    @error('rekomendasi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-success px-5 fw-bold shadow-sm" style="border-radius: 10px; height: 45px;">
                    <i class="bi bi-clipboard-check me-2"></i>Simpan Penilaian
                </button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
