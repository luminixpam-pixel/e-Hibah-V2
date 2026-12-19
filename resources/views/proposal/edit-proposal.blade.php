@extends('layouts.app')

@section('content')

 @if ($errors->any())
                    <div class="alert alert-danger">{{ implode('', $errors->all(':message')) }}</div>
                @endif

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
                  @if ($errors->any())
                    <div class="alert alert-danger">{{ implode('', $errors->all(':message')) }}</div>
                @endif

            {{-- Card Header & Container --}}
            <div class="card border-0 shadow-sm" style="border-radius: 20px; overflow: clip;">
                <div class="card-header p-4 border-0" style="background-color: #fff9c4;">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm"
                             style="background-color: #fbc02d; width: 45px; height: 45px;">
                            <i class="bi bi-pencil-square text-white fs-4"></i>
                        </div>
                        <div class="ms-3">
                            <h4 class="mb-0 fw-bold" style="color: #827717;">Edit & Revisi Proposal</h4>
                            <p class="text-muted small mb-0">Perbarui informasi proposal Anda di sini</p>
                        </div>
                    </div>
                </div>


                <div class="card-body p-4 p-md-5 bg-white">
                    {{-- Alert untuk Error --}}
                    @if(session('error'))
                        <div class="alert alert-danger border-0 shadow-sm" style="border-radius: 12px;">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                        </div>
                    @endif

                    {{-- Peringatan dinamis bila pengaju diblokir tanggungan/blacklist
                         (bug #6): tampil sebelum mengirim, bukan hanya spanduk statis. --}}
                    @if (! empty($peringatanTanggungan ?? null))
                        <div class="alert alert-danger border-0 shadow-sm" style="border-radius: 12px;">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i> <strong>Pengajuan diblokir:</strong> {{ $peringatanTanggungan }}
                        </div>
                    @endif

                    {{-- novalidate (bug #4): validasi native browser memblokir
                         submit sebelum request sampai ke server, sehingga
                         pesan validasi Indonesia dari server tidak pernah
                         tampil. Validasi tetap berjalan di server. --}}
                        @if (empty(auth()->user()->nama_lengkap))
        <div class="modal fade" id="modalNamaLengkap" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 16px;">
                    <form method="POST" action="{{ route('profile.nama-lengkap') }}">
                        @csrf
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold" style="color: #216b45;">
                                <i class="bi bi-person-badge me-2"></i>Lengkapi Nama Lengkap
                            </h5>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted small mb-3">
                                Sebelum melanjutkan, isi dulu nama lengkap Anda sesuai dokumen resmi.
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

<form action="{{ route('proposal.update', $proposal->id) }}" method="POST" enctype="multipart/form-data" novalidate id="editProposalForm">
                        @csrf
                    @method('PUT')

                     {{-- Input Hidden yang sangat penting agar validasi tidak gagal --}}
                    <input type="hidden" name="fakultas_prodi" value="{{ $proposal->fakultas_prodi }}">

                        <div class="row g-4">
                            {{-- NAMA KETUA --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-secondary">Nama Ketua</label>
                                <div class="input-group">
                                    <span class="input-group-text border-0 bg-light"><i class="bi bi-person-fill"></i></span>
                                    {{-- Batch 1b: tampilkan nama PEMILIK proposal,
                                         bukan nama akun login — bila admin mengedit
                                         proposal orang lain, field ini sebelumnya
                                         menampilkan nama admin (dan update() ikut
                                         menyimpannya sebagai nama ketua). --}}
                                    <input type="text" name="nama_ketua" class="form-control border-0 bg-light"
                                           value="{{ auth()->user()->nama_lengkap ?: $proposal->nama_ketua }}" readonly title="Diambil dari nama lengkap di profil, tidak bisa diubah di sini" style="border-radius: 0 10px 10px 0;">
                                </div>
                                <small class="text-muted ms-1">Diambil dari nama lengkap di profil Anda</small>
                            </div>

                            {{-- BIAYA (total RAB — dihitung otomatis dari rincian di bawah) --}}
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-secondary">Estimasi Biaya (Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text border-0 bg-light" style="color: #2e7d32;"><b>Rp</b></span>
                                    <input type="text" id="biaya_display" class="form-control border-0 bg-light"
                                           value="{{ number_format($proposal->biaya, 0, ',', '.') }}" readonly title="Dihitung otomatis dari rincian RAB di bawah"
                                           style="border-radius: 0 10px 10px 0; font-weight: bold; color: #2e7d32;">
                                    <input type="hidden" name="biaya" id="biaya_real" value="{{ $proposal->biaya }}">
                                </div>
                                <small class="text-muted ms-1">Total dari rincian RAB di bawah</small>
                            </div>

                            {{-- JUDUL PROPOSAL --}}
                            <div class="col-12">
                                <label class="form-label fw-bold text-secondary">Judul Proposal</label>
                                <textarea name="judul" class="form-control border-0 bg-light p-3" rows="2"
                                          style="border-radius: 12px;" placeholder="Masukkan judul lengkap...">{{ old('judul', $proposal->judul) }}</textarea>
                            </div>

                            {{-- SKEMA --}}
                            <div class="col-12">
                                <label class="form-label fw-bold text-secondary">Skema Hibah</label>
                                <select name="skema_id" id="skema_id" class="form-control border-0 bg-light p-3" style="border-radius: 12px;">
                                    <option value="">Pilih Skema...</option>
                                    @foreach($list_skema as $s)
                                        @php $trackSkemaOpsi = \App\Models\Setting::trackDariKategori($s->kategori); @endphp
                                        <option value="{{ $s->id }}" data-track="{{ $trackSkemaOpsi }}" {{ old('skema_id', $proposal->skema_id) == $s->id ? 'selected' : '' }}>
                                            {{ $s->label() }} — Plafon Rp {{ number_format($s->plafonBulat(), 0, ',', '.') }}@if ($trackSkemaOpsi === 'pkm' && ($periodeAktif ?? null) && $periodeAktif->track !== 'semua' && $periodeAktif->track !== 'pkm'){{ ' (DRAF — belum dibuka)' }}@endif
                                        </option>
                                    @endforeach
                                </select>
                                <div id="skemaInfo" class="mt-2 p-3 rounded-4 border bg-light-subtle small text-muted" style="display: none;">
                                    <div><strong>Plafon:</strong> <span id="skemaPlafon"></span></div>
                                    <div id="skemaBatasTim"></div>
                                    <div id="skemaDeskripsi"></div>
                                    <div id="skemaSyarat"></div>
                                </div>
                            </div>

                            {{-- Target Luaran (F1, Batch 1, revisi
                                 pasca-demo LPPM 7 Des 2026): wajib
                                 dipilih sebelum pengajuan dikirim,
                                 boleh dikosongkan bila masih draft. --}}
                            <div class="col-12">
                                <label class="form-label fw-bold text-secondary">Target Luaran <span class="text-danger">*</span></label>
                                <select name="target_luaran" class="form-control border-0 bg-light p-3" style="border-radius: 12px;">
                                    <option value="" disabled {{ old('target_luaran', $proposal->target_luaran) ? '' : 'selected' }}>Pilih target luaran...</option>
                                    @foreach(\App\Models\Proposal::TARGET_LUARAN as $kelompok => $pilihan)
                                        <optgroup label="{{ $kelompok }}">
                                            @foreach($pilihan as $nilai)
                                                <option value="{{ $nilai }}" {{ old('target_luaran', $proposal->target_luaran) == $nilai ? 'selected' : '' }}>{{ $nilai }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <small class="text-muted ms-1">Wajib dipilih sebelum pengajuan dikirim; boleh dikosongkan bila masih disimpan sebagai draft.</small>
                            </div>

                            {{-- Data PkM (Tier 2, Tugas C): hanya tampil bila
                                 skema PkM dipilih (diatur JS updateSkemaInfo).
                                 Wajib saat kirim pengajuan PkM, boleh kosong
                                 saat draft. Sumber: DRAF Panduan Hibah
                                 Internal PkM UY 2027 (Rev 25 Nov 2026) —
                                 status DRAF, belum final. --}}
                            <div class="col-12" id="seksiPkm" style="display: none;">
                                <div class="p-3 rounded-4 border border-light-subtle bg-light-subtle">
                                    <label class="form-label fw-bold text-secondary">Data Pengabdian (PkM)</label>
                                    <p class="small text-muted">Wajib diisi bila mengajukan skema PkM. Mitra wajib melampirkan surat kesediaan; mahasiswa dilibatkan secara substantif; tiap dosen maksimal 2 usulan PkM per periode.</p>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-secondary">Jalur Koordinasi *</label>
                                            <select name="jalur_koordinasi" class="form-control border-0 bg-light p-3" style="border-radius: 12px;">
                                                <option value="" disabled {{ old('jalur_koordinasi', $proposal->jalur_koordinasi) ? '' : 'selected' }}>Pilih jalur koordinasi...</option>
                                                @foreach(\App\Models\Proposal::JALUR_KOORDINASI as $jalur)
                                                    <option value="{{ $jalur }}" {{ old('jalur_koordinasi', $proposal->jalur_koordinasi) == $jalur ? 'selected' : '' }}>{{ $jalur }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-secondary">Nama Mitra *</label>
                                            <input type="text" name="mitra_nama" class="form-control border-0 bg-light p-3" style="border-radius: 12px;" value="{{ old('mitra_nama', $proposal->mitra_nama) }}" placeholder="Nama mitra" maxlength="255">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-bold text-secondary">Kontribusi Mitra *</label>
                                            <textarea name="mitra_kontribusi" class="form-control border-0 bg-light p-3" rows="2" style="border-radius: 12px;" placeholder="Jelaskan kontribusi mitra (tempat, peserta, data baseline, ...).">{{ old('mitra_kontribusi', $proposal->mitra_kontribusi) }}</textarea>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-bold text-secondary">Surat Kesediaan Mitra *</label>
                                            <input type="file" name="surat_mitra" class="form-control border-0 bg-light p-3" style="border-radius: 12px;" accept=".pdf,.doc,.docx">
                                            <small class="text-muted">Format PDF/DOC/DOCX, maks 8 MB. Kosongkan bila tidak ingin mengganti surat yang sudah tersimpan.</small>
                                            @if($proposal->surat_mitra_path)
                                                <p class="mt-2 small mb-0" style="color: #2e7d32;">
                                                    <span class="badge bg-success-subtle text-success">Surat tersimpan:</span>
                                                    {{ basename($proposal->surat_mitra_path) }}
                                                </p>
                                            @endif
                                            @php $suratMitraTersimpan = old('surat_mitra_tersimpan', session('surat_mitra_tersimpan')); @endphp
                                            @if ($suratMitraTersimpan)
                                                <p class="mt-2 small mb-0" style="color: #2e7d32;">
                                                    <span class="badge bg-success-subtle text-success">Surat baru sudah diunggah:</span>
                                                    {{ basename($suratMitraTersimpan) }} — akan menggantikan surat saat ini bila disimpan.
                                                </p>
                                                <input type="hidden" name="surat_mitra_tersimpan" value="{{ $suratMitraTersimpan }}">
                                            @endif
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-secondary">SDG *</label>
                                            <input type="text" name="sdg" class="form-control border-0 bg-light p-3" style="border-radius: 12px;" value="{{ old('sdg', $proposal->sdg) }}" placeholder="Mis. SDG 3 – Kehidupan Sehat dan Sejahtera" maxlength="255">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-secondary">Target SDG *</label>
                                            <input type="text" name="sdg_target" class="form-control border-0 bg-light p-3" style="border-radius: 12px;" value="{{ old('sdg_target', $proposal->sdg_target) }}" placeholder="Mis. Target 3.4" maxlength="500">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-bold text-secondary">Tema Unggulan Roadmap *</label>
                                            <select name="tema_unggulan" class="form-control border-0 bg-light p-3" style="border-radius: 12px;">
                                                <option value="" disabled {{ old('tema_unggulan', $proposal->tema_unggulan) ? '' : 'selected' }}>Pilih tema unggulan...</option>
                                                @foreach(\App\Models\Proposal::TEMA_UNGGULAN as $tema)
                                                    <option value="{{ $tema }}" {{ old('tema_unggulan', $proposal->tema_unggulan) == $tema ? 'selected' : '' }}>{{ $tema }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-secondary">Jumlah Mahasiswa yang Dilibatkan *</label>
                                            <input type="number" name="mahasiswa_jumlah" class="form-control border-0 bg-light p-3" style="border-radius: 12px;" value="{{ old('mahasiswa_jumlah', $proposal->mahasiswa_jumlah) }}" placeholder="Jumlah mahasiswa" min="1" step="1">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-secondary">Peran Mahasiswa *</label>
                                            <textarea name="mahasiswa_peran" class="form-control border-0 bg-light p-3" rows="2" style="border-radius: 12px;" placeholder="Jelaskan peran substantif mahasiswa.">{{ old('mahasiswa_peran', $proposal->mahasiswa_peran) }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- RAB --}}
                            <div class="col-12">
                                <div class="p-3 rounded-4 border border-light-subtle bg-light-subtle">
                                    <label class="form-label fw-bold text-secondary d-flex justify-content-between align-items-center">
                                        Rincian Biaya (RAB)
                                    </label>

                                    {{-- Daftar nama komponen RAB yang diizinkan,
                                         dikelompokkan per bucket beserta batasnya
                                         (T4 uji manual regresi #12): dirender
                                         server dari Setting::batasRab() untuk
                                         track skema pertama di dropdown; JS
                                         renderDaftarKomponenRab() memperbaruinya
                                         dari SKEMA_INFO[skema].batas saat skema
                                         diganti. --}}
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

                                    @php
                                        $rabRows = old('rab', $proposal->rabItems->toArray());
                                        if (empty($rabRows)) $rabRows = [['nama_komponen' => '', 'jumlah' => '', 'keterangan' => '']];
                                    @endphp

                                    <div id="rab-container">
                                        @foreach($rabRows as $i => $item)
                                            <div class="rab-row rab-kartu">
                                                <div class="rab-kepala">
                                                    <span class="rab-nomor">Komponen {{ $i + 1 }}</span>
                                                    <button type="button" class="btn btn-danger-soft remove-rab" style="border-radius: 10px; width: 45px;" title="Hapus komponen">
                                                        <i class="bi bi-trash3-fill"></i>
                                                    </button>
                                                </div>
                                                <div class="rab-field">
                                                    <label>Nama komponen</label>
                                                    <div class="position-relative">
                                                        <input type="text" name="rab[{{ $i }}][nama_komponen]" class="form-control border-0 shadow-sm rab-nama rab-nama-search"
                                                               autocomplete="off"
                                                               value="{{ $item['nama_komponen'] ?? '' }}" placeholder="Pilih atau ketik nama komponen" style="border-radius: 10px;">
                                                        <div class="autocomplete-box d-none"></div>
                                                    </div>
                                                    <div class="rab-duplikat d-none"></div>
                                                </div>
                                                <div class="rab-detail-wrap">
                                                    <div class="rab-field">
                                                        <label>Satuan</label>
                                                        <select name="rab[{{ $i }}][satuan]" class="form-control border-0 shadow-sm rab-satuan" style="border-radius: 10px;">
                                                            <option value="">-- Pilih satuan --</option>
                                                            @foreach (\App\Models\Proposal::SATUAN_RAB as $opsiSatuan)
                                                                <option value="{{ $opsiSatuan }}" @selected(($item['satuan'] ?? '') === $opsiSatuan)>{{ $opsiSatuan }}</option>
                                                            @endforeach
                                                            @if (! empty($item['satuan']) && ! in_array($item['satuan'], \App\Models\Proposal::SATUAN_RAB, true))
                                                                <option value="{{ $item['satuan'] }}" selected>{{ $item['satuan'] }} (nilai lama)</option>
                                                            @endif
                                                        </select>
                                                    </div>
                                                    <div class="rab-field">
                                                        <label>Volume</label>
                                                        <input type="number" name="rab[{{ $i }}][volume]" class="form-control border-0 shadow-sm rab-volume"
                                                               value="{{ $item['volume'] ?? '' }}" placeholder="Contoh: 20" min="0" step="any" style="border-radius: 10px;">
                                                    </div>
                                                    <div class="rab-field">
                                                        <label>Harga satuan (Rp)</label>
                                                        <input type="number" name="rab[{{ $i }}][harga_satuan]" class="form-control border-0 shadow-sm rab-harga-satuan"
                                                               value="{{ $item['harga_satuan'] ?? '' }}" placeholder="Contoh: 10000" min="0" step="1" style="border-radius: 10px;">
                                                    </div>
                                                    <div class="rab-field">
                                                        <label>Jumlah (otomatis)</label>
                                                        <input type="number" readonly name="rab[{{ $i }}][jumlah]" class="form-control border-0 shadow-sm rab-jumlah"
                                                               value="{{ $item['jumlah'] ?? '' }}" placeholder="Volume × harga" title="Dihitung otomatis: volume × harga satuan" min="0" step="1" style="border-radius: 10px;">
                                                    </div>
                                                </div>
                                                <div class="rab-field">
                                                    <label>Keterangan (opsional)</label>
                                                    <input type="text" name="rab[{{ $i }}][keterangan]" class="form-control border-0 shadow-sm rab-keterangan"
                                                           value="{{ $item['keterangan'] ?? '' }}" placeholder="Keterangan tambahan bila ada" style="border-radius: 10px;">
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mt-2 px-1">
                                        <span class="fw-bold text-secondary">Total RAB:</span>
                                        <strong id="rabTotalDisplay" style="color: #2e7d32;">Rp 0</strong>
                                    </div>
                                    <div id="rabPlafonWarning" class="rab-saran mt-2" style="display: none;">
                                        <i class="bi bi-lightbulb me-1"></i><span id="rabPlafonWarningText"></span>
                                    </div>
                                    <div id="rabBatasWarning" class="rab-saran mt-2 d-flex align-items-start" style="display: none;">
                                        <i class="bi bi-lightbulb me-1"></i><span style="display: block; flex: 1; min-width: 0;"><span id="rabBatasWarningText" style="display: block; white-space: pre-line;"></span><span id="rabBatasWarningPenjelasan" style="display: block; margin-top: 6px; opacity: .85;"></span><span id="rabBatasWarningKosong" style="display: block; margin-top: 2px; opacity: .85;"></span></span>
                                    </div>
                                </div>
                            </div>

                            {{-- ANGGOTA --}}
                            <div class="col-12">
                                <div class="p-3 rounded-4 border border-light-subtle bg-light-subtle">
                                    <label class="form-label fw-bold text-secondary d-flex justify-content-between align-items-center">
                                        Anggota Tim
                                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" id="addAnggotaBtn">
                                            <i class="bi bi-plus-circle me-1"></i> Tambah
                                        </button>
                                    </label>
                                    <small class="text-muted d-block mb-2">Skema Kompetisi wajib minimal 1 anggota saat kirim. Pembinaan dan PkM boleh tanpa anggota; Khusus ketua saja.</small>

                                    @php
                                        $anggota = is_array($proposal->anggota) ? $proposal->anggota : (json_decode($proposal->anggota, true) ?? []);
                                    @endphp

                                    <div id="anggota-container">
                                        @foreach($anggota as $a)
                                            <div class="d-flex gap-2 mb-2 anggota-row animate__animated animate__fadeIn">
                                                <div class="position-relative flex-grow-1" style="min-width: 0;">
                                                    <input type="text" name="anggota[]" class="form-control border-0 shadow-sm anggota-search"
                                                           autocomplete="off"
                                                           value="{{ $a }}" placeholder="Nama anggota..." style="border-radius: 10px;">
                                                    <div class="autocomplete-box d-none"></div>
                                                    {{-- E3 (Batch 1): fakultas/unit +
                                                         status personel anggota
                                                         terpilih (diisi JS saat
                                                         memilih saran). --}}
                                                    <div class="anggota-info small text-muted mt-1 d-none"></div>
                                                </div>
                                                <button type="button" class="btn btn-danger-soft remove-anggota"
                                                        style="border-radius: 10px; width: 45px;">
                                                    <i class="bi bi-trash3-fill"></i>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- UPDATE FILE --}}
                            <div class="col-12">
                                <div class="p-4 border-2 border-dashed rounded-4 text-center" style="border-style: dashed !important; border-color: #dee2e6 !important;">
                                    <label class="form-label fw-bold text-secondary">Berkas Proposal (PDF)</label>
                                    <div class="d-flex justify-content-center mb-2">
                                        <i class="bi bi-file-earmark-pdf-fill text-danger fs-1"></i>
                                    </div>
                                    <input type="file" name="file" id="fileBaruInput" class="form-control shadow-sm mx-auto" style="max-width: 400px; border-radius: 10px;" accept=".pdf">
                                    <p class="mt-2 small text-muted mb-0">
                                        <span class="badge bg-info-subtle text-info">File saat ini:</span>
                                        {{ basename($proposal->file_path) ?: 'Belum ada file' }}
                                        {{-- Tautan unduh agar pengusul bisa memastikan berkas
                                             tersimpan tetap ada setelah validasi gagal
                                             (input file tidak bisa diisi ulang browser, bug #7). --}}
                                        @if($proposal->file_path)
                                            <a href="{{ route('proposal.download', $proposal->id) }}" class="ms-1">Unduh file saat ini</a>
                                        @endif
                                    </p>
                                    {{-- Tautan template proposal (8 Des 2026): tampil sesuai
                                         track skema proposal ini — penelitian -> Template
                                         Proposal Penelitian saja, pkm -> Template Proposal
                                         PkM saja; bila belum ada skema dipilih, kedua tautan
                                         tampil. Visibilitas awal dihitung server; JS
                                         aturTautanTemplateProposal memegangnya saat skema
                                         berubah. Tautan hanya dirender bila template jenis
                                         itu sudah diunggah admin. --}}
                                    @php
                                        $skemaIdTemplateTerpilih = old('skema_id', $proposal->skema_id);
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
                                    {{-- Berkas baru dari percobaan sebelumnya yang sudah
                                         tersimpan di server (bug #5): ditampilkan dan
                                         dibawa lewat hidden input agar tidak perlu
                                         diunggah ulang. --}}
                                    @php $fileTersimpan = old('file_tersimpan', session('file_tersimpan')); @endphp
                                    @if ($fileTersimpan)
                                        <p class="mt-2 small mb-0" id="fileTersimpanInfo" style="color: #2e7d32;">
                                            <span class="badge bg-success-subtle text-success">File baru sudah diunggah:</span>
                                            {{ basename($fileTersimpan) }} — akan menggantikan file saat ini bila disimpan.
                                        </p>
                                        <input type="hidden" name="file_tersimpan" value="{{ $fileTersimpan }}">
                                    @endif
                                    @if ($proposal->file_path)
                                        <small class="text-muted mt-1 d-block font-italic">Pilih file baru hanya bila ingin mengganti file yang ada.</small>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- BUTTONS --}}
                        <div class="mt-5 d-flex gap-3 justify-content-end">
                            <a href="{{ route('monitoring.proposalDikirim') }}" class="btn btn-light px-4 py-2 fw-bold text-secondary" style="border-radius: 12px;">
                                Batal
                            </a>
                            @if(in_array($proposal->status, ['Draft', 'Revisi Verifikasi Fakultas', 'Direvisi'], true))
                                <button type="submit" name="aksi" value="draft" class="btn btn-outline-success px-4 py-2 fw-bold shadow-sm" style="border-radius: 12px;" id="draftButton">
                                    <i class="bi bi-save me-2"></i>Simpan Draft
                                </button>
                                <button type="submit" name="aksi" value="submit" class="btn btn-success px-5 py-2 fw-bold shadow-sm" style="border-radius: 12px; background-color: #2e7d32;" id="submitButton">
                                    <i class="bi bi-send-check-fill me-2"></i>{{ $proposal->status === 'Direvisi' ? 'Kirim Revisi' : 'Kirim Pengajuan' }}
                                </button>
                            @else
                                {{-- Status lain tidak bisa dikirim (mis. Dikirim / Lolos
                                     Administrasi): tombol ini hanya menyimpan perubahan,
                                     jangan dilabeli "Kirim" agar tidak menyesatkan. --}}
                                <button type="submit" name="aksi" value="draft" class="btn btn-success px-5 py-2 fw-bold shadow-sm" style="border-radius: 12px; background-color: #2e7d32;">
                                    <i class="bi bi-save me-2"></i>Simpan Perubahan
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Datalist anggota + komponen RAB DIHAPUS (F4 uji manual 29 Nov
     2026): diganti kotak saran yang dirender JS (lihat script di bawah),
     mekanisme yang sama dengan pencarian reviewer di
     /proposal-perlu-direview. --}}

<style>
    /* Custom Styling Nuansa Soft */
    body { background-color: #f8f9fa; }
    .form-control:focus {
        background-color: #fff !important;
        box-shadow: 0 0 0 0.25rem rgba(251, 192, 45, 0.2) !important;
        border: 1px solid #fbc02d !important;
    }
    .btn-danger-soft {
        background-color: #ffebee;
        color: #c62828;
        border: none;
    }
    .btn-danger-soft:hover {
        background-color: #ef5350;
        color: white;
    }
    .animate__animated { --animate-duration: 0.5s; }
    /* Kotak saran autocomplete anggota + RAB (F4) — pola yang sama
       dengan /proposal-perlu-direview. */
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
    .autocomplete-item { padding: 10px 12px; cursor: pointer; border-bottom: 1px solid #f1f5f9; }
    .autocomplete-item:hover { background: #f8fafc; }
    /* Tautan template proposal + Jumlah RAB otomatis (8 Des 2026):
       Jumlah hanya diisi JS dari volume x harga satuan — readonly
       supaya tidak bisa diketik manual, abu-abu supaya jelas bukan
       isian. readonly tetap ikut ter-submit, tidak seperti disabled.
       Tautan template: kolom flex gap-2 (rapikan tampilan 8 Des 2026)
       supaya kedua tautan tidak menempel saat keduanya tampil. */
    .proposal-template-links {
        margin-top: 8px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .proposal-template-links a {
        color: #2e7d32;
        font-weight: 600;
    }
    .rab-jumlah[readonly] {
        background-color: #e9ecef !important;
        color: #6c757d;
        cursor: not-allowed;
    }
    /* Baris RAB (perbaikan Des 2026): kolom nama diberi porsi paling
       besar + lebar minimum 200px supaya nama panjang ("Teknologi dan
       Intervensi", "Pelatihan dan Pemberdayaan") tampil penuh; jumlah
       lebar tetap 150px. Keterangan + tombol hapus dibungkus
       .rab-sisa-wrap sebagai satu unit lipatan: bila lebar tidak
       cukup, keduanya turun BERSAMA ke baris berikut (keterangan lebar
       penuh, hapus di sampingnya) — tombol hapus tidak lagi yatim
       sendirian di baris bawah, dan keterangan (min-width 180px)
       tidak terjepit sampai placeholder terpotong. Di layar sempit
       (<=576px) nama memakai lebar penuh, jumlah + pembungkus di
       baris bawah. */
    #rab-container .rab-row { flex-wrap: wrap; }
    #rab-container .rab-row > .position-relative { flex: 3 1 200px; }
    #rab-container .rab-jumlah { flex: 0 0 150px; }
    #rab-container .rab-row .rab-sisa-wrap { display: flex; align-items: center; gap: 8px; flex: 2 1 240px; min-width: 240px; }
    #rab-container .rab-row .rab-sisa-wrap .rab-keterangan { flex: 1 1 180px; min-width: 180px; }
    #rab-container .rab-row .rab-sisa-wrap .remove-rab { flex: 0 0 auto; }
    @media (max-width: 576px) {
        #rab-container .rab-row > .position-relative { flex: 1 1 100%; }
    }

    .rab-kartu { border: 1px solid #dce8df; border-radius: 14px; padding: 14px 16px; margin-bottom: 14px; background: #fbfdfc; }
    .rab-kepala { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
    .rab-nomor { font-size: 13px; font-weight: 700; color: #216b45; }
    .rab-field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 10px; }
    .rab-field > label { font-size: 12px; font-weight: 600; color: #4a5d50; }
    .rab-detail-wrap { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    .rab-detail-wrap .rab-field { min-width: 0; }
    .rab-jumlah { background: #eef6f1 !important; font-weight: 700; color: #20563c; }
    .rab-duplikat { margin-top: 6px; padding: 8px 12px; background: #eef6f1; border: 1px solid #cfe3d6; border-radius: 10px; color: #33523f; font-size: 12px; line-height: 1.6; }
    .rab-saran { padding: 12px 14px; background: #eef6f1; border: 1px solid #cfe3d6; border-radius: 12px; color: #33523f; font-size: 12px; line-height: 1.7; }
    .rab-kelompok-tabel { font-size: 13px; --bs-table-bg: transparent; }
    .rab-kelompok-tabel th { font-size: 11px; text-transform: uppercase; letter-spacing: .4px; color: #6c7a6e; border-bottom: 2px solid #dce8df; white-space: nowrap; }
    .rab-kelompok-tabel td { border-bottom: 1px dashed #e2ece4; padding-top: 8px; padding-bottom: 8px; }
    .rab-kelompok-tabel tbody tr:last-child td { border-bottom: none; }
    .rab-kelompok-batas { display: inline-block; padding: 1px 8px; background: #eef6f1; border: 1px solid #cfe3d6; border-radius: 999px; font-size: 11px; font-weight: 600; color: #216b45; white-space: nowrap; }
    @media (max-width: 768px) { .rab-detail-wrap { grid-template-columns: repeat(2, 1fr); } }

.rab-kelompok { border:1px solid #dce8df; border-radius:12px; padding:12px 14px; margin-bottom:10px; background:#fbfdfb; }
.rab-kelompok-kepala { display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; }
.rab-kelompok-status { font-size:12px; color:#33523f; margin-top:6px; }
.rab-kelompok-bar { height:8px; background:#e4efe7; border-radius:999px; overflow:hidden; margin-top:6px; }
.rab-kelompok-bar > div { height:100%; background:#2e7d32; border-radius:999px; transition:width .2s; }
.rab-ringkasan { position:sticky; top:86px; z-index:50; box-shadow:0 6px 18px rgba(32,86,60,.12); background:#eef6f1; border:1px solid #cfe3d6; border-radius:12px; padding:10px 14px; margin-bottom:12px; font-size:13px; color:#20563c; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const biayaDisplay = document.getElementById('biaya_display');
    const biayaReal = document.getElementById('biaya_real');
    const biayaAwal = parseFloat(biayaReal.value) || 0;

    // 1. Skema & RAB: total RAB dihitung otomatis, biaya tampil mengikuti total.
    const SKEMA_INFO = {
        @foreach($list_skema as $s)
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

    function formatPersenRab(bagian, total) {
        if (!total) {
            return '0%';
        }

        var p = Math.round(bagian * 1000 / total) / 10;

        return String(p).replace('.', ',') + '%';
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

    /* Pelanggaran batas per bucket (maks/min + sub-batas) untuk baris
       RAB saat ini. Mengembalikan daftar pesan Bahasa Indonesia. */
    function pelanggaranBatasRab(info, total) {
        var pelanggaran = [];

        if (!info || !info.batas || total <= 0) {
            return pelanggaran;
        }

        var perBucket = {};
        var perKomponen = {};

        document.querySelectorAll('#rab-container .rab-row').forEach(function(row) {
            var namaInput = row.querySelector('input[name*="[nama_komponen]"]');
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

        document.querySelectorAll('#rab-container .rab-row').forEach(function(row) {
            var namaInput = row.querySelector('input[name*="[nama_komponen]"]');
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

    function cekDuplikatRab() {
        var terlihat = {};
        document.querySelectorAll('#rab-container .rab-row').forEach(function(row, i) {
            var namaInput = row.querySelector('.rab-nama');
            var note = row.querySelector('.rab-duplikat');
            var nomor = row.querySelector('.rab-nomor');
            if (nomor) nomor.textContent = 'Komponen ' + (i + 1);
            if (!namaInput || !note) return;
            var nama = namaInput.value.trim();
            var kunci = nama.toLowerCase();
            if (nama && terlihat[kunci] !== undefined) {
                note.textContent = 'Saran: ' + nama + ' sudah ada di Komponen ' + terlihat[kunci] + '. Gabungkan jumlahnya di sana, atau ganti nama komponen ini.';
                note.classList.remove('d-none');
            } else {
                if (nama) terlihat[kunci] = i + 1;
                note.classList.add('d-none');
            }
        });
    }

    function hitungTotalRab() {
        cekDuplikatRab();
        var total = 0;
        var adaIsi = false;
        document.querySelectorAll('#rab-container .rab-row').forEach(function(row) {
            var nama = row.querySelector('input[name*="[nama_komponen]"]').value.trim();
            var volumeInput = row.querySelector('.rab-volume');
            var hargaInput = row.querySelector('.rab-harga-satuan');
            var jumlahInput = row.querySelector('.rab-jumlah');

            /* Rincian per item (Batch 2 C1): bila volume dan harga
               satuan keduanya terisi angka >= 0, jumlah baris diisi
               otomatis dari volume x harga satuan — server
               menghitung ulang nilai yang sama sebelum validasi,
               jadi ini hanya cerminan di layar. */
            if (volumeInput && hargaInput && jumlahInput) {
                var volume = parseFloat(volumeInput.value);
                var harga = parseFloat(hargaInput.value);

                if (! isNaN(volume) && ! isNaN(harga) && volume >= 0 && harga >= 0) {
                    jumlahInput.value = Math.round(volume * harga);
                }
            }

            var jumlah = parseFloat(jumlahInput.value) || 0;
            if (nama !== '' || jumlah > 0) adaIsi = true;
            total += jumlah;
        });

        // Bila belum ada rincian RAB yang terisi, tampilkan biaya lama.
        var tampil = adaIsi ? total : biayaAwal;
        document.getElementById('rabTotalDisplay').textContent = formatRupiah(tampil);
        biayaDisplay.value = new Intl.NumberFormat('id-ID').format(tampil);
        biayaReal.value = tampil;

        var info = skemaTerpilih();
        var warning = document.getElementById('rabPlafonWarning');
        var submitBtn = document.getElementById('submitButton');
        var plafonLanggar = adaIsi && info && info.plafon > 0 && total > info.plafon;

        if (plafonLanggar) {
            document.getElementById('rabPlafonWarningText').textContent =
                'Saran: kurangi total RAB sebesar ' + formatRupiah(total - info.plafon) + '. Total sekarang ' + formatRupiah(total) + ', plafon skema ' + info.kategori + ' ' + formatRupiah(info.plafon) + '.';
            warning.style.display = 'block';
        } else {
            warning.style.display = 'none';
        }

        /* Peringatan live batas per bucket (Tier 2, Tugas B): cermin
           pola plafon di atas — hanya tombol kirim yang di-disable,
           tombol Simpan Draft tidak pernah diblokir JS ini. */
        var batasWarning = document.getElementById('rabBatasWarning');
        var pelanggaran = adaIsi ? pelanggaranBatasRab(info, total) : [];
        var bucketKosong = adaIsi ? daftarBucketKosongRab(info, total) : [];

        /* Saran batas persen hanya muncul di akhir (16 Des 2026),
           sama seperti form ajukan: selama ada kelompok kosong,
           cukup sebutkan kelompok yang belum diisi. */
        if (adaIsi && total > 0 && bucketKosong.length > 0) {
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

        if (submitBtn) submitBtn.disabled = plafonLanggar || pelanggaran.length > 0;
        statusKelompokRab(info, adaIsi ? total : 0, '#rab-container .rab-row');
    }

    document.getElementById('skema_id').addEventListener('change', updateSkemaInfo);

    // 2. Tambah baris RAB secara dinamis
    const rabContainer = document.getElementById('rab-container');
    let rabIndex = document.querySelectorAll('#rab-container .rab-row').length;

    function buatBarisRab(bucket, labelKelompok) {
        const div = document.createElement('div');
        div.className = 'rab-row rab-kartu';
        div.innerHTML = `
            <div class="rab-kepala">
                <span class="rab-nomor">Komponen</span>
                <button type="button" class="btn btn-danger-soft remove-rab" style="border-radius: 10px; width: 45px;" title="Hapus komponen">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </div>
            <div class="rab-field">
                <label>Nama komponen</label>
                <div class="position-relative">
                    <input type="text" name="rab[${rabIndex}][nama_komponen]" class="form-control border-0 shadow-sm rab-nama rab-nama-search"
                           autocomplete="off" placeholder="Pilih atau ketik nama komponen" style="border-radius: 10px;">
                    <div class="autocomplete-box d-none"></div>
                </div>
                <div class="rab-duplikat d-none"></div>
            </div>
            <div class="rab-detail-wrap">
                <div class="rab-field">
                    <label>Satuan</label>
                    <select name="rab[${rabIndex}][satuan]" class="form-control border-0 shadow-sm rab-satuan" style="border-radius: 10px;">
                        <option value="">-- Pilih satuan --</option>
                        @foreach (\App\Models\Proposal::SATUAN_RAB as $opsiSatuan)
                        <option value="{{ $opsiSatuan }}">{{ $opsiSatuan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rab-field">
                    <label>Volume</label>
                    <input type="number" name="rab[${rabIndex}][volume]" class="form-control border-0 shadow-sm rab-volume" placeholder="Contoh: 20" min="0" step="any" style="border-radius: 10px;">
                </div>
                <div class="rab-field">
                    <label>Harga satuan (Rp)</label>
                    <input type="number" name="rab[${rabIndex}][harga_satuan]" class="form-control border-0 shadow-sm rab-harga-satuan" placeholder="Contoh: 10000" min="0" step="1" style="border-radius: 10px;">
                </div>
                <div class="rab-field">
                    <label>Jumlah (otomatis)</label>
                    <input type="number" readonly name="rab[${rabIndex}][jumlah]" class="form-control border-0 shadow-sm rab-jumlah" placeholder="Volume × harga" title="Dihitung otomatis: volume × harga satuan" min="0" step="1" style="border-radius: 10px;">
                </div>
            </div>
            <div class="rab-field">
                <label>Keterangan (opsional)</label>
                <input type="text" name="rab[${rabIndex}][keterangan]" class="form-control border-0 shadow-sm rab-keterangan" placeholder="Keterangan tambahan bila ada" style="border-radius: 10px;">
            </div>
        `;
        if (bucket) {
            div.dataset.bucket = bucket;
            var namaBaru = div.querySelector('.rab-nama');
            if (namaBaru && labelKelompok) namaBaru.placeholder = 'Pilih komponen ' + labelKelompok;
        }
        rabIndex++;
        rabContainer.appendChild(div);
        return div;
    }

    window.tambahKomponenKelompok = function(bucket, labelKelompok) {
        var row = buatBarisRab(bucket, labelKelompok);
        var input = row.querySelector('.rab-nama');
        if (input) input.focus();
    };

    window.isiContohRab = function() {
        var info = skemaTerpilih();
        if (!info || !info.contoh || info.contoh.length === 0) {
            alert('Pilih skema dulu, contoh RAB mengikuti plafon dan aturan skema itu.');
            return;
        }
        var adaIsi = false;
        document.querySelectorAll('#rab-container .rab-row').forEach(function(row) {
            var nama = row.querySelector('.rab-nama');
            var jumlah = row.querySelector('.rab-jumlah');
            if ((nama && nama.value.trim() !== '') || (jumlah && parseFloat(jumlah.value) > 0)) adaIsi = true;
        });
        if (adaIsi && !confirm('RAB yang sudah Anda isi akan diganti contoh. Lanjutkan?')) {
            return;
        }
        rabContainer.innerHTML = '';
        info.contoh.forEach(function(item) {
            var row = buatBarisRab(bucketKomponenRab(item.nama_komponen, info.batas), null);
            row.querySelector('.rab-nama').value = item.nama_komponen;
            row.querySelector('.rab-volume').value = 1;
            row.querySelector('.rab-harga-satuan').value = item.jumlah;
            row.querySelector('.rab-jumlah').value = item.jumlah;
            row.querySelector('.rab-keterangan').value = item.keterangan || '';
        });
        hitungTotalRab();
    };

    // 3. Hapus baris RAB & hitung ulang total saat input berubah
    rabContainer.addEventListener('click', function(e) {
        if (e.target.closest('.remove-rab')) {
            e.target.closest('.rab-row').remove();
            hitungTotalRab();
        }
    });
    rabContainer.addEventListener('input', hitungTotalRab);

    // 4. Form memakai atribut novalidate (bug #4): validasi browser
    // tidak lagi dipakai — validasi dan pesannya dari server. Bila
    // pengguna memilih berkas baru, sembunyikan info berkas tersimpan
    // dari percobaan sebelumnya (berkas baru yang dipakai, bug #5).
    var fileBaruInput = document.getElementById('fileBaruInput');
    if (fileBaruInput) {
        fileBaruInput.addEventListener('change', function() {
            var info = document.getElementById('fileTersimpanInfo');
            if (info) info.style.display = 'none';
        });
    }

    updateSkemaInfo();

    // 5. Tambah Anggota Secara Dinamis (kode lama, dipertahankan)
    const container = document.getElementById('anggota-container');
    const addBtn = document.getElementById('addAnggotaBtn');

    addBtn.addEventListener('click', function() {
        /* Batas ukuran tim (temuan B1 uji #22 Fase B; diperbaiki uji
           manual menyeluruh 8 Des 2026 butir 14): cegah tambah baris
           anggota bila tim sudah di batas — hitung SEMUA baris anggota,
           bukan hanya yang terisi nama. Baris kosong adalah slot anggota:
           menghitung hanya yang terisi membuat pengguna bisa menambah
           baris kosong tanpa batas lalu mengisinya (Kompetisi: ketua +
           3 anggota lolos dari cek klien). Server tetap menegakkan batas
           yang sama saat simpan (cekBatasTim). */
        const infoSkema = skemaTerpilih();
        if (infoSkema && infoSkema.maksTim) {
            const jumlahBaris = container.querySelectorAll('input.anggota-search').length;
            if (1 + jumlahBaris >= infoSkema.maksTim) {
                const pesanBatas = infoSkema.maksTim === 1
                    ? 'Skema Khusus hanya boleh diajukan oleh 1 orang (ketua saja, tanpa anggota).'
                    : 'Skema ' + infoSkema.kategori + ' maksimal ' + infoSkema.maksTim + ' orang per tim (ketua + anggota).';
                if (window.ehibahToast) { window.ehibahToast(pesanBatas, 'warning'); } else { alert(pesanBatas); }
                return;
            }
        }
        const div = document.createElement('div');
        div.className = 'd-flex gap-2 mb-2 anggota-row animate__animated animate__fadeIn';
        div.innerHTML = `
            <div class="position-relative flex-grow-1" style="min-width: 0;">
                <input type="text" name="anggota[]" class="form-control border-0 shadow-sm anggota-search"
                       autocomplete="off" placeholder="Nama anggota..." style="border-radius: 10px;">
                <div class="autocomplete-box d-none"></div>
                <div class="anggota-info small text-muted mt-1 d-none"></div>
            </div>
            <button type="button" class="btn btn-danger-soft remove-anggota" style="border-radius: 10px; width: 45px;">
                <i class="bi bi-trash3-fill"></i>
            </button>
        `;
        container.appendChild(div);
    });

    // 6. Hapus Anggota
    container.addEventListener('click', function(e) {
        if (e.target.closest('.remove-anggota')) {
            e.target.closest('.anggota-row').remove();
        }
    });

    // 7. Autocomplete anggota + nama komponen RAB (F4 uji manual 29 Nov
    // 2026): datalist native diganti kotak saran yang dirender JS —
    // mekanisme yang sama dengan pencarian reviewer di
    // /proposal-perlu-direview, yang terbukti menampilkan saran di
    // browser penguji. Datalist di form ini tidak pernah menampilkan
    // saran di uji itu, padahal wiring server-nya benar (D1). Validasi
    // server (Rule::in daftar komponen RAB) tidak berubah; input tetap
    // mengirim teks nama seperti dulu.
    const ANGGOTA_SEARCH_URL = "{{ route('admin.proposal.search-reviewer') }}";
    const DAFTAR_KOMPONEN_RAB = @json($daftarKomponenRab);

    function buatItemSaran(nama, sub, onPilih) {
        const div = document.createElement('div');
        div.className = 'autocomplete-item';
        const namaEl = document.createElement('div');
        namaEl.className = 'fw-bold';
        namaEl.style.fontSize = '12px';
        namaEl.textContent = nama;
        div.appendChild(namaEl);
        if (sub) {
            const subEl = document.createElement('div');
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
            const kosong = document.createElement('div');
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

    // Anggota: cari nama lewat endpoint yang sama dengan pencarian
    // reviewer (ProposalReviewerController@search) dengan
    // roles=pengaju,reviewer — populasi anggota tim menurut
    // resolveAnggota. Delegasi supaya baris dinamis ikut jalan.
    container.addEventListener('input', function (e) {
        const input = e.target.closest('.anggota-search');
        if (!input) return;
        const box = input.parentElement.querySelector('.autocomplete-box');
        const infoEl = input.parentElement.querySelector('.anggota-info');
        // Mengetik ulang menghapus info anggota sebelumnya (E3).
        if (infoEl) infoEl.classList.add('d-none');
        const query = input.value.trim();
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
                    // E2/E3 (Batch 1): saran menampilkan fakultas/unit
                    // + status personel (jabatan) + nomor identitas yang
                    // cocok (NIDN/NIDK/NIP), supaya pengusul yakin
                    // memilih orang yang tepat.
                    const identitas = [u.nidn, u.nidk, u.nip].filter(function (v) { return !!v; }).join(' / ');
                    const sub = [u.penempatan, u.jabatan, identitas].filter(function (v) { return !!v; }).join(' • ') || null;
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

    // Nama komponen RAB: daftarnya tetap (bawaan + kustom dari setelan),
    // jadi difilter lokal — tanpa fetch. Cocokkan substring tanpa peduli
    // huruf besar/kecil ("honor" → "Honorarium"). focusin menampilkan
    // semua pilihan supaya nama yang diizinkan bisa ditemukan tanpa
    // menebak (Rule::in menolak nama di luar daftar).
    function saranRab(input) {
        const box = input.parentElement.querySelector('.autocomplete-box');
        const query = input.value.trim().toLowerCase();
        var sudahDipilih = {};
        document.querySelectorAll('#rab-container .rab-nama').forEach(function (lain) {
            if (lain !== input && lain.value.trim() !== '') {
                sudahDipilih[lain.value.trim().toLowerCase()] = true;
            }
        });
        var barisSaran = input.closest('.rab-row');
        var bucketBaris = barisSaran ? barisSaran.dataset.bucket : null;
        var infoSaran = skemaTerpilih();
        var batasSaran = (infoSaran && infoSaran.batas) ? infoSaran.batas : BATAS_RAB_AWAL;
        var cocok = DAFTAR_KOMPONEN_RAB.filter(function (nama) {
            if (bucketBaris && bucketKomponenRab(nama, batasSaran) !== bucketBaris) return false;
            if (sudahDipilih[nama.toLowerCase()]) return false;
            return nama.toLowerCase().indexOf(query) !== -1;
        });
        isiKotakSaran(box, cocok.map(function (nama) {
            return { nama: nama, sub: labelBucketRab(nama), nilai: nama };
        }), function (item) {
            input.value = item.nilai;
            box.classList.add('d-none');
        });
    }
    rabContainer.addEventListener('input', function (e) {
        const input = e.target.closest('.rab-nama-search');
        if (input) saranRab(input);
    });
    rabContainer.addEventListener('focusin', function (e) {
        const input = e.target.closest('.rab-nama-search');
        if (input) saranRab(input);
    });

    // Tutup semua kotak saran saat klik di luar input/kotak.
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.autocomplete-box')
            && !e.target.classList.contains('anggota-search')
            && !e.target.classList.contains('rab-nama-search')) {
            document.querySelectorAll('.autocomplete-box').forEach(function (box) {
                box.classList.add('d-none');
            });
        }
    });
});
</script>
@endsection
