
{{-- resources/views/proposal/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Ajukan Proposal')

@section('content')
<div class="proposal-create-page">

    {{-- Header --}}
    <div class="proposal-create-header">
        <div class="proposal-create-header-content">
            <div class="proposal-create-label">
                <i class="bi bi-file-earmark-plus"></i>
                PENGAJUAN PENELITIAN & PENGABDIAN
            </div>

            <h2>Ajukan Proposal Baru</h2>

            <p>
                Lengkapi informasi proposal, tim pengusul, dan dokumen
                untuk memulai proses pengajuan hibah.
            </p>
        </div>

        <div class="proposal-create-header-icon">
            <i class="bi bi-journal-richtext"></i>
        </div>
    </div>

    {{-- Informasi Batas --}}
    <div class="proposal-limit-info">
        <div class="proposal-limit-icon">
            <i class="bi bi-info-circle"></i>
        </div>

        <div>
            <h6>Ketentuan Pengajuan Proposal</h6>
            <p>
                Setiap dosen maksimal terlibat sesuai <strong>kuota skema</strong>
                yang dipilih (sebagai ketua maupun anggota). Total RAB tidak
                boleh melebihi <strong>plafon skema</strong>. Skema Kompetisi
                maksimal 3 orang per tim (ketua + anggota); skema Khusus hanya
                ketua saja (1 orang). Cek sisa kuota Anda
                di <a href="{{ route('dosen.cek-kuota') }}">halaman Keikutsertaan Pengajuan</a>.
                Pastikan data dan dokumen yang diunggah telah sesuai.
            </p>
        </div>
    </div>

    {{-- Peringatan dinamis bila pengaju diblokir tanggungan/blacklist
         (bug #6): tampil sebelum mengisi form, bukan hanya spanduk
         statis di atas. --}}
    @if (! empty($peringatanTanggungan ?? null))
        <div class="proposal-alert-error">
            <i class="bi bi-exclamation-triangle"></i>
            <div><strong>Pengajuan diblokir:</strong> {{ $peringatanTanggungan }}</div>
        </div>
    @endif

    {{-- Error --}}
    @if (session('error'))
        <div class="proposal-alert-error">
            <i class="bi bi-exclamation-circle"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="proposal-alert-error">
            <i class="bi bi-exclamation-circle"></i>

            <div>
                <strong>Periksa kembali formulir Anda.</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- novalidate (bug #4): validasi native browser (atribut required)
         memblokir submit sebelum request sampai ke server, sehingga
         pesan validasi Indonesia dari server tidak pernah tampil.
         Validasi tetap berjalan di server. --}}
        {{-- Pop-up wajib nama lengkap (16 Des 2026): selama profil
         belum punya nama lengkap, pop-up ini selalu muncul dan
         form tidak bisa diisi. Setelah disimpan, nama ketua
         pengusul terisi dari nama lengkap itu. --}}
    @if (empty(auth()->user()->nama_lengkap))
        <div class="modal fade" id="modalNamaLengkap" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="modalNamaLengkapLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 16px;">
                    <form method="POST" action="{{ route('profile.nama-lengkap') }}">
                        @csrf
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold" id="modalNamaLengkapLabel" style="color: #216b45;">
                                <i class="bi bi-person-badge me-2"></i>Lengkapi Nama Lengkap
                            </h5>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted small mb-3">
                                Sebelum mengajukan proposal, isi dulu nama lengkap Anda sesuai dokumen resmi.
                                Nama ini dipakai sebagai nama ketua pengusul.
                            </p>
                            <label class="form-label fw-semibold" for="nama_lengkap_popup">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" id="nama_lengkap_popup" class="form-control"
                                   placeholder="Contoh: Dr. Ahmad Rusdan, M.Si." required autofocus>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <a href="{{ route('profile.edit') }}" class="btn btn-outline-success rounded-pill px-4">Edit Profil</a>
                            <button type="submit" class="btn btn-success rounded-pill px-4">Simpan &amp; Lanjutkan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('modalNamaLengkap')).show();
        });
        </script>
    @endif

