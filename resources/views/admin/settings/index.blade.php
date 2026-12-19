{{-- resources/views/admin/settings/index.blade.php --}}
{{-- Setelan Admin (SettingController) — hanya admin.
     Dirapikan 15 Des 2026: semua setelan yang dipakai sistem
     diedit lewat form berlabel (batas RAB dalam persen, komponen
     kustom satu nama per baris). Key-value mentah disembunyikan
     di bagian "Setelan Teknis" paling bawah; format penyimpanan
     di database tidak berubah. --}}
@extends('layouts.app')

@section('title', 'Setelan Admin')

@section('content')
<div class="container mt-4 mb-5">
    <h4 class="fw-bold mb-1">Setelan Admin</h4>
    <p class="text-muted">Pengaturan yang memengaruhi form pengajuan proposal. Perubahan berlaku untuk pengajuan berikutnya.</p>

    {{-- Alur / tutorial singkat --}}
    <div class="alert alert-info border-0 shadow-sm">
        <div class="fw-bold mb-2"><i class="bi bi-info-circle me-1"></i> Cara mengubah setelan</div>
        <ol class="mb-2 ps-3">
            <li>Semua kotak isian <strong>terkunci</strong> secara bawaan supaya tidak terklik tanpa sengaja.</li>
            <li>Klik tombol <strong>Edit</strong> pada bagian yang mau diubah — kotak isiannya terbuka.</li>
            <li>Ubah nilainya, lalu klik <strong>Simpan</strong>. Klik <strong>Batal</strong> untuk membatalkan dan mengunci lagi tanpa menyimpan.</li>
        </ol>
        <div class="small">
            <strong>Batas Persentase RAB</strong> diperiksa otomatis saat pengusul mengirim proposal.
            <strong>Daftar Komponen RAB</strong> menjadi pilihan nama komponen pada form RAB pengajuan —
            semua namanya bisa diubah, dihapus, atau ditambah per baris pada daftarnya.
            Hati-hati mengganti nama komponen yang sudah dipakai proposal lama: proposal lama tetap
            menyimpan nama lamanya, dan batas persentase mengenali komponen dari namanya persis
            (mis. "Honorarium", "Perjalanan Dinas"), jadi nama yang diganti dihitung ke kelompok umum.
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Batas persentase RAB --}}
    <div class="card mb-4">
        <div class="card-body">
            <h6 class="fw-bold mb-2">Batas Persentase RAB</h6>
            <p class="text-muted small">
                Persentase dihitung dari total RAB proposal itu sendiri dan diperiksa saat proposal dikirim.
                Nilai panduan: Penelitian — Honorarium maks 20%, Penelitian maks 55%, Perjalanan Dinas maks 15%, Luaran maks 10%.
                PkM — Honorarium dan Upah/Jasa maks 25% (Honorarium saja maks 20%), Teknologi dan Intervensi minimal 35%,
                Pelatihan dan Pemberdayaan maks 20%, Perjalanan Dinas maks 15%, Biaya Lainnya maks 5%.
            </p>
            <form action="{{ route('admin.settings.batas-rab') }}" method="POST" data-kunci-edit>
                @csrf
                <div class="row g-4">
                    <div class="col-md-6">
                        <h6 class="fw-bold">Penelitian <span class="text-muted fw-normal small">(Pembinaan / Kompetisi / Khusus)</span></h6>
                        <div class="mb-3">
                            <label class="form-label">Honorarium — maksimal</label>
                            <div class="input-group">
                                <input type="number" name="penelitian[honor]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('penelitian.honor', $batasPenelitian['honor']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Penelitian — maksimal</label>
                            <div class="input-group">
                                <input type="number" name="penelitian[penelitian]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('penelitian.penelitian', $batasPenelitian['penelitian']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Perjalanan Dinas — maksimal</label>
                            <div class="input-group">
                                <input type="number" name="penelitian[perjalanan]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('penelitian.perjalanan', $batasPenelitian['perjalanan']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Luaran — maksimal</label>
                            <div class="input-group">
                                <input type="number" name="penelitian[luaran]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('penelitian.luaran', $batasPenelitian['luaran']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold">PkM</h6>
                        <div class="mb-3">
                            <label class="form-label">Honorarium dan Upah/Jasa — maksimal</label>
                            <div class="input-group">
                                <input type="number" name="pkm[honor]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('pkm.honor', $batasPkm['honor']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Honorarium saja — maksimal</label>
                            <div class="input-group">
                                <input type="number" name="pkm[honor_sub]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('pkm.honor_sub', $batasPkm['honor_sub']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Teknologi dan Intervensi — minimal</label>
                            <div class="input-group">
                                <input type="number" name="pkm[teknologi]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('pkm.teknologi', $batasPkm['teknologi']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pelatihan dan Pemberdayaan — maksimal</label>
                            <div class="input-group">
                                <input type="number" name="pkm[pelatihan]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('pkm.pelatihan', $batasPkm['pelatihan']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Perjalanan Dinas — maksimal</label>
                            <div class="input-group">
                                <input type="number" name="pkm[perjalanan]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('pkm.perjalanan', $batasPkm['perjalanan']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Biaya Lainnya — maksimal</label>
                            <div class="input-group">
                                <input type="number" name="pkm[lainnya]" class="form-control" disabled required min="0" max="100" step="1" value="{{ old('pkm.lainnya', $batasPkm['lainnya']) }}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <button type="button" class="btn btn-outline-primary" data-tombol-edit>
                        <i class="bi bi-pencil-square me-1"></i> Edit
                    </button>
                    <button type="submit" class="btn btn-primary d-none" data-tombol-simpan>Simpan Batas RAB</button>
                    <button type="button" class="btn btn-outline-secondary d-none" data-tombol-batal>Batal</button>
                </div>
            </form>
            <form action="{{ route('admin.settings.batas-rab.reset') }}" method="POST" class="mt-2"
                  data-ehibah-confirm="Kembalikan semua batas RAB ke nilai panduan?" data-ehibah-confirm-title="Reset Batas RAB" data-ehibah-confirm-label="Kembalikan" data-ehibah-confirm-btn="btn-warning">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Kembalikan ke Nilai Panduan
                </button>
            </form>
        </div>
    </div>

    {{-- Pengelompokan komponen RAB: admin bebas memindah komponen --}}
    <div class="card mb-4">
        <div class="card-body">
            <h6 class="fw-bold mb-2">Pengelompokan Komponen RAB</h6>
            <p class="text-muted small">
                Tentukan tiap komponen masuk kelompok biaya mana. Pengelompokan ini yang dipakai form RAB
                pengaju, keterangan batas berjalan, contoh isian, dan pemeriksaan saat proposal dikirim —
                untuk track Penelitian dan PkM masing-masing.
            </p>
            <form action="{{ route('admin.settings.kelompok-rab') }}" method="POST" data-kunci-edit>
                @csrf
                <div class="row g-4">
                    @foreach ([['penelitian', 'Penelitian', $kelompokPenelitian, $labelKelompokPenelitian], ['pkm', 'PkM', $kelompokPkm, $labelKelompokPkm]] as [$track, $judulTrack, $kelompok, $labelKelompok])
                        <div class="col-md-6">
                            <h6 class="fw-bold">{{ $judulTrack }}</h6>
                            @foreach ($kelompok as $namaKomponen => $bucket)
                                <div class="input-group mb-2">
                                    <span class="input-group-text" style="min-width: 45%;">{{ $namaKomponen }}</span>
                                    <input type="hidden" name="{{ $track }}_nama[]" value="{{ $namaKomponen }}">
                                    <select name="{{ $track }}_kelompok[]" class="form-select" disabled>
                                        @foreach ($labelKelompok as $bucketOpsi => $labelOpsi)
                                            <option value="{{ $bucketOpsi }}" @selected($bucket === $bucketOpsi)>{{ $labelOpsi }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <button type="button" class="btn btn-outline-primary" data-tombol-edit>
                        <i class="bi bi-pencil-square me-1"></i> Edit
                    </button>
                    <button type="submit" class="btn btn-primary d-none" data-tombol-simpan>Simpan Pengelompokan</button>
                    <button type="button" class="btn btn-outline-secondary d-none" data-tombol-batal>Batal</button>
                </div>
            </form>
            <form action="{{ route('admin.settings.kelompok-rab.reset') }}" method="POST" class="mt-2"
                  data-ehibah-confirm="Kembalikan pengelompokan komponen RAB ke bawaan?" data-ehibah-confirm-title="Reset Pengelompokan Komponen" data-ehibah-confirm-label="Kembalikan" data-ehibah-confirm-btn="btn-warning">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Kembalikan ke Bawaan
                </button>
            </form>
        </div>
    </div>

    {{-- Daftar komponen RAB: semua nama bisa diubah (LPPM) --}}
    <div class="card mb-4">
        <div class="card-body">
            <h6 class="fw-bold mb-2">Daftar Komponen RAB</h6>
            <p class="text-muted small">
                Nama-nama di bawah ini adalah pilihan komponen pada form RAB pengajuan proposal.
                <strong>Semua nama bisa diubah, dihapus, atau ditambah.</strong>
                Klik <strong>Edit</strong> dulu, lalu ubah nama pada barisnya, hapus baris dengan tombol
                tempat sampah, atau tambah baris baru dengan tombol <strong>Tambah Komponen</strong>.
                Urutan baris menjadi urutan pilihan di form.
            </p>
            <form action="{{ route('admin.settings.komponen-daftar') }}" method="POST" data-kunci-edit id="form-daftar-komponen">
                @csrf
                <div id="list-komponen" class="mb-3">
                    @foreach (old('komponen', $daftarKomponen) as $namaKomponen)
                        <div class="input-group mb-2 baris-komponen">
                            <span class="input-group-text nomor-komponen">{{ $loop->iteration }}</span>
                            <input type="text" name="komponen[]" class="form-control" maxlength="100" disabled
                                   value="{{ $namaKomponen }}" placeholder="Nama komponen">
                            <button type="button" class="btn btn-outline-secondary" data-geser="naik" disabled title="Naikkan urutan" aria-label="Naikkan urutan">
                                <i class="bi bi-arrow-up"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-geser="turun" disabled title="Turunkan urutan" aria-label="Turunkan urutan">
                                <i class="bi bi-arrow-down"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger" data-hapus-baris disabled title="Hapus komponen ini" aria-label="Hapus komponen ini">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-outline-success btn-sm mb-3 d-none" id="tambah-komponen">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Komponen
                </button>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-primary" data-tombol-edit>
                        <i class="bi bi-pencil-square me-1"></i> Edit
                    </button>
                    <button type="submit" class="btn btn-primary d-none" data-tombol-simpan>Simpan Daftar Komponen</button>
                    <button type="button" class="btn btn-outline-secondary d-none" data-tombol-batal>Batal</button>
                </div>
            </form>
            <form action="{{ route('admin.settings.komponen-daftar.reset') }}" method="POST" class="mt-2"
                  data-ehibah-confirm="Kembalikan daftar komponen RAB ke daftar awal?" data-ehibah-confirm-title="Reset Daftar Komponen" data-ehibah-confirm-label="Kembalikan" data-ehibah-confirm-btn="btn-warning">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Kembalikan ke Daftar Awal
                </button>
            </form>
        </div>
    </div>

    {{-- Setelan teknis mentah: hanya untuk keperluan pengembangan --}}
    <details class="card">
        <summary class="card-body py-3 fw-bold" style="cursor: pointer;">
            Setelan Teknis <span class="text-muted fw-normal small">(lanjutan — biasanya tidak perlu dibuka)</span>
        </summary>
        <div class="card-body pt-0">
            <p class="text-muted small">
                Daftar key–value mentah untuk keperluan pengembangan. Batas RAB dan komponen tambahan
                diatur lewat form di atas dan sengaja tidak ditampilkan di sini agar tidak teredit dua kali.
                Key wajib snake_case (huruf kecil, angka, garis bawah) dan unik.
            </p>

            <h6 class="fw-bold mb-3">Tambah Setelan Teknis</h6>
            <form action="{{ route('admin.settings.store') }}" method="POST" class="row g-3 mb-4">
                @csrf
                <div class="col-md-4">
                    <label class="form-label fw-bold">Key *</label>
                    <input type="text" name="key" class="form-control" required value="{{ old('key') }}" placeholder="mis. nama_setelan_baru">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Value</label>
                    <input type="text" name="value" class="form-control" value="{{ old('value') }}" placeholder="Nilai setelan (boleh kosong)">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Tambah</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="min-width: 640px;">
                    <thead>
                        <tr>
                            <th>Key</th>
                            <th>Value</th>
                            <th>Diperbarui</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($settings as $setting)
                            <tr>
                                <td>
                                    <input type="text" name="key" form="update-setting-{{ $setting->id }}" class="form-control form-control-sm" required value="{{ $setting->key }}">
                                </td>
                                <td>
                                    <input type="text" name="value" form="update-setting-{{ $setting->id }}" class="form-control form-control-sm" value="{{ $setting->value }}">
                                </td>
                                <td class="text-nowrap small text-muted">{{ $setting->updated_at?->translatedFormat('d M Y H:i') }}</td>
                                <td class="text-nowrap">
                                    <form id="update-setting-{{ $setting->id }}" action="{{ route('admin.settings.update', $setting->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Simpan</button>
                                    </form>
                                    <form action="{{ route('admin.settings.destroy', $setting->id) }}" method="POST" class="d-inline" data-ehibah-confirm="Hapus setelan {{ $setting->key }}?" data-ehibah-confirm-title="Hapus Setelan" data-ehibah-confirm-label="Hapus" data-ehibah-confirm-btn="btn-danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">Tidak ada setelan teknis lain.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </details>
</div>

<script>
// Kunci edit setelan (15 Des 2026): isian terkunci secara bawaan
// agar tidak terklik tanpa sengaja. Tombol Edit membuka kunci dan
// menampilkan Simpan/Batal; Batal mengembalikan nilai awal lalu
// mengunci lagi. Untuk daftar komponen, Batal juga memulihkan
// baris-baris awal (tambah/hapus/geser ikut dibatalkan).
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-kunci-edit]').forEach(function (form) {
        const tombolEdit = form.querySelector('[data-tombol-edit]');
        const tombolSimpan = form.querySelector('[data-tombol-simpan]');
        const tombolBatal = form.querySelector('[data-tombol-batal]');
        const listKomponen = form.querySelector('#list-komponen');
        const tombolTambah = form.querySelector('#tambah-komponen');
        const htmlAwal = listKomponen ? listKomponen.innerHTML : null;
        const nilaiAwal = new Map();

        function isian() {
            return form.querySelectorAll('input, textarea, select');
        }

        function catatNilaiAwal() {
            nilaiAwal.clear();
            isian().forEach(function (el) { nilaiAwal.set(el, el.value); });
        }

        function nomorUlang() {
            if (!listKomponen) return;
            listKomponen.querySelectorAll('.baris-komponen').forEach(function (baris, i) {
                const nomor = baris.querySelector('.nomor-komponen');
                if (nomor) nomor.textContent = i + 1;
            });
        }

        function kunci(terkunci) {
            isian().forEach(function (el) { el.disabled = terkunci; });
            form.querySelectorAll('[data-hapus-baris], [data-geser]').forEach(function (btn) {
                btn.disabled = terkunci;
            });
            if (tombolTambah) tombolTambah.classList.toggle('d-none', terkunci);
            tombolEdit.classList.toggle('d-none', !terkunci);
            tombolSimpan.classList.toggle('d-none', terkunci);
            tombolBatal.classList.toggle('d-none', terkunci);
        }

        catatNilaiAwal();
        kunci(true);

        tombolEdit.addEventListener('click', function () {
            kunci(false);
            const pertama = form.querySelector('input:not([type="hidden"]), textarea');
            if (pertama) pertama.focus();
        });

        tombolBatal.addEventListener('click', function () {
            if (listKomponen && htmlAwal !== null) {
                listKomponen.innerHTML = htmlAwal;
                nomorUlang();
            } else {
                isian().forEach(function (el) {
                    if (nilaiAwal.has(el)) el.value = nilaiAwal.get(el);
                });
            }
            kunci(true);
        });

        if (listKomponen) {
            listKomponen.addEventListener('click', function (event) {
                const hapus = event.target.closest('[data-hapus-baris]');
                const geser = event.target.closest('[data-geser]');
                if (hapus) {
                    hapus.closest('.baris-komponen').remove();
                    nomorUlang();
                } else if (geser) {
                    const baris = geser.closest('.baris-komponen');
                    if (geser.dataset.geser === 'naik' && baris.previousElementSibling) {
                        listKomponen.insertBefore(baris, baris.previousElementSibling);
                    } else if (geser.dataset.geser === 'turun' && baris.nextElementSibling) {
                        listKomponen.insertBefore(baris.nextElementSibling, baris);
                    }
                    nomorUlang();
                }
            });
        }

        if (tombolTambah && listKomponen) {
            tombolTambah.addEventListener('click', function () {
                const baris = document.createElement('div');
                baris.className = 'input-group mb-2 baris-komponen';
                baris.innerHTML =
                    '<span class="input-group-text nomor-komponen"></span>' +
                    '<input type="text" name="komponen[]" class="form-control" maxlength="100" placeholder="Nama komponen baru">' +
                    '<button type="button" class="btn btn-outline-secondary" data-geser="naik" title="Naikkan urutan" aria-label="Naikkan urutan"><i class="bi bi-arrow-up"></i></button>' +
                    '<button type="button" class="btn btn-outline-secondary" data-geser="turun" title="Turunkan urutan" aria-label="Turunkan urutan"><i class="bi bi-arrow-down"></i></button>' +
                    '<button type="button" class="btn btn-outline-danger" data-hapus-baris title="Hapus komponen ini" aria-label="Hapus komponen ini"><i class="bi bi-trash"></i></button>';
                listKomponen.appendChild(baris);
                nomorUlang();
                baris.querySelector('input').focus();
            });
        }
    });
});
</script>
@endsection
