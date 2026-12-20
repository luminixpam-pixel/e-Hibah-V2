
@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')
<style>
    /* =====================================
       KELOLA PENGGUNA - E-HIBAH STYLE
    ===================================== */

    .halaman-pengguna {
        width: 100%;
        min-width: 0;
        color: #374151;
    }

    .halaman-pengguna .main-card {
        background: #ffffff;
        border: 1px solid #e5eee7;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
    }

    .halaman-pengguna .page-title {
        color: #1f2937;
        font-size: 22px;
        font-weight: 750;
        margin-bottom: 6px;
    }

    .halaman-pengguna .page-description {
        color: #6b7280;
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    /* ALERT */
    .halaman-pengguna .alert {
        border: none;
        border-radius: 10px;
        padding: 12px 15px;
        font-size: 13px;
    }

    /* PENCARIAN */
    .halaman-pengguna .search-form {
        display: flex;
        gap: 8px;
        margin-bottom: 18px;
    }

    .halaman-pengguna .search-form .form-control {
        min-width: 0;
        min-height: 40px;
        border: 1px solid #dce5df;
        border-radius: 8px;
        font-size: 13px;
        box-shadow: none;
    }

    .halaman-pengguna .search-form .form-control:focus {
        border-color: #198754;
        box-shadow: 0 0 0 3px rgba(25, 135, 84, .10);
    }

    .halaman-pengguna .btn-search {
        min-height: 40px;
        padding: 8px 17px;
        background: #198754;
        color: #fff;
        border: 1px solid #198754;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
    }

    .halaman-pengguna .btn-search:hover {
        background: #157347;
        color: #fff;
    }

    .halaman-pengguna .btn-reset {
        min-height: 40px;
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 13px;
        white-space: nowrap;
    }

    /* PEMBUNGKUS TABEL */
    .halaman-pengguna .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #e9eee9;
        border-radius: 10px;
    }

    .halaman-pengguna .table {
        width: 100%;
        min-width: 760px;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }

    /* HEADER TABEL */
    .halaman-pengguna .table thead th {
        background: #f8f9fa !important;
        color: #343a40 !important;
        font-size: 12px;
        font-weight: 700;
        text-align: center;
        padding: 13px 10px;
        border: none;
        border-bottom: 1px solid #dee2e6;
        white-space: nowrap;
        vertical-align: middle;
    }

    /* ISI TABEL */
    .halaman-pengguna .table tbody td {
        background: #fff;
        color: #495057;
        font-size: 13px;
        padding: 12px 10px;
        border: none;
        border-bottom: 1px solid #edf0f2;
        vertical-align: middle;
    }

    .halaman-pengguna .table tbody tr:hover td {
        background: #f0fdf4;
    }

    .halaman-pengguna .table tbody tr:last-child td {
        border-bottom: none;
    }

    .halaman-pengguna .email-wrap {
        overflow-wrap: break-word;
        word-break: normal;
    }

    /* BADGE ROLE */
    .halaman-pengguna .role-badge {
        display: inline-block;
        max-width: 150px;
        padding: 6px 10px;
        background: #e8f5ec;
        color: #198754;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.4;
        white-space: normal;
        overflow-wrap: break-word;
    }

    /* AKSI IKON */
    .halaman-pengguna .btn-icon {
        width: 34px;
        height: 34px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        border-radius: 8px;
        font-size: 15px;
        transition: all .2s ease;
    }

    .halaman-pengguna .btn-edit {
        background: #eff6ff;
        color: #2563eb;
    }

    .halaman-pengguna .btn-icon:hover {
        transform: translateY(-2px);
        filter: brightness(.95);
    }

    /* PAGINATION */
    .halaman-pengguna .pagination {
        margin-bottom: 0;
        flex-wrap: wrap;
        gap: 3px;
    }

    .halaman-pengguna .pagination .page-link {
        border-radius: 6px;
        color: #198754;
        font-size: 12px;
    }

    .halaman-pengguna .pagination .active .page-link {
        background: #198754;
        border-color: #198754;
        color: #fff;
    }

    /* MODAL */
    .halaman-pengguna .modal-content {
        border: 1px solid #e5eee7;
        border-radius: 14px;
        overflow: hidden;
    }

    .halaman-pengguna .modal-header {
        background: #f0fdf4;
        border-bottom: 1px solid #e5eee7;
        padding: 16px 20px;
    }

    .halaman-pengguna .modal-title {
        color: #1f2937;
        font-size: 16px;
    }

    .halaman-pengguna .modal-body {
        padding: 20px;
    }

    .halaman-pengguna .modal-footer {
        border-top: 1px solid #edf0f2;
        padding: 14px 20px;
    }

    .halaman-pengguna .form-label {
        color: #495057;
        font-size: 12px;
        font-weight: 600;
    }

    .halaman-pengguna .modal .form-control,
    .halaman-pengguna .modal .form-select {
        min-height: 40px;
        border: 1px solid #dce5df;
        border-radius: 8px;
        font-size: 13px;
        box-shadow: none;
    }

    .halaman-pengguna .modal .form-control:focus,
    .halaman-pengguna .modal .form-select:focus {
        border-color: #198754;
        box-shadow: 0 0 0 3px rgba(25, 135, 84, .10);
    }

    .halaman-pengguna .btn-save {
        background: #198754;
        color: #fff;
        border: 1px solid #198754;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
    }

    .halaman-pengguna .btn-save:hover {
        background: #157347;
        color: #fff;
    }

    /* TABLET */
    @media (max-width: 991.98px) {
        .halaman-pengguna .main-card {
            padding: 18px;
        }

        .halaman-pengguna .page-title {
            font-size: 20px;
        }
    }

    /* HP */
    @media (max-width: 767.98px) {
        .halaman-pengguna .main-card {
            padding: 14px;
            border-radius: 12px;
        }

        .halaman-pengguna .page-title {
            font-size: 18px;
        }

        .halaman-pengguna .page-description {
            font-size: 12px;
        }

        .halaman-pengguna .search-form {
            flex-wrap: wrap;
        }

        .halaman-pengguna .search-form .form-control {
            flex: 1 1 100%;
            width: 100%;
        }

        .halaman-pengguna .btn-search,
        .halaman-pengguna .btn-reset {
            flex: 1;
        }

        .halaman-pengguna .table thead th {
            font-size: 11px;
            padding: 10px 8px;
        }

        .halaman-pengguna .table tbody td {
            font-size: 11px;
            padding: 9px 8px;
        }

        .halaman-pengguna .btn-icon {
            width: 31px;
            height: 31px;
            font-size: 14px;
        }

        .halaman-pengguna .role-badge {
            font-size: 10px;
        }

        .halaman-pengguna .modal-body {
            padding: 15px;
        }

        .halaman-pengguna .modal-header,
        .halaman-pengguna .modal-footer {
            padding: 13px 15px;
        }
    }

    /* HP KECIL */
    @media (max-width: 400px) {
        .halaman-pengguna .main-card {
            padding: 11px;
        }

        .halaman-pengguna .page-title {
            font-size: 17px;
        }
    }