<form action="{{ route('proposal.store') }}"
          method="POST"
          enctype="multipart/form-data"
          novalidate
          id="proposalForm">

        @csrf

        {{-- INFORMASI PROPOSAL --}}
        <div class="proposal-form-card">

            <div class="proposal-form-card-header">
                <div class="proposal-form-number">01</div>

                <div>
                    <h4>Informasi Proposal</h4>
                    <p>Masukkan informasi utama proposal yang diajukan.</p>
                </div>
            </div>

            <div class="proposal-form-card-body">

                {{-- Judul --}}
                <div class="proposal-field">
                    <label for="judul">
                        Judul Proposal
                        <span class="required-mark">*</span>
                    </label>

                    <textarea
                        name="judul"
                        id="judul"
                        class="proposal-input"
                        rows="3"
                        placeholder="Tuliskan judul lengkap proposal Anda..."
                    >{{ old('judul') }}</textarea>

                    <small>
                        Gunakan judul yang jelas, spesifik, dan sesuai dengan isi proposal.
                    </small>
                </div>

                {{-- Ketua --}}
                <div class="proposal-field">
                    <label for="nama_ketua">
                        Nama Ketua Pengusul
                        <span class="required-mark">*</span>
                    </label>

                    <div class="proposal-input-icon">
                        <i class="bi bi-person"></i>

                        <input
                            type="text"
                            name="nama_ketua"
                            id="nama_ketua"
                            class="proposal-input"
                            value="{{ auth()->user()->nama_lengkap ?? '' }}"
                            placeholder="Nama lengkap dari profil Anda"
                            readonly title="Diambil dari nama lengkap di profil Anda, tidak bisa diubah di sini"
                        >
                    </div>

                    <small>
                        Diambil dari nama lengkap di profil Anda. Ubah lewat menu Profil bila perlu.
                    </small>
                </div>

                {{-- Fakultas --}}
                <div class="proposal-field">
                    <label for="fakultas_prodi">
                        Fakultas / Program Studi
                        <span class="required-mark">*</span>
                    </label>

                    <div class="proposal-input-icon">
                        <i class="bi bi-building"></i>

                        <select
                            name="fakultas_prodi"
                            id="fakultas_prodi"
                            class="proposal-input"
                        >
                            <option value="" disabled
                                {{ old('fakultas_prodi') ? '' : 'selected' }}>
                                Pilih Fakultas...
                            </option>

                            @foreach ($list_fakultas as $f)
                                <option value="{{ $f->id }}"
                                    {{ old('fakultas_prodi') == $f->id ? 'selected' : '' }}>
                                    {{ $f->nama_fakultas }}
                                </option>
                            @endforeach

                            {{-- S2 - Administrasi Rumah Sakit (MARS, uji manual
                                 #22 Fase B): prodi di bawah Sekolah
                                 Pascasarjana (terkonfirmasi LPPM 29 Nov 2026).
                                 Nilainya nama prodi, bukan id — controller
                                 memetakannya ke id SPS lewat
                                 Fakultas::idForPenempatan() sebelum validasi. --}}
                            @if($list_fakultas->firstWhere('nama_fakultas', 'Sekolah Pascasarjana'))
                                <optgroup label="Sekolah Pascasarjana — Program Studi">
                                    <option value="S2 - Administrasi Rumah Sakit"
                                        {{ old('fakultas_prodi') === 'S2 - Administrasi Rumah Sakit' ? 'selected' : '' }}>
                                        S2 - Administrasi Rumah Sakit
                                    </option>
                                </optgroup>
                            @endif
                        </select>
                    </div>
                </div>

                {{-- Target Luaran (F1, Batch 1, revisi pasca-demo LPPM
                     7 Des 2026): wajib dipilih sebelum pengajuan
                     dikirim, boleh dikosongkan bila masih draft. --}}
                <div class="proposal-field">
                    <label for="target_luaran">
                        Target Luaran
                        <span class="required-mark">*</span>
                    </label>

                    <div class="proposal-input-icon">
                        <i class="bi bi-flag"></i>

                        <select
                            name="target_luaran"
                            id="target_luaran"
                            class="proposal-input"
                        >
                            <option value="" disabled
                                {{ old('target_luaran') ? '' : 'selected' }}>
                                Pilih target luaran...
                            </option>

                            @foreach (\App\Models\Proposal::TARGET_LUARAN as $kelompok => $pilihan)
                                <optgroup label="{{ $kelompok }}">
                                    @foreach ($pilihan as $nilai)
                                        <option value="{{ $nilai }}"
                                            {{ old('target_luaran') == $nilai ? 'selected' : '' }}>
                                            {{ $nilai }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <small>
                        Wajib dipilih sebelum pengajuan dikirim; boleh dikosongkan bila masih disimpan sebagai draft.
                    </small>
                </div>

            </div>
        </div>

        {{-- SKEMA & RAB --}}
        <div class="proposal-form-card">

            <div class="proposal-form-card-header">
                <div class="proposal-form-number">02</div>

                <div>
                    <h4>Skema &amp; RAB</h4>
                    <p>Pilih skema hibah dan susun rincian biaya (RAB).</p>
                </div>
            </div>

            <div class="proposal-form-card-body">

                {{-- Skema --}}
                <div class="proposal-field">
                    <label for="skema_id">
                        Skema Hibah
                        <span class="required-mark">*</span>
                    </label>

                    <div class="proposal-input-icon">
                        <i class="bi bi-award"></i>

                        <select
                            name="skema_id"
                            id="skema_id"
                            class="proposal-input"
                        >
                            <option value="" disabled
                                {{ old('skema_id') ? '' : 'selected' }}>
                                Pilih Skema...
                            </option>

                            @foreach ($list_skema as $s)
                                @php $trackSkemaOpsi = \App\Models\Setting::trackDariKategori($s->kategori); @endphp
                                <option value="{{ $s->id }}" data-track="{{ $trackSkemaOpsi }}"
                                    {{ old('skema_id') == $s->id ? 'selected' : '' }}>
                                    {{ $s->label() }} — Plafon Rp {{ number_format($s->plafonBulat(), 0, ',', '.') }}@if ($trackSkemaOpsi === 'pkm' && ($periodeAktif ?? null) && $periodeAktif->track !== 'semua' && $periodeAktif->track !== 'pkm'){{ ' (DRAF — belum dibuka)' }}@endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="skemaInfo" class="proposal-skema-info" style="display: none;">
                        <div><strong>Plafon:</strong> <span id="skemaPlafon"></span></div>
                        <div id="skemaBatasTim"></div>
                        <div id="skemaDeskripsi"></div>
                        <div id="skemaSyarat"></div>
                    </div>
                </div>

                {{-- Data PkM (Tier 2, Tugas C): hanya tampil bila skema
                     PkM dipilih (diatur JS updateSkemaInfo). Wajib saat
                     kirim pengajuan PkM, boleh kosong saat draft.
                     Sumber: DRAF Panduan Hibah Internal PkM UY 2027
                     (Rev 25 Nov 2026) — status DRAF, belum final. --}}
                <div id="seksiPkm" style="display: none;">
                    <div class="proposal-team-info">
                        <i class="bi bi-people"></i>
                        <span>
                            Data pengabdian (PkM) — wajib diisi bila mengajukan skema PkM.
                            Mitra wajib melampirkan surat kesediaan; mahasiswa dilibatkan
                            secara substantif; tiap dosen maksimal 2 usulan PkM per periode.
                        </span>
                    </div>

                    <div class="proposal-field">
                        <label for="jalur_koordinasi">
                            Jalur Koordinasi
                            <span class="required-mark">*</span>
                        </label>

                        <select
                            name="jalur_koordinasi"
                            id="jalur_koordinasi"
                            class="proposal-input"
                        >
                            <option value="" disabled
                                {{ old('jalur_koordinasi') ? '' : 'selected' }}>
                                Pilih jalur koordinasi...
                            </option>

                            @foreach (\App\Models\Proposal::JALUR_KOORDINASI as $jalur)
                                <option value="{{ $jalur }}"
                                    {{ old('jalur_koordinasi') == $jalur ? 'selected' : '' }}>
                                    {{ $jalur }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="proposal-field">
                        <label for="mitra_nama">
                            Nama Mitra
                            <span class="required-mark">*</span>
                        </label>

                        <input
                            type="text"
                            name="mitra_nama"
                            id="mitra_nama"
                            class="proposal-input"
                            value="{{ old('mitra_nama') }}"
                            placeholder="Nama mitra (mis. Puskesmas Kelurahan ...)"
                            maxlength="255"
                        >
                    </div>

                    <div class="proposal-field">
                        <label for="mitra_kontribusi">
                            Kontribusi Mitra
                            <span class="required-mark">*</span>
                        </label>

                        <textarea
                            name="mitra_kontribusi"
                            id="mitra_kontribusi"
                            class="proposal-input"
                            rows="3"
                            placeholder="Jelaskan kontribusi mitra (tempat, peserta, data baseline, ...)."
                        >{{ old('mitra_kontribusi') }}</textarea>
                    </div>

                    <div class="proposal-field">
                        <label for="surat_mitra">
                            Surat Kesediaan Mitra
                            <span class="required-mark">*</span>
                        </label>

                        <input
                            type="file"
                            name="surat_mitra"
                            id="surat_mitra"
                            class="proposal-input"
                            accept=".pdf,.doc,.docx"
                        >

                        <small>Format PDF/DOC/DOCX, maks 8 MB.</small>

                        @php $suratMitraTersimpan = old('surat_mitra_tersimpan', session('surat_mitra_tersimpan')); @endphp
                        @if ($suratMitraTersimpan)
                            <div class="proposal-file-name selected">
                                <span>Surat mitra sudah diunggah: {{ basename($suratMitraTersimpan) }} — akan dipakai bila Anda tidak memilih file baru.</span>
                            </div>
                            <input type="hidden" name="surat_mitra_tersimpan" value="{{ $suratMitraTersimpan }}">
                        @endif
                    </div>

                    <div class="proposal-field">
                        <label for="sdg">
                            SDG
                            <span class="required-mark">*</span>
                        </label>

                        <input
                            type="text"
                            name="sdg"
                            id="sdg"
                            class="proposal-input"
                            value="{{ old('sdg') }}"
                            placeholder="Mis. SDG 3 – Kehidupan Sehat dan Sejahtera"
                            maxlength="255"
                        >
                    </div>

                    <div class="proposal-field">
                        <label for="sdg_target">
                            Target SDG
                            <span class="required-mark">*</span>
                        </label>

                        <input
                            type="text"
                            name="sdg_target"
                            id="sdg_target"
                            class="proposal-input"
                            value="{{ old('sdg_target') }}"
                            placeholder="Mis. Target 3.4 — menurunkan kematian dini akibat penyakit tidak menular"
                            maxlength="500"
                        >
                    </div>

                    <div class="proposal-field">
                        <label for="tema_unggulan">
                            Tema Unggulan Roadmap
                            <span class="required-mark">*</span>
                        </label>

                        <select
                            name="tema_unggulan"
                            id="tema_unggulan"
                            class="proposal-input"
                        >
                            <option value="" disabled
                                {{ old('tema_unggulan') ? '' : 'selected' }}>
                                Pilih tema unggulan...
                            </option>

                            @foreach (\App\Models\Proposal::TEMA_UNGGULAN as $tema)
                                <option value="{{ $tema }}"
                                    {{ old('tema_unggulan') == $tema ? 'selected' : '' }}>
                                    {{ $tema }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="proposal-field">
                        <label for="mahasiswa_jumlah">
                            Jumlah Mahasiswa yang Dilibatkan
                            <span class="required-mark">*</span>
                        </label>

                        <input
                            type="number"
                            name="mahasiswa_jumlah"
                            id="mahasiswa_jumlah"
                            class="proposal-input"
                            value="{{ old('mahasiswa_jumlah') }}"
                            placeholder="Jumlah mahasiswa"
                            min="1"
                            step="1"
                        >
                    </div>

                    <div class="proposal-field">
                        <label for="mahasiswa_peran">
                            Peran Mahasiswa
                            <span class="required-mark">*</span>
                        </label>

                        <textarea
                            name="mahasiswa_peran"
                            id="mahasiswa_peran"
                            class="proposal-input"
                            rows="3"
                            placeholder="Jelaskan peran substantif mahasiswa (mis. survei baseline, pendampingan, pengolahan data)."
                        >{{ old('mahasiswa_peran') }}</textarea>
                    </div>
                </div>

                {{-- RAB --}}
                <div class="proposal-field">
                    <label>
                        Rincian Biaya (RAB)
                        <span class="required-mark">*</span>
                    </label>

                    <div class="proposal-team-info">
                        <i class="bi bi-calculator"></i>
                        <span>
                            Isi tiap komponen biaya: pilih nama komponen, satuan, volume, dan harga satuan. Jumlah terisi otomatis (volume × harga satuan), dan totalnya tidak boleh melebihi plafon skema.
                        </span>
                    </div>

                    {{-- Daftar nama komponen RAB yang diizinkan, dikelompokkan
                         per bucket beserta batasnya (T4 uji manual regresi
                         #12): dirender server dari Setting::batasRab()
                         untuk track skema pertama di dropdown; JS
                         renderDaftarKomponenRab() memperbaruinya dari
                         SKEMA_INFO[skema].batas saat skema diganti —
                         satu sumber kebenaran yang sama dengan
                         peringatan live batas RAB. Komponen kustom
                         (ditambah admin di Setelan) masuk bucket
                         fallback (Penelitian / Lainnya untuk PkM). --}}
                    @php
                        $trackRabAwal = \App\Models\Setting::trackDariKategori($list_skema->first()?->kategori ?? '');
                        $batasRabAwal = \App\Models\Setting::batasRab($trackRabAwal);
                    @endphp
                    <div class="rab-ringkasan" id="rabRingkasan">
                        <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between">
                            <span>Total RAB: <strong id="rabRingkasanTotal">Rp 0</strong></span>
                            <span>Plafon skema: <strong id="rabRingkasanPlafon">—</strong></span>
                            <span>Sisa ruang: <strong id="rabRingkasanSisa">—</strong></span>
                            <button type="button" class="btn btn-sm btn-success" onclick="isiContohRab()">Isi contoh sesuai plafon</button>
                        </div>
                        <div class="small mt-1">Total RAB boleh di bawah plafon; yang tidak boleh adalah melebihi plafon. Persentase kelompok dihitung dari total RAB Anda sendiri.</div>
                    </div>
                    <div id="daftarKomponenRab" class="proposal-rab-daftar mb-3">
                        <div class="small fw-bold mb-2">Kelompok biaya — tambah komponen dari kelompoknya</div>
                        @foreach ($batasRabAwal['aturan'] as $aturan)
                            @php
                                $teksBatasRab = isset($aturan['maks']) ? 'maks '.$aturan['maks'].'%' : 'min '.$aturan['min'].'%';
                                if (isset($aturan['subBatas'])) {
                                    $teksBatasRab .= '; '.$aturan['subBatas']['label'].' saja maks '.$aturan['subBatas']['maks'].'%';
                                }
                            @endphp
                            <div class="rab-kelompok" data-bucket="{{ $aturan['bucket'] }}">
                                <div class="rab-kelompok-kepala">
                                    <span class="fw-semibold">{{ $aturan['label'] }} <span class="rab-kelompok-batas">{{ $teksBatasRab }}</span></span>
                                    <button type="button" class="btn btn-sm btn-outline-success" onclick="tambahKomponenKelompok('{{ $aturan['bucket'] }}', @js($aturan['label']))">
                                        <i class="bi bi-plus-circle me-1"></i>Tambah komponen {{ $aturan['label'] }}
                                    </button>
                                </div>
                                <div class="small text-muted">{{ implode(', ', $aturan['komponen']) }}</div>
                                <div class="rab-kelompok-status" data-status-bucket="{{ $aturan['bucket'] }}">Belum diisi.</div>
                                <div class="rab-kelompok-bar"><div data-bar-bucket="{{ $aturan['bucket'] }}" style="width:0%"></div></div>
                            </div>
                        @endforeach
                        <div class="small text-muted">Komponen lain yang Anda ketik sendiri dihitung sebagai biaya {{ $batasRabAwal['bucketFallback'] === 'penelitian' ? 'Penelitian' : 'Lainnya' }}.</div>
                    </div>

                    <div id="rab-wrap">

                        @php
                            $oldRab = old('rab', [['nama_komponen' => '', 'jumlah' => '', 'keterangan' => '']]);
                        @endphp

                        @foreach ($oldRab as $index => $rab)
                            <div class="proposal-rab-row">
                                <div class="rab-kepala">
                                    <span class="rab-nomor">Komponen {{ $index + 1 }}</span>
                                    <button
                                        type="button"
                                        class="proposal-remove-member"
                                        onclick="hapusRab(this)"
                                        title="Hapus komponen"
                                        {{ count($oldRab) <= 1 ? 'disabled' : '' }}
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                                <div class="rab-field">
                                    <label>Nama komponen</label>
                                    <div class="rab-nama-wrap">
                                        <input
                                            type="text"
                                            name="rab[{{ $index }}][nama_komponen]"
                                            class="proposal-input rab-nama rab-nama-search"
                                            autocomplete="off"
                                            value="{{ $rab['nama_komponen'] ?? '' }}"
                                            placeholder="Pilih atau ketik nama komponen"
                                        >
                                        <div class="autocomplete-box d-none"></div>
                                    </div>
                                    <div class="rab-duplikat d-none"></div>
                                </div>
                                <div class="rab-detail-wrap">
                                    <div class="rab-field">
                                        <label>Satuan</label>
                                        <select
                                            name="rab[{{ $index }}][satuan]"
                                            class="proposal-input rab-satuan"
                                        >
                                            <option value="">-- Pilih satuan --</option>
                                            @foreach (\App\Models\Proposal::SATUAN_RAB as $opsiSatuan)
                                                <option value="{{ $opsiSatuan }}" @selected(($rab['satuan'] ?? '') === $opsiSatuan)>{{ $opsiSatuan }}</option>
                                            @endforeach
                                            @if (! empty($rab['satuan']) && ! in_array($rab['satuan'], \App\Models\Proposal::SATUAN_RAB, true))
                                                <option value="{{ $rab['satuan'] }}" selected>{{ $rab['satuan'] }} (nilai lama)</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="rab-field">
                                        <label>Volume</label>
                                        <input
                                            type="number"
                                            name="rab[{{ $index }}][volume]"
                                            class="proposal-input rab-volume"
                                            value="{{ $rab['volume'] ?? '' }}"
                                            placeholder="Contoh: 20"
                                            min="0"
                                            step="any"
                                        >
                                    </div>
                                    <div class="rab-field">
                                        <label>Harga satuan (Rp)</label>
                                        <input
                                            type="number"
                                            name="rab[{{ $index }}][harga_satuan]"
                                            class="proposal-input rab-harga-satuan"
                                            value="{{ $rab['harga_satuan'] ?? '' }}"
                                            placeholder="Contoh: 10000"
                                            min="0"
                                            step="1"
                                        >
                                    </div>
                                    <div class="rab-field">
                                        <label>Jumlah (otomatis)</label>
                                        <input
                                            type="number" readonly
                                            name="rab[{{ $index }}][jumlah]"
                                            class="proposal-input rab-jumlah"
                                            value="{{ $rab['jumlah'] ?? '' }}"
                                            placeholder="Volume × harga"
                                            title="Dihitung otomatis: volume × harga satuan"
                                            min="0"
                                            step="1"
                                        >
                                    </div>
                                </div>
                                <div class="rab-field">
                                    <label>Keterangan (opsional)</label>
                                    <input
                                        type="text"
                                        name="rab[{{ $index }}][keterangan]"
                                        class="proposal-input rab-keterangan"
                                        value="{{ $rab['keterangan'] ?? '' }}"
                                        placeholder="Keterangan tambahan bila ada"
                                    >
                                </div>
                            </div>
                        @endforeach

                    </div>


                    <div class="proposal-rab-total">
                        <span>Total RAB:</span>
                        <strong id="rabTotalDisplay">Rp 0</strong>
                    </div>

                    <div id="rabPlafonWarning" class="proposal-rab-warning" style="display: none;">
                        <i class="bi bi-lightbulb"></i>
                        <span id="rabPlafonWarningText"></span>
                    </div>

                    <div id="rabBatasWarning" class="proposal-rab-warning" style="display: none;">
                        <i class="bi bi-lightbulb"></i>
                        <span style="display: block; flex: 1; min-width: 0;">
                            <span id="rabBatasWarningText" style="display: block; white-space: pre-line;"></span>
                            <span id="rabBatasWarningPenjelasan" style="display: block; margin-top: 8px; opacity: .8;"></span>
                            <span id="rabBatasWarningKosong" style="display: block; margin-top: 2px; opacity: .8;"></span>
                        </span>
                    </div>
                </div>

            </div>
        </div>

        {{-- TIM PENGUSUL --}}
        <div class="proposal-form-card">

            <div class="proposal-form-card-header">
                <div class="proposal-form-number">03</div>

                <div>
                    <h4>Tim Pengusul</h4>
                    <p>Tambahkan anggota tim yang terlibat dalam proposal.</p>
                </div>
            </div>

            <div class="proposal-form-card-body">

                <div class="proposal-team-info">
                    <i class="bi bi-people"></i>
                    <span>
                        Skema Kompetisi wajib menyertakan minimal 1 anggota
                        (ketua + 1 atau 2 anggota). Skema Pembinaan dan PkM
                        boleh tanpa anggota; skema Khusus ketua saja.
                    </span>
                </div>

                <div id="anggota-wrap">

                    @php
                        $oldAnggota = old('anggota', ['']);
                    @endphp

                    @foreach ($oldAnggota as $index => $anggota)
                        <div class="proposal-member-row">

                            <div class="proposal-member-number">
                                <i class="bi bi-person"></i>
                            </div>

                            <div class="anggota-input-wrap">
                                <input
                                    type="text"
                                    name="anggota[]"
                                    class="proposal-input anggota-input anggota-search"
                                    autocomplete="off"
                                    value="{{ $anggota }}"
                                    placeholder="Nama anggota {{ $index + 1 }}"
                                >
                                <div class="autocomplete-box d-none"></div>
                                {{-- E3 (Batch 1): fakultas/unit + status
                                     personel anggota terpilih (diisi JS
                                     saat memilih saran). --}}
                                <div class="anggota-info small text-muted mt-1 d-none"></div>
                            </div>

                            <button
                                type="button"
                                class="proposal-remove-member"
                                onclick="hapusAnggota(this)"
                                title="Hapus anggota"
                                {{ count($oldAnggota) <= 1 ? 'disabled' : '' }}
                            >
                                <i class="bi bi-trash"></i>
                            </button>

                        </div>
                    @endforeach

                </div>

                <button type="button"
                        class="proposal-add-member"
                        onclick="tambahAnggota()">

                    <i class="bi bi-plus-circle"></i>
                    Tambah Anggota
                </button>

            </div>
        </div>

        {{-- DOKUMEN --}}
        <div class="proposal-form-card">

            <div class="proposal-form-card-header">
                <div class="proposal-form-number">04</div>

                <div>
                    <h4>Dokumen Proposal <span class="required-mark">*</span></h4>
                    <p>Unggah file proposal yang akan diajukan. Wajib diisi saat mengajukan (boleh kosong bila Simpan Draft).</p>
                </div>
            </div>

            <div class="proposal-form-card-body">

                <div class="proposal-upload-box">

                    <div class="proposal-upload-icon">
                        <i class="bi bi-cloud-arrow-up"></i>
                    </div>

                    <h5>Unggah File Proposal</h5>

                    <p>
                        Pilih file proposal dari perangkat Anda.
                    </p>

                    {{-- required dihapus (bug #4b): input ini display:none
                         sehingga validasi native browser memblokir submit
                         tanpa pesan apa pun bila belum ada file dipilih. --}}
                    <input
                        type="file"
                        name="file"
                        id="proposalFile"
                        accept=".pdf,.doc,.docx"
                    >

                    <label for="proposalFile" class="proposal-upload-button">
                        <i class="bi bi-folder2-open"></i>
                        Pilih File
                    </label>

                    <div id="fileNameDisplay" class="proposal-file-name">
                        <i class="bi bi-file-earmark"></i>
                        <span>Belum ada file dipilih</span>
                    </div>

                    {{-- Berkas dari percobaan submit sebelumnya yang sudah
                         tersimpan di server (bug #5): ditampilkan dan
                         dibawa lewat hidden input agar kirim ulang tidak
                         perlu unggah ulang. --}}
                    @php $fileTersimpan = old('file_tersimpan', session('file_tersimpan')); @endphp
                    @if ($fileTersimpan)
                        <div id="fileTersimpanInfo" class="proposal-file-name selected">
                            <i class="bi bi-file-earmark-check"></i>
                            <span>File sudah diunggah: {{ basename($fileTersimpan) }} — akan dipakai bila Anda tidak memilih file baru.</span>
                        </div>
                        <input type="hidden" name="file_tersimpan" value="{{ $fileTersimpan }}">
                    @endif

                    {{-- Pesan error di field-nya langsung (uji manual #22):
                         sebelumnya kegagalan validasi file hanya tampil di
                         ringkasan atas halaman, sehingga pengaju tidak
                         melihat kenapa submit gagal di bagian ini. --}}
                    @error('file')
                        <div class="invalid-feedback d-block mt-2">{{ $message }}</div>
                    @enderror

                    <div class="proposal-upload-requirements">
                        <div>
                            <i class="bi bi-check-circle"></i>
                            PDF, DOC, DOCX
                        </div>

                        <div>
                            <i class="bi bi-check-circle"></i>
                            Maksimal 8 MB
                        </div>
                    </div>

                    {{-- Tautan template proposal (8 Des 2026): tampil sesuai
                         track skema terpilih — penelitian -> Template Proposal
                         Penelitian saja, pkm -> Template Proposal PkM saja;
                         bila belum ada skema dipilih, kedua tautan tampil
                         supaya pengaju bisa mengunduh template dulu sebelum
                         memilih skema. Visibilitas awal dihitung server
                         (benar sebelum JS jalan); JS
                         aturTautanTemplateProposal memegangnya saat skema
                         berubah. Tautan hanya dirender bila template jenis
                         itu sudah diunggah admin. --}}
                    @php
                        $skemaIdTemplateTerpilih = old('skema_id');
                        $trackTemplateTerpilih = null;
                        if ($skemaIdTemplateTerpilih) {
                            $skemaTemplateTerpilih = $list_skema->firstWhere('id', (int) $skemaIdTemplateTerpilih);
                            $trackTemplateTerpilih = $skemaTemplateTerpilih ? \App\Models\Setting::trackDariKategori($skemaTemplateTerpilih->kategori) : null;
                        }
                    @endphp
                    <div class="proposal-template-links">
                        @if (($template_proposal_penelitian ?? null) && $template_proposal_penelitian->file_path)
                            <div id="tautanTemplatePenelitian"{!! $trackTemplateTerpilih && $trackTemplateTerpilih !== 'penelitian' ? ' class="d-none"' : '' !!}>
                                <a href="{{ route('template.download', $template_proposal_penelitian->id) }}">
                                    <i class="bi bi-file-earmark-arrow-down"></i>
                                    Template Proposal Penelitian
                                </a>
                            </div>
                        @endif
                        @if (($template_proposal_pkm ?? null) && $template_proposal_pkm->file_path)
                            <div id="tautanTemplatePkm"{!! $trackTemplateTerpilih && $trackTemplateTerpilih !== 'pkm' ? ' class="d-none"' : '' !!}>
                                <a href="{{ route('template.download', $template_proposal_pkm->id) }}">
                                    <i class="bi bi-file-earmark-arrow-down"></i>
                                    Template Proposal PkM
                                </a>
                            </div>
                        @endif
                    </div>

                </div>

            </div>
        </div>

        {{-- ACTION --}}
        <div class="proposal-form-footer">

            <a href="{{ route('proposal.index') }}"
               class="proposal-cancel-button">
                <i class="bi bi-arrow-left"></i>
                Batal
            </a>

            <button type="submit" name="aksi" value="draft" class="proposal-draft-button" id="draftButton">
                <i class="bi bi-save"></i>
                Simpan Draft
            </button>

            <button type="submit" name="aksi" value="submit" class="proposal-submit-button" id="submitButton">
                <i class="bi bi-send"></i>
                Ajukan Proposal
            </button>

        </div>

    </form>

</div>

<script>
function tambahAnggota() {
    var wrap = document.getElementById('anggota-wrap');

    /* Batas ukuran tim (temuan B1 uji #22 Fase B; diperbaiki uji
       manual menyeluruh 8 Des 2026 butir 14): cegah tambah baris
       anggota bila tim sudah di batas — hitung SEMUA baris anggota,
       bukan hanya yang terisi nama. Baris kosong adalah slot anggota:
       menghitung hanya yang terisi membuat pengguna bisa menambah
       baris kosong tanpa batas lalu mengisinya (Kompetisi: ketua +
       3 anggota lolos dari cek klien). Server tetap menegakkan batas
       yang sama saat simpan (cekBatasTim). */
    var infoSkema = skemaTerpilih();
    if (infoSkema && infoSkema.maksTim) {
        var jumlahBaris = wrap.querySelectorAll('.anggota-input').length;
        if (1 + jumlahBaris >= infoSkema.maksTim) {
            var pesanBatas = infoSkema.maksTim === 1
                ? 'Skema Khusus hanya boleh diajukan oleh 1 orang (ketua saja, tanpa anggota).'
                : 'Skema ' + infoSkema.kategori + ' maksimal ' + infoSkema.maksTim + ' orang per tim (ketua + anggota).';
            if (window.ehibahToast) { window.ehibahToast(pesanBatas, 'warning'); } else { alert(pesanBatas); }
            return;
        }
    }

    var n = wrap.querySelectorAll('.anggota-input').length + 1;

    var row = document.createElement('div');
    row.className = 'proposal-member-row';

    row.innerHTML = `
        <div class="proposal-member-number">
            <i class="bi bi-person"></i>
        </div>

        <div class="anggota-input-wrap">
            <input
                type="text"
                name="anggota[]"
                class="proposal-input anggota-input anggota-search"
                autocomplete="off"
                placeholder="Nama anggota ${n}"
            >
            <div class="autocomplete-box d-none"></div>
            <div class="anggota-info small text-muted mt-1 d-none"></div>
        </div>

        <button
            type="button"
            class="proposal-remove-member"
            onclick="hapusAnggota(this)"
            title="Hapus anggota"
        >
            <i class="bi bi-trash"></i>
        </button>
    `;

    wrap.appendChild(row);

    updateAnggotaButtons();
}

function hapusAnggota(button) {
    var wrap = document.getElementById('anggota-wrap');

    if (wrap.querySelectorAll('.proposal-member-row').length > 1) {
        button.closest('.proposal-member-row').remove();
    }

    updateAnggotaButtons();
}

function updateAnggotaButtons() {
    var wrap = document.getElementById('anggota-wrap');
    var rows = wrap.querySelectorAll('.proposal-member-row');

    rows.forEach(function(row) {
        var button = row.querySelector('.proposal-remove-member');

        button.disabled = rows.length <= 1;
    });
}

/* File display */

document.getElementById('proposalFile').addEventListener('change', function() {
    var display = document.getElementById('fileNameDisplay');
    var span = display.querySelector('span');

    if (this.files.length > 0) {
        span.textContent = this.files[0].name;
        display.classList.add('selected');
        /* Berkas baru dipilih: info berkas tersimpan dari percobaan
           sebelumnya tidak lagi relevan (berkas baru yang dipakai). */
        var tersimpan = document.getElementById('fileTersimpanInfo');
        if (tersimpan) tersimpan.style.display = 'none';
    } else {
        span.textContent = 'Belum ada file dipilih';
        display.classList.remove('selected');
    }
});

/* Skema & RAB */

const SKEMA_INFO = {
    @foreach ($list_skema as $s)
        @php $trackSkema = \App\Models\Setting::trackDariKategori($s->kategori); @endphp
        {{ $s->id }}: {
            plafon: {{ $s->plafonBulat() }},
            kategori: @json($s->label()),
            maksTim: {{ $s->maksUkuranTim() ?? 'null' }},
            deskripsi: @json($s->deskripsi),
            syarat_html: @json($s->syaratHtml()),
            track: @json($trackSkema),
            batas: @json(\App\Models\Setting::batasRab($trackSkema)),
            contoh: @json(\App\Models\Setting::contohRab($trackSkema, $s->plafonBulat())),
        },
    @endforeach
};

/* Batas RAB track skema pertama di dropdown (T4a uji manual #13):
   dipakai sebagai fallback labelBucketRab() saat belum ada skema
   terpilih — sumber yang sama dengan daftar server di atas, supaya
   sufiks bucket saran tetap tampil walau pengguna mengetik nama
   komponen sebelum memilih skema. */
const BATAS_RAB_AWAL = @json($batasRabAwal);

function formatRupiah(n) {
    return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(n));
}

/* Bucket komponen RAB menurut aturan track skema terpilih
   (Setting::batasRab). Komponen kustom/tidak dikenal masuk bucket
   fallback — cermin Setting::kategoriKomponenRab(). */
function bucketKomponenRab(nama, batas) {
    for (var i = 0; i < batas.aturan.length; i++) {
        if (batas.aturan[i].komponen.indexOf(nama) !== -1) {
            return batas.aturan[i].bucket;
        }
    }

    return batas.bucketFallback;
}

/* Label bucket + batas untuk satu nama komponen RAB (T4 uji manual
   regresi #12, diperbaiki T4a/T4b uji #13): dipakai sebagai sub-teks
   saran autocomplete — hanya sufiksnya saja, karena nama sudah tampil
   tebal di baris pertama saran; "Publikasi" mendapat sub "— Luaran
   (maks 10%)", bukan nama yang diulang. Bila belum ada skema terpilih
   (T4a: pengguna mengetik sebelum memilih skema, saat itu fungsi ini
   mengembalikan null dan saran tampil tanpa sufiks sama sekali),
   pakai BATAS_RAB_AWAL (track skema pertama — sumber yang sama dengan
   daftar server di atas). Komponen yang kena sub-batas (Honorarium di
   track PkM, T4b) menampilkan juga sub-batasnya di sufiks. Komponen
   kustom/tidak dikenal masuk bucket fallback. */
function labelBucketRab(nama) {
    var info = skemaTerpilih();
    var batas = (info && info.batas) ? info.batas : BATAS_RAB_AWAL;
    if (!batas) {
        return null;
    }
    var bucket = bucketKomponenRab(nama, batas);
    for (var i = 0; i < batas.aturan.length; i++) {
        var aturan = batas.aturan[i];
        if (aturan.bucket === bucket) {
            var teksBatas = aturan.maks !== undefined ? 'maks ' + aturan.maks + '%' : 'min ' + aturan.min + '%';
            if (aturan.subBatas && aturan.subBatas.komponen.indexOf(nama) !== -1) {
                teksBatas += '; ' + aturan.subBatas.label + ' saja maks ' + aturan.subBatas.maks + '%';
            }
            return '— ' + aturan.label + ' (' + teksBatas + ')';
        }
    }
    return null;
}

/* Daftar nama komponen per bucket (T4): dirender ulang dari
   SKEMA_INFO[skema].batas saat skema diganti — sumber yang sama
   dengan peringatan live batas RAB. */
function renderDaftarKomponenRab(info) {
    var wadah = document.getElementById('daftarKomponenRab');
    if (!wadah || !info || !info.batas) {
        return;
    }
    var html = '<div class="small fw-bold mb-2">Kelompok biaya — tambah komponen dari kelompoknya</div>';
    info.batas.aturan.forEach(function (aturan) {
        var batas = aturan.maks !== undefined ? 'maks ' + aturan.maks + '%' : 'min ' + aturan.min + '%';
        if (aturan.subBatas) {
            batas += '; ' + aturan.subBatas.label + ' saja maks ' + aturan.subBatas.maks + '%';
        }
        html += '<div class="rab-kelompok" data-bucket="' + aturan.bucket + '">'
            + '<div class="rab-kelompok-kepala"><span class="fw-semibold">' + escapeHtml(aturan.label)
            + ' <span class="rab-kelompok-batas">' + batas + '</span></span>'
            + '<button type="button" class="btn btn-sm btn-outline-success" onclick="tambahKomponenKelompok(\'' + aturan.bucket + '\', \'' + escapeHtml(aturan.label).replace(/'/g, "\\'") + '\')">'
            + '<i class="bi bi-plus-circle me-1"></i>Tambah komponen ' + escapeHtml(aturan.label) + '</button></div>'
            + '<div class="small text-muted">' + aturan.komponen.map(escapeHtml).join(', ') + '</div>'
            + '<div class="rab-kelompok-status" data-status-bucket="' + aturan.bucket + '">Belum diisi.</div>'
            + '<div class="rab-kelompok-bar"><div data-bar-bucket="' + aturan.bucket + '" style="width:0%"></div></div></div>';
    });
    html += '<div class="small text-muted">Komponen lain yang Anda ketik sendiri dihitung sebagai biaya '
        + (info.batas.bucketFallback === 'penelitian' ? 'Penelitian' : 'Lainnya') + '.</div>';
    wadah.innerHTML = html;
}

/* Keterangan berjalan tiap kelompok + ringkasan menempel
   (20 Des 2026): nominal terisi dari maksimal/targetnya menurut
   batas setelan admin pada skema terpilih. */
function statusKelompokRab(info, total, rowSelector) {
    var perBucket = {};
    if (info && info.batas) {
        document.querySelectorAll(rowSelector).forEach(function(row) {
            var namaInput = row.querySelector('.rab-nama');
            var jumlahInput = row.querySelector('.rab-jumlah');
            var nama = namaInput ? namaInput.value.trim() : '';
            var jumlah = jumlahInput ? parseFloat(jumlahInput.value) || 0 : 0;
            if (!nama || jumlah <= 0) return;
            var bucket = bucketKomponenRab(nama, info.batas);
            perBucket[bucket] = (perBucket[bucket] || 0) + jumlah;
        });
        info.batas.aturan.forEach(function(aturan) {
            var el = document.querySelector('[data-status-bucket="' + aturan.bucket + '"]');
            var bar = document.querySelector('[data-bar-bucket="' + aturan.bucket + '"]');
            if (!el) return;
            var isi = perBucket[aturan.bucket] || 0;
            if (total <= 0) {
                el.textContent = aturan.maks !== undefined
                    ? 'Belum diisi — maksimal ' + aturan.maks + '% dari total RAB.'
                    : 'Belum diisi — target minimal ' + aturan.min + '% dari total RAB.';
                if (bar) bar.style.width = '0%';
                return;
            }
            if (aturan.maks !== undefined) {
                var maksRp = Math.floor(aturan.maks * total / 100);
                el.textContent = formatRupiah(isi) + ' dari maksimal ' + formatRupiah(maksRp)
                    + ' (' + formatPersenRab(isi, total) + ' dari total, batas ' + aturan.maks + '%)'
                    + (isi > maksRp ? ' — kelebihan ' + formatRupiah(isi - maksRp) + '.' : '.');
                if (bar) bar.style.width = Math.min(100, aturan.maks ? (isi * 100 / total) / aturan.maks * 100 : 0) + '%';
            } else {
                var minRp = Math.ceil(aturan.min * total / 100);
                el.textContent = formatRupiah(isi) + ' dari target minimal ' + formatRupiah(minRp)
                    + ' (' + formatPersenRab(isi, total) + ' dari total, minimal ' + aturan.min + '%)'
                    + (isi < minRp ? ' — kurang ' + formatRupiah(minRp - isi) + ' lagi.' : ' — target tercapai.');
                if (bar) bar.style.width = Math.min(100, aturan.min ? (isi * 100 / total) / aturan.min * 100 : 100) + '%';
            }
        });
    }
    var totalEl = document.getElementById('rabRingkasanTotal');
    var plafonEl = document.getElementById('rabRingkasanPlafon');
    var sisaEl = document.getElementById('rabRingkasanSisa');
    if (totalEl) totalEl.textContent = formatRupiah(total);
    if (plafonEl) plafonEl.textContent = info && info.plafon > 0 ? formatRupiah(info.plafon) : '—';
    if (sisaEl) sisaEl.textContent = info && info.plafon > 0
        ? (total > info.plafon ? 'lebih ' + formatRupiah(total - info.plafon) : formatRupiah(info.plafon - total))
        : '—';
}

function escapeHtml(teks) {
    return String(teks).replace(/[&<>"']/g, function (c) {
        return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
    });
}

function formatPersenRab(bagian, total) {
    if (!total) {
        return '0%';
    }

    var p = Math.round(bagian * 1000 / total) / 10;

    return String(p).replace('.', ',') + '%';
}

/* Pelanggaran batas per bucket (maks/min + sub-batas) untuk baris
   RAB saat ini. Mengembalikan daftar pesan Bahasa Indonesia. */
function pelanggaranBatasRab(info, total) {
    var pelanggaran = [];

    if (!info || !info.batas || total <= 0) {
        return pelanggaran;
    }

    var perBucket = {};
    var perKomponen = {};

    document.querySelectorAll('.proposal-rab-row').forEach(function(row) {
        var namaInput = row.querySelector('.rab-nama');
        var jumlahInput = row.querySelector('.rab-jumlah');
        var nama = namaInput ? namaInput.value.trim() : '';
        var jumlah = jumlahInput ? parseFloat(jumlahInput.value) || 0 : 0;

        if (!nama || jumlah <= 0) {
            return;
        }

        var bucket = bucketKomponenRab(nama, info.batas);
        perBucket[bucket] = (perBucket[bucket] || 0) + jumlah;
        perKomponen[nama] = (perKomponen[nama] || 0) + jumlah;
    });

    info.batas.aturan.forEach(function(aturan) {
        var jumlahBucket = perBucket[aturan.bucket] || 0;

        if (aturan.maks !== undefined && jumlahBucket * 100 > aturan.maks * total) {
            var maksRp = Math.floor(aturan.maks * total / 100);
            pelanggaran.push('Saran: kurangi biaya ' + aturan.label + ' sebesar ' + formatRupiah(jumlahBucket - maksRp) + '. Sekarang ' + formatPersenRab(jumlahBucket, total) + ' dari total, batasnya ' + aturan.maks + '%.');
        }

        if (aturan.subBatas) {
            var jumlahSub = 0;
            aturan.subBatas.komponen.forEach(function(nama) {
                jumlahSub += perKomponen[nama] || 0;
            });

            if (jumlahSub * 100 > aturan.subBatas.maks * total) {
                var maksRp = Math.floor(aturan.subBatas.maks * total / 100);
                pelanggaran.push('Saran: kurangi biaya ' + aturan.subBatas.label + ' sebesar ' + formatRupiah(jumlahSub - maksRp) + '. Sekarang ' + formatPersenRab(jumlahSub, total) + ' dari total, batasnya ' + aturan.subBatas.maks + '%.');
            }
        }

        if (aturan.min !== undefined && jumlahBucket * 100 < aturan.min * total) {
            var minRp = Math.ceil(aturan.min * total / 100);
            pelanggaran.push('Saran: tambah biaya ' + aturan.label + ' sebesar ' + formatRupiah(minRp - jumlahBucket) + '. Sekarang ' + formatPersenRab(jumlahBucket, total) + ' dari total, minimalnya ' + aturan.min + '%.');
        }
    });

    return pelanggaran;
}

/* Bucket yang belum punya komponen sama sekali (total 0), untuk
   petunjuk di bawah peringatan batas RAB. Mengembalikan label
   bucket, atau [] bila semua bucket sudah terisi. */
function daftarBucketKosongRab(info, total) {
    if (!info || !info.batas || total <= 0) {
        return [];
    }

    var perBucket = {};

    document.querySelectorAll('.proposal-rab-row').forEach(function(row) {
        var namaInput = row.querySelector('.rab-nama');
        var jumlahInput = row.querySelector('.rab-jumlah');
        var nama = namaInput ? namaInput.value.trim() : '';
        var jumlah = jumlahInput ? parseFloat(jumlahInput.value) || 0 : 0;

        if (!nama || jumlah <= 0) {
            return;
        }

        var bucket = bucketKomponenRab(nama, info.batas);
        perBucket[bucket] = (perBucket[bucket] || 0) + jumlah;
    });

    var kosong = [];
    info.batas.aturan.forEach(function(aturan) {
        if (!(perBucket[aturan.bucket] > 0)) {
            kosong.push(aturan.label);
        }
    });

    return kosong;
}

/* Gabung daftar label ala Bahasa Indonesia: "A", "A dan B",
   "A, B, dan C". */
function gabungDaftar(daftar) {
    if (daftar.length <= 1) {
        return daftar.join('');
    }
    if (daftar.length === 2) {
        return daftar[0] + ' dan ' + daftar[1];
    }
    return daftar.slice(0, -1).join(', ') + ', dan ' + daftar[daftar.length - 1];
}

function skemaTerpilih() {
    var sel = document.getElementById('skema_id');
    return sel.value ? SKEMA_INFO[sel.value] : null;
}

/* Tautan template proposal mengikuti track skema terpilih (8 Des
   2026): baca data-track option yang dipilih — dirender server dari
   Setting::trackDariKategori (penelitian/pkm). Tanpa skema terpilih,
   kedua tautan tampil supaya pengaju bisa mengunduh template dulu
   sebelum memilih skema. */
function aturTautanTemplateProposal() {
    var sel = document.getElementById('skema_id');
    var opt = sel ? sel.options[sel.selectedIndex] : null;
    var track = opt ? opt.getAttribute('data-track') : null;
    var linkPenelitian = document.getElementById('tautanTemplatePenelitian');
    var linkPkm = document.getElementById('tautanTemplatePkm');
    if (linkPenelitian) {
        linkPenelitian.classList.toggle('d-none', !!track && track !== 'penelitian');
    }
    if (linkPkm) {
        linkPkm.classList.toggle('d-none', !!track && track !== 'pkm');
    }
}

function updateSkemaInfo() {
    var info = skemaTerpilih();
    /* Tautan template proposal mengikuti skema terpilih. */
    aturTautanTemplateProposal();
    var box = document.getElementById('skemaInfo');

    if (!info) {
        box.style.display = 'none';
        /* Seksi PkM ikut disembunyikan bila tidak ada skema terpilih. */
        var seksiPkmKosong = document.getElementById('seksiPkm');
        if (seksiPkmKosong) {
            seksiPkmKosong.style.display = 'none';
        }
        /* Jumlah baris lama tetap dihitung saat halaman dimuat walau
           belum ada skema dipilih. */
        hitungTotalRab();
        return;
    }

    document.getElementById('skemaPlafon').textContent = formatRupiah(info.plafon);
    document.getElementById('skemaBatasTim').textContent = info.maksTim
        ? 'Batas tim: maks ' + info.maksTim + ' orang (ketua + anggota).'
        : '';
    document.getElementById('skemaDeskripsi').textContent = info.deskripsi || '';
    document.getElementById('skemaSyarat').innerHTML = info.syarat_html ? '<div class="syarat-judul">Syarat:</div>' + info.syarat_html : '';
    box.style.display = 'block';

    /* Daftar nama komponen per bucket ikut diperbarui ke track skema
       terpilih (T4). */
    renderDaftarKomponenRab(info);

    /* Seksi PkM hanya tampil bila skema terpilih ber-track pkm
       (Tier 2, Tugas C). */
    var seksiPkm = document.getElementById('seksiPkm');
    if (seksiPkm) {
        seksiPkm.style.display = info.track === 'pkm' ? 'block' : 'none';
    }

    hitungTotalRab();
}

/* Komponen yang sama dipilih dua kali membingungkan (16 Des
   2026): baris duplikat diberi saran sederhana untuk
   menggabungkannya ke baris pertama. */
function cekDuplikatRab() {
    var terlihat = {};
    document.querySelectorAll('.proposal-rab-row').forEach(function(row, i) {
        var namaInput = row.querySelector('.rab-nama');
        var note = row.querySelector('.rab-duplikat');
        if (!namaInput || !note) {
            return;
        }
        var nama = namaInput.value.trim();
        var kunci = nama.toLowerCase();
        if (nama && terlihat[kunci] !== undefined) {
            note.textContent = 'Saran: ' + nama + ' sudah ada di Komponen ' + terlihat[kunci] + '. Gabungkan jumlahnya di sana, atau ganti nama komponen ini.';
            note.classList.remove('d-none');
        } else {
            if (nama) {
                terlihat[kunci] = i + 1;
            }
            note.classList.add('d-none');
        }
    });
}

function hitungTotalRab() {
    cekDuplikatRab();
    var total = 0;

    /* Rincian per item (Batch 2 C1): bila volume dan harga satuan
       keduanya terisi angka >= 0, jumlah baris diisi otomatis dari
       volume x harga satuan — server menghitung ulang nilai yang
       sama sebelum validasi, jadi ini hanya cerminan di layar. */
    document.querySelectorAll('.proposal-rab-row').forEach(function(row) {
        var volumeInput = row.querySelector('.rab-volume');
        var hargaInput = row.querySelector('.rab-harga-satuan');
        var jumlahInput = row.querySelector('.rab-jumlah');

        if (volumeInput && hargaInput && jumlahInput) {
            var volume = parseFloat(volumeInput.value);
            var harga = parseFloat(hargaInput.value);

            if (! isNaN(volume) && ! isNaN(harga) && volume >= 0 && harga >= 0) {
                jumlahInput.value = Math.round(volume * harga);
            }
        }

        total += parseFloat(jumlahInput.value) || 0;
    });

    document.getElementById('rabTotalDisplay').textContent = formatRupiah(total);

    var info = skemaTerpilih();
    var warning = document.getElementById('rabPlafonWarning');
    var submitBtn = document.getElementById('submitButton');
    var plafonLanggar = info && info.plafon > 0 && total > info.plafon;

    if (plafonLanggar) {
        document.getElementById('rabPlafonWarningText').textContent =
            'Saran: kurangi total RAB sebesar ' + formatRupiah(total - info.plafon) + '. Total sekarang ' + formatRupiah(total) + ', plafon skema ' + info.kategori + ' ' + formatRupiah(info.plafon) + '.';
        warning.style.display = 'flex';
    } else {
        warning.style.display = 'none';
    }

    /* Peringatan live batas per bucket (Tier 2, Tugas B): cermin
       pola plafon di atas — hanya tombol kirim yang di-disable,
       tombol Simpan Draft tidak pernah diblokir JS ini. */
    var batasWarning = document.getElementById('rabBatasWarning');
    var pelanggaran = pelanggaranBatasRab(info, total);
    var bucketKosong = daftarBucketKosongRab(info, total);

    /* Saran batas persen hanya muncul di akhir (16 Des 2026):
       selama masih ada kelompok biaya yang kosong, persennya
       belum final dan saran "kurangi" hanya membingungkan.
       Yang ditampilkan cukup kelompok yang belum diisi; saran
       persen muncul setelah semua kelompok terisi. */
    if (total > 0 && bucketKosong.length > 0) {
        document.getElementById('rabBatasWarningText').textContent =
            'Kelompok biaya yang belum diisi: ' + gabungDaftar(bucketKosong) + '.';
        document.getElementById('rabBatasWarningPenjelasan').textContent =
            'Isi dulu semua kelompoknya. Saran batas persen muncul setelah lengkap, karena persennya dihitung dari total akhir.';
        document.getElementById('rabBatasWarningKosong').style.display = 'none';
        batasWarning.style.display = 'flex';
    } else if (pelanggaran.length > 0) {
        document.getElementById('rabBatasWarningText').textContent = pelanggaran.join('\n');
        document.getElementById('rabBatasWarningPenjelasan').textContent =
            'Sesuaikan jumlahnya sampai semua kelompok berada di dalam batasnya, baru proposal bisa dikirim. Simpan Draft tetap bisa kapan saja.';
        document.getElementById('rabBatasWarningKosong').style.display = 'none';
        batasWarning.style.display = 'flex';
    } else {
        batasWarning.style.display = 'none';
    }

    submitBtn.disabled = plafonLanggar || pelanggaran.length > 0;
    statusKelompokRab(info, total, '.proposal-rab-row');

    return total;
}

let rabIndex = document.querySelectorAll('.proposal-rab-row').length;

function tambahRab(bucket, labelKelompok) {
    var wrap = document.getElementById('rab-wrap');

    var row = document.createElement('div');
    row.className = 'proposal-rab-row';

    row.innerHTML = `
        <div class="rab-kepala">
            <span class="rab-nomor">Komponen</span>
            <button type="button" class="proposal-remove-member" onclick="hapusRab(this)" title="Hapus komponen">
                <i class="bi bi-trash"></i>
            </button>
        </div>
        <div class="rab-field">
            <label>Nama komponen</label>
            <div class="rab-nama-wrap">
                <input type="text" name="rab[${rabIndex}][nama_komponen]" class="proposal-input rab-nama rab-nama-search" autocomplete="off" placeholder="Pilih atau ketik nama komponen">
                <div class="autocomplete-box d-none"></div>
            </div>
            <div class="rab-duplikat d-none"></div>
        </div>
        <div class="rab-detail-wrap">
            <div class="rab-field">
                <label>Satuan</label>
                <select name="rab[${rabIndex}][satuan]" class="proposal-input rab-satuan">
                    <option value="">-- Pilih satuan --</option>
                    @foreach (\App\Models\Proposal::SATUAN_RAB as $opsiSatuan)
                    <option value="{{ $opsiSatuan }}">{{ $opsiSatuan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="rab-field">
                <label>Volume</label>
                <input type="number" name="rab[${rabIndex}][volume]" class="proposal-input rab-volume" placeholder="Contoh: 20" min="0" step="any">
            </div>
            <div class="rab-field">
                <label>Harga satuan (Rp)</label>
                <input type="number" name="rab[${rabIndex}][harga_satuan]" class="proposal-input rab-harga-satuan" placeholder="Contoh: 10000" min="0" step="1">
            </div>
            <div class="rab-field">
                <label>Jumlah (otomatis)</label>
                <input type="number" readonly name="rab[${rabIndex}][jumlah]" class="proposal-input rab-jumlah" placeholder="Volume × harga" title="Dihitung otomatis: volume × harga satuan" min="0" step="1">
            </div>
        </div>
        <div class="rab-field">
            <label>Keterangan (opsional)</label>
            <input type="text" name="rab[${rabIndex}][keterangan]" class="proposal-input rab-keterangan" placeholder="Keterangan tambahan bila ada">
        </div>
    `;

    if (bucket) {
        row.dataset.bucket = bucket;
        var namaBaru = row.querySelector('.rab-nama');
        if (namaBaru && labelKelompok) namaBaru.placeholder = 'Pilih komponen ' + labelKelompok;
    }
    rabIndex++;
    wrap.appendChild(row);

    updateRabButtons();
    return row;
}

function tambahKomponenKelompok(bucket, labelKelompok) {
    var row = tambahRab(bucket, labelKelompok);
    var input = row.querySelector('.rab-nama');
    if (input) input.focus();
}

/* Isi contoh sesuai plafon: contoh dihitung server dari batas +
   pengelompokan setelan admin yang berlaku. Isian lama tidak
   ditimpa tanpa konfirmasi. */
function isiContohRab() {
    var info = skemaTerpilih();
    if (!info || !info.contoh || info.contoh.length === 0) {
        alert('Pilih skema dulu, contoh RAB mengikuti plafon dan aturan skema itu.');
        return;
    }
    var adaIsi = false;
    document.querySelectorAll('.proposal-rab-row').forEach(function(row) {
        var nama = row.querySelector('.rab-nama');
        var jumlah = row.querySelector('.rab-jumlah');
        if ((nama && nama.value.trim() !== '') || (jumlah && parseFloat(jumlah.value) > 0)) adaIsi = true;
    });
    if (adaIsi && !confirm('RAB yang sudah Anda isi akan diganti contoh. Lanjutkan?')) {
        return;
    }
    document.getElementById('rab-wrap').innerHTML = '';
    info.contoh.forEach(function(item) {
        var row = tambahRab(bucketKomponenRab(item.nama_komponen, info.batas), null);
        row.querySelector('.rab-nama').value = item.nama_komponen;
        row.querySelector('.rab-volume').value = 1;
        row.querySelector('.rab-harga-satuan').value = item.jumlah;
        row.querySelector('.rab-jumlah').value = item.jumlah;
        row.querySelector('.rab-keterangan').value = item.keterangan || '';
    });
    hitungTotalRab();
}

function hapusRab(button) {
    var wrap = document.getElementById('rab-wrap');

    if (wrap.querySelectorAll('.proposal-rab-row').length > 1) {
        button.closest('.proposal-rab-row').remove();
    }

    updateRabButtons();
    hitungTotalRab();
}

function updateRabButtons() {
    var wrap = document.getElementById('rab-wrap');
    var rows = wrap.querySelectorAll('.proposal-rab-row');

    rows.forEach(function(row, i) {
        row.querySelector('.proposal-remove-member').disabled = rows.length <= 1;
        var nomor = row.querySelector('.rab-nomor');
        if (nomor) {
            nomor.textContent = 'Komponen ' + (i + 1);
        }
    });
}

document.getElementById('skema_id').addEventListener('change', updateSkemaInfo);
document.getElementById('rab-wrap').addEventListener('input', hitungTotalRab);
document.getElementById('rab-wrap').addEventListener('change', hitungTotalRab);
document.getElementById('rab-wrap').addEventListener('focusout', hitungTotalRab);
// Peringatan RAB basi (uji manual #22): peringatan sempat
// menampilkan hitungan dari "total sementara Rp 9.640.000" (nilai
// tengah-pengetikan) padahal total sudah Rp 10.000.000 — nilai
// akhir masuk tanpa event input (pengisian terprogram memicu
// change, bukan input). Hitung ulang juga pada change (nilai
// ter-commit) dan focusout (fokus keluar dari kolom, sebelum
// klik tombol kirim) supaya peringatan selalu memakai total
// terakhir.

/* Form memakai atribut novalidate (bug #4): validasi browser tidak
   lagi dipakai — validasi dan pesannya berasal dari server. */

/* Autocomplete anggota + nama komponen RAB (F4 uji manual 29 Nov 2026):
   datalist native diganti kotak saran yang dirender JS — mekanisme yang
   sama dengan pencarian reviewer di /proposal-perlu-direview, yang
   terbukti menampilkan saran di browser penguji ("reviewer" → "Reviewer
   Proposal"). Datalist di form ini TIDAK pernah menampilkan saran di uji
   itu (ketik "reviewer"/"dos" di Nama anggota dan "honor" di Nama
   komponen → kosong, ditunggu 3 detik), padahal wiring server-nya benar
   (D1): controller mengirim $all_dosen + $daftarKomponenRab dan id
   datalist cocok dengan atribut list. Karena penyebab di sisi browser
   tidak bisa dibuktikan dari kode, mekanismenya diganti ke kotak saran
   — bukan menebak perbaikan datalist. Datalist dihapus agar tidak ada
   dua popup saran sekaligus. Validasi server (Rule::in daftar komponen
   RAB) tidak berubah; input tetap mengirim teks nama seperti dulu. */

const ANGGOTA_SEARCH_URL = "{{ route('admin.proposal.search-reviewer') }}";
const DAFTAR_KOMPONEN_RAB = @json($daftarKomponenRab);

function buatItemSaran(nama, sub, onPilih) {
    var div = document.createElement('div');
    div.className = 'autocomplete-item';
    var namaEl = document.createElement('div');
    namaEl.className = 'fw-bold';
    namaEl.style.fontSize = '12px';
    namaEl.textContent = nama;
    div.appendChild(namaEl);
    if (sub) {
        var subEl = document.createElement('div');
        subEl.className = 'text-muted';
        subEl.style.fontSize = '10px';
        subEl.textContent = sub;
        div.appendChild(subEl);
    }
    div.addEventListener('click', onPilih);
    return div;
}

function isiKotakSaran(box, items, onPilih) {
    box.innerHTML = '';
    if (items.length === 0) {
        var kosong = document.createElement('div');
        kosong.className = 'autocomplete-item text-muted small text-center';
        kosong.textContent = 'Tidak ditemukan';
        box.appendChild(kosong);
    } else {
        items.forEach(function (item) {
            box.appendChild(buatItemSaran(item.nama, item.sub, function () { onPilih(item); }));
        });
    }
    box.classList.remove('d-none');
}

/* Anggota: cari nama lewat endpoint yang sama dengan pencarian reviewer
   (ProposalReviewerController@search) dengan roles=pengaju,reviewer —
   populasi anggota tim menurut resolveAnggota. Delegasi di #anggota-wrap
   supaya baris yang ditambah tambahAnggota() ikut jalan. */
document.getElementById('anggota-wrap').addEventListener('input', function (e) {
    var input = e.target.closest('.anggota-search');
    if (!input) return;
    var box = input.parentElement.querySelector('.autocomplete-box');
    var infoEl = input.parentElement.querySelector('.anggota-info');
    // Mengetik ulang menghapus info anggota sebelumnya (E3).
    if (infoEl) infoEl.classList.add('d-none');
    var query = input.value.trim();
    if (query.length < 2) {
        box.classList.add('d-none');
        return;
    }
    fetch(ANGGOTA_SEARCH_URL + '?q=' + encodeURIComponent(query) + '&roles=pengaju,reviewer')
        .then(function (res) {
            if (!res.ok) {
                box.classList.add('d-none');
                return [];
            }
            return res.json();
        })
        .then(function (data) {
            isiKotakSaran(box, data.map(function (u) {
                // E2/E3 (Batch 1): saran menampilkan fakultas/unit +
                // status personel (jabatan) + nomor identitas yang
                // cocok (NIDN/NIDK/NIP), supaya pengusul yakin
                // memilih orang yang tepat.
                var identitas = [u.nidn, u.nidk, u.nip].filter(function (v) { return !!v; }).join(' / ');
                var sub = [u.penempatan, u.jabatan, identitas].filter(function (v) { return !!v; }).join(' • ') || null;
                return { nama: u.name, sub: sub, nilai: u.name, info: sub };
            }), function (item) {
                input.value = item.nilai;
                box.classList.add('d-none');
                // E3 (Batch 1): setelah anggota dipilih, tampilkan
                // fakultas/unit + status personel di bawah input.
                if (infoEl) {
                    if (item.info) {
                        infoEl.textContent = item.info;
                        infoEl.classList.remove('d-none');
                    } else {
                        infoEl.classList.add('d-none');
                    }
                }
            });
        })
        .catch(function () { box.classList.add('d-none'); });
});

/* Nama komponen RAB: daftarnya tetap (14 bawaan + kustom dari setelan),
   jadi difilter lokal dari DAFTAR_KOMPONEN_RAB — tanpa fetch. Cocokkan
   substring tanpa peduli huruf besar/kecil ("honor" → "Honorarium").
   focusin menampilkan semua pilihan supaya nama yang diizinkan bisa
   ditemukan tanpa menebak (Rule::in menolak nama di luar daftar). */
function saranRab(input) {
    var box = input.parentElement.querySelector('.autocomplete-box');
    var query = input.value.trim().toLowerCase();
    /* Komponen yang sudah dipilih di kartu lain tidak ditawarkan
       lagi (16 Des 2026) supaya tidak terpilih dua kali. */
    var sudahDipilih = {};
    document.querySelectorAll('.proposal-rab-row .rab-nama').forEach(function (lain) {
        if (lain !== input && lain.value.trim() !== '') {
            sudahDipilih[lain.value.trim().toLowerCase()] = true;
        }
    });
    var baris = input.closest('.proposal-rab-row');
    var bucketBaris = baris ? baris.dataset.bucket : null;
    var infoSaran = skemaTerpilih();
    var batasSaran = (infoSaran && infoSaran.batas) ? infoSaran.batas : BATAS_RAB_AWAL;
    var cocok = DAFTAR_KOMPONEN_RAB.filter(function (nama) {
        return nama.toLowerCase().indexOf(query) !== -1
            && !sudahDipilih[nama.toLowerCase()]
            && (!bucketBaris || bucketKomponenRab(nama, batasSaran) === bucketBaris);
    });
    isiKotakSaran(box, cocok.map(function (nama) {
        return { nama: nama, sub: labelBucketRab(nama), nilai: nama };
    }), function (item) {
        input.value = item.nilai;
        box.classList.add('d-none');
        hitungTotalRab();
    });
}
document.getElementById('rab-wrap').addEventListener('input', function (e) {
    var input = e.target.closest('.rab-nama-search');
    if (input) saranRab(input);
});
document.getElementById('rab-wrap').addEventListener('focusin', function (e) {
    var input = e.target.closest('.rab-nama-search');
    if (input) saranRab(input);
});

/* Tutup semua kotak saran saat klik di luar input/kotak. */
document.addEventListener('click', function (e) {
    if (!e.target.closest('.autocomplete-box')
        && !e.target.classList.contains('anggota-search')
        && !e.target.classList.contains('rab-nama-search')) {
        document.querySelectorAll('.autocomplete-box').forEach(function (box) {
            box.classList.add('d-none');
        });
    }
});

/* Inisialisasi tampilan skema & total saat halaman dimuat (termasuk old input). */
updateSkemaInfo();
updateRabButtons();
</script>

@endsection

@section('styles')
<style>

/* ===========================
   PROPOSAL CREATE
=========================== */

.proposal-create-page {
    max-width: 1050px;
    margin: 0 auto;
    padding: 10px 2px 35px;
    color: #24382e;
}

/* Header */

.proposal-create-header {
    background: linear-gradient(135deg, #e4f3e9, #f4faf6);
    border: 1px solid #d4e9db;
    border-radius: 20px;
    padding: 30px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 22px;
}

.proposal-create-label {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.4px;
    color: #46805f;
    margin-bottom: 10px;
}

.proposal-create-label i {
    margin-right: 5px;
}

.proposal-create-header h2 {
    font-size: 26px;
    font-weight: 800;
    color: #20563c;
    margin-bottom: 10px;
}

.proposal-create-header p {
    font-size: 14px;
    color: #61796b;
    margin: 0;
    max-width: 650px;
    line-height: 1.7;
}

.proposal-create-header-icon {
    width: 90px;
    height: 90px;
    border-radius: 24px;
    background: rgba(255,255,255,.65);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #39805a;
    font-size: 42px;
    flex-shrink: 0;
}

/* Info box */

.proposal-limit-info {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    background: #fff;
    border: 1px solid #dcebe1;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 25px;
}

.proposal-limit-icon {
    width: 42px;
    height: 42px;
    border-radius: 13px;
    background: #e8f4ed;
    color: #39805a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.proposal-limit-info h6 {
    font-weight: 800;
    font-size: 14px;
    color: #345b43;
    margin-bottom: 6px;
}

.proposal-limit-info p {
    font-size: 13px;
    color: #718078;
    line-height: 1.7;
    margin: 0;
}

/* Error */

.proposal-alert-error {
    background: #fff1f1;
    border: 1px solid #f2d1d1;
    color: #a33e3e;
    padding: 16px 20px;
    border-radius: 14px;
    margin-bottom: 20px;
    display: flex;
    gap: 12px;
    align-items: flex-start;
    font-size: 13px;
}

.proposal-alert-error > i {
    font-size: 20px;
    flex-shrink: 0;
}

/* Form cards */

.proposal-form-card {
    background: #fff;
    border: 1px solid #e7eee9;
    border-radius: 20px;
    /* clip, bukan hidden: hidden membuat scroll container dan
       merusak position:sticky ringkasan RAB di dalam kartu. */
    overflow: clip;
    margin-bottom: 22px;
    box-shadow: 0 4px 16px rgba(32, 86, 60, .035);
}

.proposal-form-card-header {
    padding: 23px 25px;
    border-bottom: 1px solid #edf1ee;
    display: flex;
    align-items: center;
    gap: 15px;
}

.proposal-form-number {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    background: #e7f4ec;
    color: #39805a;
    font-size: 14px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.proposal-form-card-header h4 {
    font-size: 17px;
    font-weight: 800;
    color: #294736;
    margin-bottom: 5px;
}

.proposal-form-card-header p {
    font-size: 12px;
    color: #8a968e;
    margin: 0;
}

.proposal-form-card-body {
    padding: 25px;
}

/* Field */

.proposal-field {
    margin-bottom: 23px;
}

.proposal-field:last-child {
    margin-bottom: 0;
}

.proposal-field label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #354c3d;
    margin-bottom: 9px;
}

.required-mark {
    color: #dc5555;
}

.proposal-input {
    width: 100%;
    border: 1px solid #dfe8e2;
    border-radius: 12px;
    background: #fff;
    color: #344b3c;
    padding: 13px 15px;
    font-size: 13px;
    outline: none;
    transition: .2s ease;
    font-family: inherit;
}

.proposal-input:focus {
    border-color: #70a987;
    box-shadow: 0 0 0 3px rgba(112,169,135,.12);
}

.proposal-input::placeholder {
    color: #a3aea6;
}

/* Jumlah RAB otomatis (8 Des 2026): hanya diisi JS dari volume x
   harga satuan (hitungTotalRab) — readonly supaya tidak bisa diketik
   manual; abu-abu supaya jelas bukan isian. readonly tetap ikut
   ter-submit, tidak seperti disabled. */
.proposal-input.rab-jumlah[readonly] {
    background-color: #e9ecef;
    color: #6c757d;
    cursor: not-allowed;
}

/* Tautan template proposal (8 Des 2026): di bawah kotak unggah.
   Kolom flex gap-2 (rapikan tampilan 8 Des 2026): tanpa jarak,
   kedua tautan menempel saat keduanya tampil. */
.proposal-template-links {
    margin-top: 12px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.proposal-template-links a {
    color: #2e7d32;
    font-weight: 600;
}

.proposal-field textarea {
    resize: vertical;
    min-height: 100px;
}

.proposal-field small {
    display: block;
    margin-top: 8px;
    color: #8b9890;
    font-size: 11px;
    line-height: 1.6;
}

/* Icon input */

.proposal-input-icon {
    position: relative;
}

.proposal-input-icon > i {
    position: absolute;
    top: 50%;
    left: 15px;
    transform: translateY(-50%);
    color: #7b9b86;
    font-size: 16px;
    z-index: 2;
}

.proposal-input-icon .proposal-input {
    padding-left: 43px;
}

.proposal-input-icon select {
    appearance: auto;
}

/* Team */

.proposal-team-info {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    background: #f5faf6;
    border: 1px solid #e3eee6;
    border-radius: 12px;
    padding: 14px 16px;
    color: #688073;
    font-size: 12px;
    line-height: 1.7;
    margin-bottom: 20px;
}

.proposal-team-info i {
    color: #4b8a62;
    font-size: 17px;
    flex-shrink: 0;
}

.proposal-member-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
}

.proposal-member-number {
    width: 43px;
    height: 43px;
    border-radius: 12px;
    background: #f0f5f2;
    color: #62806c;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.proposal-member-row .proposal-input {
    flex: 1;
    min-width: 0;
}

.anggota-input-wrap {
    flex: 1;
    min-width: 0;
    position: relative;
}

.rab-nama-wrap {
    position: relative;
}

.proposal-rab-row .rab-nama-wrap .rab-nama {
    width: 100%;
}

/* Kotak saran autocomplete anggota + RAB (F4) — pola yang sama dengan
   /proposal-perlu-direview. */
.autocomplete-box {
    border: 1px solid #e2e8f0;
    max-height: 200px;
    overflow-y: auto;
    position: absolute;
    z-index: 1050;
    background: #fff;
    width: max-content;
    min-width: 100%;
    max-width: 340px;
    border-radius: 8px;
    box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
    margin-top: 2px;
    text-align: left;
}

.autocomplete-item {
    padding: 10px 12px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
}

.autocomplete-item:hover {
    background: #f8fafc;
}

.proposal-remove-member {
    width: 43px;
    height: 43px;
    border: 1px solid #f0dada;
    border-radius: 12px;
    background: #fff;
    color: #c46b6b;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: .2s;
    flex-shrink: 0;
}

.proposal-remove-member:hover:not(:disabled) {
    background: #fff0f0;
    border-color: #e7bcbc;
}

.proposal-remove-member:disabled {
    opacity: .35;
    cursor: not-allowed;
}

.proposal-add-member {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 11px 16px;
    border: 1px dashed #87b59a;
    background: #f7fbf8;
    color: #39805a;
    font-size: 13px;
    font-weight: 700;
    border-radius: 12px;
    cursor: pointer;
    transition: .2s;
}

.proposal-add-member:hover {
    background: #eaf5ee;
    border-color: #57946f;
}

/* Upload */

.proposal-upload-box {
    border: 2px dashed #c8dfd0;
    border-radius: 18px;
    background: #f8fbf9;
    padding: 35px 20px;
    text-align: center;
}

.proposal-upload-icon {
    width: 72px;
    height: 72px;
    border-radius: 20px;
    background: #e6f4eb;
    color: #39805a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 34px;
    margin: 0 auto 17px;
}

.proposal-upload-box h5 {
    font-size: 16px;
    font-weight: 800;
    color: #345b43;
    margin-bottom: 7px;
}

.proposal-upload-box > p {
    font-size: 12px;
    color: #87938b;
    margin-bottom: 20px;
}

.proposal-upload-box input[type="file"] {
    display: none;
}

.proposal-upload-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    background: #28764d;
    color: #fff;
    padding: 12px 22px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.proposal-upload-button:hover {
    background: #205d3c;
}

.proposal-file-name {
    margin: 17px auto 0;
    padding: 12px 15px;
    border: 1px solid #e5ece7;
    background: #fff;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    color: #89958d;
    font-size: 12px;
    max-width: 500px;
    overflow-wrap: anywhere;
}

.proposal-file-name i {
    font-size: 17px;
}

.proposal-file-name.selected {
    color: #39805a;
    background: #f1f8f3;
    border-color: #cce3d4;
}

.proposal-upload-requirements {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 20px;
}

.proposal-upload-requirements div {
    font-size: 11px;
    color: #7d8c82;
}

.proposal-upload-requirements i {
    color: #4d9668;
    margin-right: 5px;
}

/* Skema info & RAB */

.proposal-skema-info {
    margin-top: 12px;
    padding: 14px 16px;
    background: #f5faf6;
    border: 1px solid #e3eee6;
    border-radius: 12px;
    font-size: 12px;
    color: #688073;
    line-height: 1.7;
}

/* Kartu per komponen RAB (16 Des 2026): urutan isian mengikuti
   cara mengisi — nama komponen, satuan, volume, harga satuan,
   jumlah otomatis, lalu keterangan. Tiap kolom berlabel supaya
   tidak perlu menebak dari placeholder. */
.proposal-rab-row {
    border: 1px solid #dce8df;
    border-radius: 14px;
    padding: 14px 16px;
    margin-bottom: 14px;
    background: #fbfdfc;
}

.rab-kepala {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.rab-nomor {
    font-size: 13px;
    font-weight: 700;
    color: #216b45;
}

.rab-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin-bottom: 10px;
}

.rab-field > label {
    font-size: 12px;
    font-weight: 600;
    color: #4a5d50;
}

.proposal-rab-row .rab-detail-wrap {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
}

.proposal-rab-row .rab-detail-wrap .rab-field {
    margin-bottom: 10px;
    min-width: 0;
}

.proposal-rab-row .rab-jumlah {
    background: #eef6f1;
    font-weight: 700;
    color: #20563c;
}

.rab-kelompok-tabel {
    font-size: 13px;
    --bs-table-bg: transparent;
}

.rab-kelompok-tabel th {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .4px;
    color: #6c7a6e;
    border-bottom: 2px solid #dce8df;
    white-space: nowrap;
}

.rab-kelompok-tabel td {
    border-bottom: 1px dashed #e2ece4;
    padding-top: 8px;
    padding-bottom: 8px;
}

.rab-kelompok-tabel tbody tr:last-child td {
    border-bottom: none;
}

.rab-kelompok-batas {
    display: inline-block;
    padding: 1px 8px;
    background: #eef6f1;
    border: 1px solid #cfe3d6;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
    color: #216b45;
    white-space: nowrap;
}

.rab-duplikat {
    margin-top: 6px;
    padding: 8px 12px;
    background: #eef6f1;
    border: 1px solid #cfe3d6;
    border-radius: 10px;
    color: #33523f;
    font-size: 12px;
    line-height: 1.6;
}

@media (max-width: 768px) {
    .proposal-rab-row .rab-detail-wrap {
        grid-template-columns: repeat(2, 1fr);
    }
}

.proposal-rab-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 18px;
    padding: 14px 16px;
    background: #f0f5f2;
    border-radius: 12px;
    font-size: 13px;
    color: #354c3d;
}

.proposal-rab-total strong {
    font-size: 16px;
    color: #20563c;
}

/* Kotak saran RAB (16 Des 2026): hijau lembut, bukan kuning —
   isinya rekomendasi sederhana, bukan peringatan keras. */
.proposal-rab-warning {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    margin-top: 12px;
    padding: 14px 16px;
    background: #eef6f1;
    border: 1px solid #cfe3d6;
    border-radius: 12px;
    color: #33523f;
    font-size: 12px;
    line-height: 1.7;
}

.proposal-draft-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 13px 20px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    background: #fff;
    border: 1px solid #87b59a;
    color: #28764d;
    cursor: pointer;
    transition: .2s ease;
}

.proposal-draft-button:hover {
    background: #eaf5ee;
}

.proposal-submit-button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

/* Footer */

.proposal-form-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 25px;
}

.proposal-cancel-button,
.proposal-submit-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 13px 20px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s ease;
}

.proposal-cancel-button {
    background: #fff;
    border: 1px solid #e0e8e2;
    color: #718078;
}

.proposal-cancel-button:hover {
    background: #f5f8f6;
    color: #345b43;
}

.proposal-submit-button {
    background: #28764d;
    border: 1px solid #28764d;
    color: #fff;
    cursor: pointer;
}

.proposal-submit-button:hover {
    background: #205d3c;
    border-color: #205d3c;
}

/* Responsive */

@media (max-width: 768px) {

    .proposal-create-header {
        padding: 22px;
    }

    .proposal-create-header h2 {
        font-size: 22px;
    }

    .proposal-create-header-icon {
        display: none;
    }

    .proposal-form-card-header {
        padding: 20px;
    }

    .proposal-form-card-body {
        padding: 20px;
    }

    .proposal-member-row {
        gap: 8px;
    }

    .proposal-member-number,
    .proposal-remove-member {
        width: 38px;
        height: 38px;
    }
}

@media (max-width: 576px) {

    .proposal-create-page {
        padding-left: 0;
        padding-right: 0;
    }

    .proposal-limit-info {
        padding: 16px;
    }

    .proposal-form-card-header {
        gap: 12px;
    }

    .proposal-form-number {
        width: 40px;
        height: 40px;
    }

    .proposal-form-card-header h4 {
        font-size: 15px;
    }

    .proposal-form-card-body {
        padding: 17px;
    }

    .proposal-upload-box {
        padding: 25px 15px;
    }

    .proposal-upload-requirements {
        gap: 10px;
        flex-direction: column;
    }

    .proposal-form-footer {
        flex-direction: column-reverse;
        align-items: stretch;
    }

    .proposal-cancel-button,
    .proposal-submit-button,
    .proposal-draft-button {
        width: 100%;
    }

    .proposal-rab-row {
        flex-wrap: wrap;
    }

    .proposal-rab-row .rab-nama-wrap {
        flex: 1 1 100%;
    }

    .proposal-rab-row .rab-jumlah {
        flex: 1 1 120px;
    }

    /* Pembungkus keterangan + hapus ikut aturan dasar (flex 2 1 240px):
       di layar sempit ia berbagi baris dengan jumlah bila muat, atau
       turun utuh ke baris berikut bila tidak. */
}


.rab-kelompok { border:1px solid #dce8df; border-radius:12px; padding:12px 14px; margin-bottom:10px; background:#fbfdfb; }
.rab-kelompok-kepala { display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; }
.rab-kelompok-status { font-size:12px; color:#33523f; margin-top:6px; }
.rab-kelompok-bar { height:8px; background:#e4efe7; border-radius:999px; overflow:hidden; margin-top:6px; }
.rab-kelompok-bar > div { height:100%; background:#2e7d32; border-radius:999px; transition:width .2s; }
.rab-ringkasan { position:sticky; top:86px; z-index:50; box-shadow:0 6px 18px rgba(32,86,60,.12); background:#eef6f1; border:1px solid #cfe3d6; border-radius:12px; padding:10px 14px; margin-bottom:12px; font-size:13px; color:#20563c; }
</style>
@endsection