</style>

<div class="container-fluid px-0 py-3 halaman-pengguna">
    <div class="main-card">

        {{-- HEADER --}}
        <div class="mb-4">
            <h4 class="page-title">
                <i class="bi bi-people-fill text-success me-2"></i>
                Kelola Pengguna
            </h4>
            <p class="page-description">
                Ubah nama, username, role, dan password pengguna.
                Role yang tersedia: Admin, Pengaju, Reviewer, LPPM,
                Dekan, Kepala LPPM. (Batch 3: peran Verifikator dihapus.)
            </p>
        </div>

        {{-- ALERT SUKSES --}}
        @if (session('success'))
            <div class="alert alert-success mb-4">
                <i class="bi bi-check-circle-fill me-2"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- ALERT VALIDASI --}}
        @if ($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="mb-0">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-3">
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#tambahUserModal">
                <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
            </button>
        </div>

        {{-- PENCARIAN --}}
        <form action="{{ route('admin.users.index') }}"
              method="GET"
              class="search-form">

            <input type="search"
                name="search"
                class="form-control"
                placeholder="Cari nama / username / email..."
                value="{{ $search ?? '' }}">

            <button type="submit" class="btn btn-search">
                <i class="bi bi-search me-1"></i>
                Cari
            </button>

            @if (! empty($search))
                <a href="{{ route('admin.users.index') }}"
                   class="btn btn-outline-secondary btn-reset">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    Reset
                </a>
            @endif
        </form>

        {{-- TABEL PENGGUNA --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 55px;">#</th>
                        <th style="min-width: 140px;">Nama</th>
                        <th style="min-width: 110px;">Username</th>
                        <th style="min-width: 170px;">Email</th>
                        <th style="min-width: 150px;">Role</th>
                        <th style="min-width: 80px;">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($users as $index => $u)
                        <tr>
                            <td class="text-center fw-bold text-muted">
                                {{ ($users->firstItem() ?? 0) + $index }}
                            </td>

                            <td>
                                <strong>{{ $u->name }}</strong>
                            </td>

                            <td>{{ $u->username }}</td>

                            <td class="email-wrap">
                                {{ $u->email }}
                            </td>

                            <td class="text-center">
                                <span class="role-badge">
                                    {{ $u->role_label ?? ucfirst($u->role) }}
                                </span>
                            </td>

                            {{-- AKSI EDIT IKON --}}
                            <td class="text-center">
                                <button type="button"
                                    class="btn btn-icon btn-edit"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editUserModal-{{ $u->id }}"
                                    title="Edit Pengguna"
                                    aria-label="Edit Pengguna">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6"
                                class="text-center text-muted py-4">
                                <i class="bi bi-people fs-2 d-block mb-2"></i>
                                Tidak ada pengguna.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION BOOTSTRAP 5 --}}
        <div class="d-flex justify-content-center mt-3">
            {{ $users->links('pagination.e-hibah') }}
        </div>

    </div>
</div>

{{-- MODAL TAMBAH PENGGUNA --}}
<div class="modal fade" id="tambahUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-person-plus-fill text-success me-2"></i>
                    Tambah Pengguna
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.users.store') }}" method="POST" class="d-flex flex-column overflow-hidden" style="min-height: 0;" data-cek-kata-sandi>
                @csrf
                <div class="modal-body overflow-auto">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama *</label>
                        <input type="text" name="name" class="form-control" required value="{{ old('name') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Username *</label>
                        <input type="text" name="username" class="form-control" required value="{{ old('username') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Role *</label>
                        <select name="role" class="form-select" required>
                            @foreach ([
                                'admin' => 'Administrator TI',
                                'pengaju' => 'Pengaju Penelitian',
                                'reviewer' => 'Reviewer Proposal',
                                'lppm' => 'Pengelola LPPM',
                                'dekan' => 'Pimpinan Fakultas',
                                'kepala_lppm' => 'Kepala LPPM'
                            ] as $val => $label)
                                <option value="{{ $val }}" {{ old('role') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Fakultas (wajib untuk Pimpinan Fakultas/Dekan)</label>
                        <select name="fakultas_id" class="form-select">
                            <option value="">— Pilih Fakultas —</option>
                            @foreach (($daftarFakultas ?? []) as $fak)
                                <option value="{{ $fak->id }}" {{ (int) old('fakultas_id') === (int) $fak->id ? 'selected' : '' }}>{{ $fak->nama_fakultas }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Kata Sandi Awal *</label>
                        <div class="input-group">
                            <input type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary" data-lihat-kata-sandi aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Konfirmasi Kata Sandi *</label>
                        <div class="input-group">
                            <input type="password" name="password_confirmation" class="form-control" minlength="8" required autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary" data-lihat-kata-sandi aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text" data-pesan-kata-sandi hidden></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-save">
                        <i class="bi bi-check-circle me-1"></i> Tambah Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL EDIT PER PENGGUNA --}}
@foreach ($users as $u)
    <div class="modal fade"
         id="editUserModal-{{ $u->id }}"
         tabindex="-1"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-pencil-square text-success me-2"></i>
                        Edit Pengguna — {{ $u->name }}
                    </h5>

                    <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                    </button>
                </div>

                <form action="{{ route('admin.users.update', $u->id) }}"
                      method="POST" class="d-flex flex-column overflow-hidden" style="min-height: 0;" data-cek-kata-sandi>

                    @csrf
                    @method('PUT')

                    <div class="modal-body overflow-auto">

                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama *</label>
                            <input type="text"
                                name="name"
                                class="form-control"
                                required
                                value="{{ $u->name }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Username *</label>
                            <input type="text"
                                name="username"
                                class="form-control"
                                required
                                value="{{ $u->username }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Role *</label>
                            <select name="role" class="form-select" required>
                                @foreach ([
                                    'admin' => 'Administrator TI',
                                    'pengaju' => 'Pengaju Penelitian',
                                    'reviewer' => 'Reviewer Proposal',
                                    'lppm' => 'Pengelola LPPM',
                                    'dekan' => 'Pimpinan Fakultas',
                                    'kepala_lppm' => 'Kepala LPPM'
                                ] as $val => $label)
                                    <option value="{{ $val }}"
                                        {{ $u->role === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Fakultas (wajib untuk Pimpinan Fakultas/Dekan)</label>
                            <select name="fakultas_id" class="form-select">
                                <option value="">— Pilih Fakultas —</option>
                                @foreach (($daftarFakultas ?? []) as $fak)
                                    <option value="{{ $fak->id }}"
                                        {{ (int) ($u->fakultas_id ?? 0) === (int) $fak->id ? 'selected' : '' }}>
                                        {{ $fak->nama_fakultas }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">Dekan hanya melihat dan memverifikasi proposal fakultas ini.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Password Baru (kosongkan bila tidak diubah)
                            </label>
                            <div class="input-group">
                                <input type="password"
                                    name="password"
                                    class="form-control"
                                    minlength="8"
                                    autocomplete="new-password">
                                <button type="button" class="btn btn-outline-secondary" data-lihat-kata-sandi aria-label="Tampilkan kata sandi" aria-pressed="false">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Konfirmasi Password Baru
                            </label>
                            <div class="input-group">
                                <input type="password"
                                    name="password_confirmation"
                                    class="form-control"
                                    minlength="8"
                                    autocomplete="new-password">
                                <button type="button" class="btn btn-outline-secondary" data-lihat-kata-sandi aria-label="Tampilkan kata sandi" aria-pressed="false">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text" data-pesan-kata-sandi hidden></div>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">
                            Batal
                        </button>

                        <button type="submit" class="btn btn-save">
                            <i class="bi bi-check-circle me-1"></i>
                            Simpan Perubahan
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
@endforeach

@push('scripts')
    @include('partials.skrip-kata-sandi')
@endpush

@endsection
