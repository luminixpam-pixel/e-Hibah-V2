@extends('layouts.app')

@section('content')

@php
    use Carbon\Carbon;

    $isAdmin = auth()->check() && auth()->user()->role === 'admin';
    $bisaAturTenggat = auth()->check() && in_array(auth()->user()->role, ['admin', 'lppm'], true);
    $periodeStart = $hibahPeriod?->start_date?->format('Y-m-d');
    $periodeEnd   = $hibahPeriod?->end_date?->format('Y-m-d');

    $usulanYear = $hibahPeriod?->start_date?->format('Y') ?? date('Y');
    $ajaranStartYear = $usulanYear;
    $ajaranEndYear = $ajaranStartYear + 1;

    // F13 (uji manual 29 Nov 2026): "Penerimaan Proposal" di tabel
    // timeline HARUS memakai tanggal periode yang sama dengan event
    // yang sama di grid kalender (buildEvents() di bawah memakai
    // $periodeStart/$periodeEnd dari DB). Sebelumnya timeline selalu
    // memakai templat kaku Februari–April tahun usulan, sementara
    // grid memakai tanggal periode DB (mis. 25 Nov–24 Des 2026)
    // sehingga halaman yang sama menampilkan dua rentang yang
    // bertentangan. Bila belum ada periode di DB, kedua sisi sama-
    // sama jatuh ke templat Februari–April (fallback yang sama
    // dengan defaultMulai/defaultAkhir di buildEvents).
    $events = [
        ['title'=>'Penerimaan Proposal', 'start'=>$periodeStart ?? "$usulanYear-02-01", 'end'=>$periodeEnd ?? "$usulanYear-04-30", 'color'=>'#2e7d32'],
        ['title'=>'Pengumpulan Proposal ke Universitas', 'start'=>"$usulanYear-05-01", 'end'=>"$usulanYear-05-31", 'color'=>'#1565c0'],
        ['title'=>'Review & Perbaikan', 'start'=>"$usulanYear-06-01", 'end'=>"$usulanYear-07-31", 'color'=>'#f9a825'],
        ['title'=>'Pengumuman Proposal Didanai', 'start'=>"$usulanYear-07-15", 'end'=>null, 'color'=>'#8e24aa'],
        ['title'=>'Tanda Tangan Kontrak', 'start'=>"$usulanYear-08-01", 'end'=>"$usulanYear-08-31", 'color'=>'#5d4037'],
        ['title'=>'Pencairan Dana Penelitian', 'start'=>"$usulanYear-08-10", 'end'=>null, 'color'=>'#00897b'],
        ['title'=>'Pelaksanaan Penelitian', 'start'=>"$ajaranStartYear-08-15", 'end'=>"$ajaranEndYear-07-31", 'color'=>'#546e7a'],
        ['title'=>'Monitoring Evaluasi', 'start'=>"$ajaranEndYear-03-10", 'end'=>"$ajaranEndYear-03-20", 'color'=>'#ff9800'],
        ['title'=>'Laporan Akhir', 'start'=>"$ajaranEndYear-07-10", 'end'=>"$ajaranEndYear-07-31", 'color'=>'#3f51b5'],
        ['title'=>'Publikasi & Seminar', 'start'=>"$ajaranEndYear-08-01", 'end'=>"$ajaranEndYear-12-31", 'color'=>'#6d4c41'],
    ];

    // Jadwal kegiatan dari database (diedit admin lewat halaman
    // Edit Jadwal Kegiatan) menggantikan templat tetap di atas,
    // kecuali Penerimaan Proposal yang tetap dari periode hibah.
    // Bila tabel kosong (mis. migrasi belum jalan), templat lama
    // tetap dipakai supaya kalender tidak kosong.
    if (! empty($jadwalKegiatan) && $jadwalKegiatan->isNotEmpty()) {
        $events = array_merge(
            [$events[0]],
            $jadwalKegiatan->map(fn ($item) => [
                'title' => $item->judul,
                'start' => $item->tanggal_mulai->format('Y-m-d'),
                'end' => $item->tanggal_selesai?->format('Y-m-d'),
                'color' => $item->warna,
            ])->all()
        );
    }

    // Status hari ini untuk keterangan di atas kalender: kegiatan apa
    // saja yang sedang berlangsung, supaya balok panjang di grid
    // tidak membingungkan (15 Des 2026).
    $hariIni = Carbon::today();
    $sedangBerlangsung = collect($events)->filter(function ($event) use ($hariIni) {
        $mulai = Carbon::parse($event['start']);
        $selesai = $event['end'] ? Carbon::parse($event['end']) : $mulai;

        return $hariIni->betweenIncluded($mulai, $selesai);
    })->values();
@endphp

<div class="container py-4 halaman-kalender">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h3 class="fw-bold mb-0">KALENDER & TIMELINE HIBAH</h3>
        @if($isAdmin)
            <a href="{{ route('monitoring.kalender.jadwal') }}" class="btn btn-success text-nowrap">
                <i class="bi bi-pencil-square me-1"></i> Edit Jadwal Kegiatan
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- TABEL TIMELINE -->
    <div class="card-custom mb-4">
        <h5 class="fw-bold mb-3">Timeline Kegiatan <span class="text-muted">({{ $usulanYear }})</span></h5>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 20%;">Periode</th>
                        <th style="width: 60%;">Kegiatan</th>
                        <th style="width: 20%;">Tahun</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($events as $event)
                        @php
                            $start = Carbon::parse($event['start'])->locale('id');
                            $end = $event['end'] ? Carbon::parse($event['end'])->locale('id') : null;
                            // Rentang bulan (uji regresi 29 Nov 2026): JANGAN
                            // tempel bulan akhir bila sama dengan bulan awal
                            // — "Mei – Mei", "Juli – Juli", "Maret – Maret",
                            // "Agustus – Agustus" untuk rentang dalam satu
                            // bulan. Rentang lintas tahun ditulis beserta
                            // tahunnya ("Agustus 2026 – Juli 2027"), bukan
                            // "Agustus – Juli" yang ambigu tanpa tahun.
                            // L15 (uji manual #20): nama bulan HARUS
                            // Indonesia — format('F') selalu Inggris,
                            // dan locale aplikasi default 'en', jadi
                            // locale('id') disetel eksplisit di sini
                            // lalu translatedFormat() yang dipakai.
                            $periode = $start->translatedFormat('F');
                            if ($end) {
                                $bulanSama = $end->translatedFormat('F') === $start->translatedFormat('F')
                                    && $end->format('Y') === $start->format('Y');
                                if (! $bulanSama) {
                                    $periode = $end->format('Y') !== $start->format('Y')
                                        ? $start->translatedFormat('F Y').' – '.$end->translatedFormat('F Y')
                                        : $periode.' – '.$end->translatedFormat('F');
                                }
                            }
                            $tahun = $start->format('Y');
                            if($end && $end->format('Y') !== $tahun) $tahun .= ' – ' . $end->format('Y');
                        @endphp
                        @php
                            $tanggalPersis = $start->locale('id')->translatedFormat('d M Y')
                                .($end ? ' – '.$end->locale('id')->translatedFormat('d M Y') : '');
                            $statusKegiatan = $hariIni->lt($start)
                                ? ['Akan datang', 'bg-secondary']
                                : ($hariIni->gt($end ?? $start)
                                    ? ['Selesai', 'bg-light text-muted border']
                                    : ['Berlangsung', 'bg-success']);
                        @endphp
                        <tr>
                            <td>
                                {{ $periode }}
                                <div class="text-muted small">{{ $tanggalPersis }}</div>
                            </td>
                            <td>
                                <span class="d-inline-block rounded-circle me-2" style="width:10px;height:10px;background:{{ $event['color'] }};"></span>{{ $event['title'] }}
                                <span class="badge {{ $statusKegiatan[1] }} ms-2">{{ $statusKegiatan[0] }}</span>
                            </td>
                            <td>{{ $tahun }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- FILTER / TAHUN -->
    <div class="filter-box d-flex justify-content-between mb-4 flex-wrap gap-3">
        <div class="w-25 min-w-200">
            <label class="fw-semibold">Tahun Usulan</label>
            <input id="tahun-usulan" class="form-control" type="text" disabled title="Diisi otomatis dari periode aktif">
        </div>
        <div class="w-25 min-w-200">
            <label class="fw-semibold">Tahun Ajaran Pelaksanaan</label>
            <input id="tahun-ajaran" class="form-control" type="text" disabled title="Diisi otomatis dari periode aktif">
        </div>

        @if($isAdmin)
            <div class="flex-grow-1">
                <form id="form-periode" action="{{ route('monitoring.kalender.periode') }}" method="POST"
                      class="d-flex gap-3 align-items-end flex-wrap">
                    @csrf
                    {{-- Banyak periode aktif dibolehkan: pilih periode yang
                         diubah. Bila hanya ada satu periode, kirim ID-nya
                         diam-diam; bila belum ada periode, biarkan kosong
                         (controller membuat periode baru). --}}
                    @if(($periodes ?? collect())->count() > 1)
                        <div class="flex-grow-1 min-w-200">
                            <label class="fw-semibold" for="periode-pilih">Periode yang Diubah</label>
                            <select id="periode-pilih" name="period_id" class="form-select">
                                @foreach($periodes as $periode)
                                    <option value="{{ $periode->id }}"
                                        data-start="{{ $periode->start_date?->format('Y-m-d') }}"
                                        data-end="{{ $periode->end_date?->format('Y-m-d') }}"
                                        {{ $periode->id === $hibahPeriod?->id ? 'selected' : '' }}>
                                        {{ $periode->nama ?: 'Periode ' . $periode->start_date?->format('d M Y') . ' – ' . $periode->end_date?->format('d M Y') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @elseif(($periodes ?? collect())->count() === 1)
                        <input type="hidden" name="period_id" value="{{ $periodes->first()->id }}">
                    @endif
                    <div class="flex-grow-1 min-w-200">
                        <label class="fw-semibold">Mulai Pengajuan Hibah</label>
                        <input type="date" id="periode-mulai" name="start_date" class="form-control" value="{{ $periodeStart }}">
                    </div>
                    <div class="flex-grow-1 min-w-200">
                        <label class="fw-semibold">Berakhir Pengajuan Hibah</label>
                        <input type="date" id="periode-akhir" name="end_date" class="form-control" value="{{ $periodeEnd }}">
                    </div>
                    <button type="submit" class="btn btn-success">Simpan Periode</button>
                </form>
            </div>
        @endif
    </div>

    {{-- TENGGAT LAPORAN PER PERIODE (17 Des 2026): admin & LPPM.
         Pengaju proposal Disetujui diingatkan H-7, H-3, H-1,
         hari-H, dan bila terlambat. Kosongkan untuk mencabut. --}}
    @if($bisaAturTenggat && ($periodes ?? collect())->isNotEmpty())
        <div class="card-custom mb-4">
            <h5 class="fw-bold mb-1">Tenggat Laporan per Periode</h5>
            <p class="text-muted small mb-3">
                Tenggat Laporan Kemajuan dan Laporan Akhir untuk semua proposal Disetujui pada periode ini.
                Perpanjangan khusus per proposal diatur admin di halaman Tinjau Proposal.
            </p>
            <form action="{{ route('monitoring.kalender.tenggat-laporan') }}" method="POST"
                  class="d-flex gap-3 align-items-end flex-wrap">
                @csrf
                <div class="flex-grow-1 min-w-200">
                    <label class="fw-semibold" for="tenggat-periode-pilih">Periode</label>
                    <select id="tenggat-periode-pilih" name="period_id" class="form-select">
                        @foreach($periodes as $periode)
                            <option value="{{ $periode->id }}"
                                data-kemajuan="{{ $periode->tenggat_laporan_kemajuan?->format('Y-m-d') }}"
                                data-akhir="{{ $periode->tenggat_laporan_akhir?->format('Y-m-d') }}"
                                {{ $periode->id === $hibahPeriod?->id ? 'selected' : '' }}>
                                {{ $periode->nama ?: 'Periode ' . $periode->start_date?->format('d M Y') . ' – ' . $periode->end_date?->format('d M Y') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-grow-1 min-w-200">
                    <label class="fw-semibold" for="tenggat-kemajuan">Tenggat Laporan Kemajuan</label>
                    <input type="date" id="tenggat-kemajuan" name="tenggat_laporan_kemajuan" class="form-control"
                           value="{{ old('tenggat_laporan_kemajuan', $hibahPeriod?->tenggat_laporan_kemajuan?->format('Y-m-d')) }}">
                </div>
                <div class="flex-grow-1 min-w-200">
                    <label class="fw-semibold" for="tenggat-akhir">Tenggat Laporan Akhir</label>
                    <input type="date" id="tenggat-akhir" name="tenggat_laporan_akhir" class="form-control"
                           value="{{ old('tenggat_laporan_akhir', $hibahPeriod?->tenggat_laporan_akhir?->format('Y-m-d')) }}">
                </div>
                <button type="submit" class="btn btn-success">Simpan Tenggat Laporan</button>
            </form>
        </div>
    @endif

    <!-- KETERANGAN HARI INI + LEGENDA WARNA -->
    <div class="card-custom mb-4">
        <p class="mb-2">
            <strong>Hari ini {{ $hariIni->locale('id')->translatedFormat('l, d F Y') }}.</strong>
            @if($sedangBerlangsung->isNotEmpty())
                Kegiatan yang sedang berlangsung:
                <strong>{{ $sedangBerlangsung->pluck('title')->implode(', ') }}</strong>.
                Balok warna di kalender menunjukkan rentang tanggal kegiatan tersebut;
                klik baloknya untuk melihat tanggal persisnya.
            @else
                Tidak ada kegiatan hibah yang sedang berlangsung hari ini.
            @endif
        </p>
        <div class="d-flex flex-wrap gap-2">
            @foreach($events as $event)
                <span class="badge text-white" style="background:{{ $event['color'] }};">{{ $event['title'] }}</span>
            @endforeach
        </div>
    </div>

    <!-- KALENDER -->
    <div id="calendar"></div>
</div>

<!-- POPUP AJUKAN PROPOSAL -->
<div id="proposalPopup" class="popup-overlay">
    <div class="popup-content">
        <span id="closePopupBtn" class="close-popup">&times;</span>
        <h5 class="fw-bold mb-3">Ajukan Proposal Baru</h5>
        <form>
            <div class="mb-3">
                <label class="form-label">Judul Proposal</label>
                <input type="text" class="form-control" placeholder="Masukkan judul proposal">
            </div>
            <div class="mb-3">
                <label class="form-label">File Proposal (PDF)</label>
                <input type="file" class="form-control">
            </div>
            <button type="submit" class="btn btn-success w-100">Unggah Proposal</button>
        </form>
    </div>
</div>

<!-- MODAL EVENT -->
<div class="modal fade" id="eventModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3" style="border-radius: 18px;">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="eventTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-success fw-semibold mb-2" id="eventDate"></p>
                <div class="d-flex gap-2" id="eventModalAksi">
                    <button class="btn btn-success w-100" id="openPopupBtnCalendar">Ajukan Proposal</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>

/* =====================================
   HALAMAN KALENDER & TIMELINE E-HIBAH
===================================== */

.halaman-kalender {
    color: #344b3d;
}

/* JUDUL HALAMAN */
.halaman-kalender h3 {
    color: #216b45;
    font-size: 23px;
    letter-spacing: .3px;
}

/* CARD TIMELINE */
.halaman-kalender .card-custom {
    border: 1px solid #e5eee7;
    border-radius: 16px;
    padding: 24px;
    background: #fff;
    box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
}

.halaman-kalender .card-custom h5 {
    color: #216b45;
}

/* STANDAR TABEL E-HIBAH */
.halaman-kalender .table-responsive {
    width: 100%;
    overflow-x: auto;
    border-radius: 14px;
    border: 1px solid #dcebe1;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
}

.halaman-kalender .table-responsive .table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: separate;
    border-spacing: 0;
    table-layout: auto;
}

/* HEADER TABEL */
.halaman-kalender .table-responsive .table thead th {
    background-color: #e8f5ed !important;
    color: #216b45 !important;
    font-size: 14px;
    font-weight: 700;
    text-align: center;
    vertical-align: middle;
    padding: 13px 12px;
    border: none;
    border-right: 1px solid #d9e9df;
    border-bottom: 1px solid #d9e9df;
    white-space: nowrap;
}

.halaman-kalender .table-responsive .table thead th:last-child {
    border-right: none;
}

/* ISI TABEL */
.halaman-kalender .table-responsive .table tbody td {
    background-color: #fff !important;
    color: #495057;
    font-size: 13px;
    padding: 13px 12px;
    vertical-align: middle;
    border: none;
    border-right: 1px solid #edf1ee;
    border-bottom: 1px solid #edf1ee;
}

.halaman-kalender .table-responsive .table tbody td:last-child {
    border-right: none;
}

.halaman-kalender .table-responsive .table tbody tr:last-child td {
    border-bottom: none;
}

/* HOVER TABEL */
.halaman-kalender .table-responsive .table.table-hover tbody tr:hover td {
    background-color: #f5fbf7 !important;
}

/* FILTER PERIODE */
.halaman-kalender .filter-box {
    background: #fff;
    padding: 20px;
    border: 1px solid #e5eee7;
    border-radius: 16px;
    margin-bottom: 20px;
    box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
}

.halaman-kalender .filter-box label {
    color: #216b45;
    font-size: 13px;
    margin-bottom: 7px;
}

.halaman-kalender .form-control,
.halaman-kalender .form-select {
    min-height: 42px;
    border: 1px solid #dce8df;
    border-radius: 9px;
    font-size: 13px;
    color: #495057;
}

.halaman-kalender .form-control:focus,
.halaman-kalender .form-select:focus {
    border-color: #198754;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.12);
}

/* TOMBOL */
.halaman-kalender .btn-success {
    background: #198754;
    border-color: #198754;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    padding: 10px 17px;
}

.halaman-kalender .btn-success:hover {
    background: #146c43;
    border-color: #146c43;
}

/* KALENDER */
.halaman-kalender #calendar {
    background: #fff;
    padding: 22px;
    border: 1px solid #e5eee7;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(22, 101, 52, 0.06);
}

/* TOOLBAR FULLCALENDAR */
.halaman-kalender .fc .fc-toolbar.fc-header-toolbar {
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 22px;
}

.halaman-kalender .fc .fc-toolbar-title {
    color: #216b45;
    font-size: 21px;
    font-weight: 700;
}

/* TOMBOL NAVIGASI KALENDER */
.halaman-kalender .fc .fc-button-primary {
    background: #198754;
    border-color: #198754;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    box-shadow: none;
}

.halaman-kalender .fc .fc-button-primary:hover {
    background: #146c43;
    border-color: #146c43;
}

.halaman-kalender .fc .fc-button-primary:focus {
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.15);
}

.halaman-kalender .fc .fc-button-primary.fc-button-active {
    background: #146c43;
    border-color: #146c43;
}

/* HEADER HARI */
.halaman-kalender .fc .fc-col-header-cell {
    background: #e8f5ed;
}

.halaman-kalender .fc .fc-col-header-cell-cushion {
    color: #216b45;
    font-weight: 700;
    text-decoration: none;
    padding: 10px 4px;
}

/* TANGGAL KALENDER */
.halaman-kalender .fc .fc-daygrid-day-number {
    color: #495057;
    text-decoration: none;
    padding: 8px;
}

.halaman-kalender .fc .fc-day-today {
    background: #f0fdf4 !important;
}

/* EVENT KALENDER */
.halaman-kalender .fc .fc-event {
    border: none;
    border-radius: 5px;
    padding: 3px 5px;
    font-size: 11px;
    cursor: pointer;
}

/* POPUP PROPOSAL */
.halaman-kalender .popup-overlay {
    display: none;
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100%;
    background: rgba(20, 40, 28, 0.5);
    backdrop-filter: blur(2px);
    justify-content: center;
    align-items: center;
    z-index: 99999;
    padding: 15px;
}

.halaman-kalender .popup-content {
    background: #fff;
    padding: 25px;
    border: 1px solid #e5eee7;
    border-radius: 16px;
    width: 430px;
    max-width: 100%;
    position: relative;
    transform: scale(.85);
    opacity: 0;
    transition: .25s ease;
    box-shadow: 0 8px 30px rgba(0, 0, 0, .2);
}

.halaman-kalender .popup-overlay.active .popup-content {
    transform: scale(1);
    opacity: 1;
}

.halaman-kalender .close-popup {
    position: absolute;
    top: 12px;
    right: 15px;
    font-size: 25px;
    cursor: pointer;
    color: #64756a;
}

.halaman-kalender .close-popup:hover {
    color: #dc3545;
}

/* ALERT */
.halaman-kalender .alert {
    border-radius: 10px;
    font-size: 13px;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .halaman-kalender h3 {
        font-size: 19px;
    }

    .halaman-kalender .card-custom {
        padding: 16px;
    }

    .halaman-kalender .filter-box {
        padding: 15px;
    }

    .halaman-kalender .filter-box > div {
        width: 100% !important;
        min-width: 100%;
    }

    .halaman-kalender #calendar {
        padding: 12px;
        overflow-x: auto;
    }

    .halaman-kalender .fc .fc-toolbar-title {
        font-size: 17px;
    }

    .halaman-kalender .fc .fc-button {
        font-size: 11px;
        padding: 5px 7px;
    }

    .halaman-kalender .table-responsive .table thead th {
        font-size: 12px;
        padding: 11px 9px;
    }

    .halaman-kalender .table-responsive .table tbody td {
        font-size: 12px;
        padding: 11px 9px;
    }
}

</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const popup = document.getElementById("proposalPopup");
    const closePopup = document.getElementById("closePopupBtn");
    const openPopupBtnCalendar = document.getElementById("openPopupBtnCalendar");
    const tahunUsulanInput  = document.getElementById("tahun-usulan");
    const tahunAjaranInput  = document.getElementById("tahun-ajaran");
    const periodStartFromDb = @json($periodeStart);
    const periodEndFromDb   = @json($periodeEnd);

    let canSubmitNow = false;
    if(periodStartFromDb && periodEndFromDb){
        // Tanggal LOKAL (bukan toISOString/UTC): di WIB, pukul
        // 00.00–06.59 tanggal UTC masih hari sebelumnya sehingga
        // batas buka/tutup pengajuan bergeser sehari.
        const nowLocal = new Date();
        const todayStr = nowLocal.getFullYear() + '-'
            + String(nowLocal.getMonth() + 1).padStart(2, '0') + '-'
            + String(nowLocal.getDate()).padStart(2, '0');
        canSubmitNow = todayStr >= periodStartFromDb && todayStr <= periodEndFromDb;
    }

    // Bila ada pemilih periode: ganti pilihan mengisi ulang kedua
    // input tanggal dengan tanggal periode yang dipilih, supaya admin
    // tidak keliru mengedit tanggal periode lain.
    const periodeSelect = document.getElementById("periode-pilih");
    if (periodeSelect) {
        periodeSelect.addEventListener("change", () => {
            const opt = periodeSelect.selectedOptions[0];
            const mulai = document.getElementById("periode-mulai");
            const akhir = document.getElementById("periode-akhir");
            if (opt && mulai && opt.dataset.start) mulai.value = opt.dataset.start;
            if (opt && akhir && opt.dataset.end) akhir.value = opt.dataset.end;
        });
    }

    const tenggatPeriodeSelect = document.getElementById("tenggat-periode-pilih");
    if (tenggatPeriodeSelect) {
        tenggatPeriodeSelect.addEventListener("change", () => {
            const opt = tenggatPeriodeSelect.selectedOptions[0];
            const kemajuan = document.getElementById("tenggat-kemajuan");
            const akhir = document.getElementById("tenggat-akhir");
            if (opt && kemajuan) kemajuan.value = opt.dataset.kemajuan || "";
            if (opt && akhir) akhir.value = opt.dataset.akhir || "";
        });
    }

    function openProposalPopup(){
        if(!canSubmitNow){ ehibahToast("Periode pengajuan hibah belum dibuka atau sudah berakhir.", "warning"); return; }
        popup.style.display="flex";
        setTimeout(()=>popup.classList.add("active"),10);
    }

    openPopupBtnCalendar.addEventListener("click", ()=>{
        openProposalPopup();
        // Hardening (uji #10): tanpa Bootstrap (file gagal dimuat), `bootstrap`
        // tidak terdefinisi dan baris getInstance ini melempar.
        if (typeof bootstrap !== 'undefined') { bootstrap.Modal.getInstance(document.getElementById("eventModal"))?.hide(); }
    });

    closePopup.addEventListener("click", ()=>{ popup.classList.remove("active"); setTimeout(()=>popup.style.display="none",250); });
    popup.addEventListener("click", e=>{ if(e.target===popup){ popup.classList.remove("active"); setTimeout(()=>popup.style.display="none",250); } });
    if(!canSubmitNow){ openPopupBtnCalendar.classList.add('disabled'); openPopupBtnCalendar.setAttribute('disabled','disabled'); }

    function setYearLabels(usulanYear, ajaranStartYear){
        if(tahunUsulanInput) tahunUsulanInput.value = usulanYear;
        if(tahunAjaranInput) tahunAjaranInput.value = ajaranStartYear + '/' + (ajaranStartYear+1);
    }

    // Event kalender diambil dari data yang sama dengan tabel
    // timeline & legenda (jadwal dari database bila ada), supaya
    // ketiganya tidak pernah menampilkan tanggal yang berbeda.
    const jadwalEvents = @json($events);

    function buildEvents(){
        // FullCalendar memperlakukan `end` event seharian sebagai
        // EKSKLUSIF: end = hari terakhir membuat balok berhenti
        // sehari lebih awal dan tanggal di modal (end dikurangi
        // sehari) ikut salah sehari. Semua end ditambah 1 hari.
        const tambahSehari = (tgl) => {
            const d = new Date(tgl + 'T00:00:00');
            d.setDate(d.getDate() + 1);
            return d.getFullYear() + '-'
                + String(d.getMonth() + 1).padStart(2, '0') + '-'
                + String(d.getDate()).padStart(2, '0');
        };

        return jadwalEvents.map((event) => ({
            title: event.title,
            start: event.start,
            end: event.end ? tambahSehari(event.end) : undefined,
            color: event.color
        }));
    }

    // Tahun jangkar = tahun mulai periode hibah di DB (sama dengan
    // tabel timeline di atas), BUKAN tahun bulan yang sedang
    // dilihat: sebelumnya menavigasi ke Januari 2027 menggeser
    // semua kegiatan templat ke 2027 dan baloknya hilang/berubah.
    const tahunJangkar = @json((int) $usulanYear);
    setYearLabels(tahunJangkar, tahunJangkar);

    const calendarEl = document.getElementById("calendar");
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView:'dayGridMonth',
        height:'auto',
        locale:'id',
        headerToolbar:{ left:"prev,next today", center:"title", right:"dayGridMonth,timeGridWeek,timeGridDay" },
        buttonText:{ today:'Hari ini', dayGridMonth:'Jadwal Bulan ini', timeGridWeek:'Jadwal Minggu ini', timeGridDay:'Jadwal Hari ini' },
        events: function(fetchInfo, successCallback) {
            // Temuan 1 (uji #11): event HANYA lewat event source
            // function. Sebelumnya `events` statis + `datesSet`
            // menghapus lalu menambah ulang semua event satu per
            // satu. Dengan `locale:'id'` yang disetel, tiap
            // penambahan event memicu ulang `datesSet`
            // (FullCalendar issue #7701) sehingga handler itu
            // re-entrant — saat render awal, grid bulan selesai
            // dalam keadaan kosong dan klik event tertutup. Event
            // source function dipanggil FullCalendar sendiri setiap
            // kali ia butuh event (render awal, ganti view/tanggal),
            // tanpa mutasi dari `datesSet`. Tahun diambil dari awal
            // rentang yang diminta — sama dengan `currentStart`
            // yang dipakai `datesSet` sebelumnya, jadi perilaku
            // tahun tidak berubah.
            successCallback(buildEvents());
        },
        // datesSet tidak lagi mengubah label Tahun Usulan/Tahun
        // Ajaran: label itu keterangan periode hibah, bukan bulan
        // yang sedang dilihat.
        eventClick: info=>{
            document.getElementById("eventTitle").innerText=info.event.title;
            const start=info.event.start;
            const end=info.event.end;
            let dateText="";
            if(end && end.getTime()!==start.getTime()){
                const opt={day:"numeric",month:"long",year:"numeric"};
                const endMinusOne=new Date(end.getTime()-24*60*60*1000);
                dateText=start.toLocaleDateString("id-ID",opt)+" – "+endMinusOne.toLocaleDateString("id-ID",opt);
            }else{
                dateText=start.toLocaleDateString("id-ID",{ weekday:"long", day:"numeric", month:"long", year:"numeric" });
            }
            document.getElementById("eventDate").innerText=dateText;
            document.getElementById("eventModalAksi").style.display =
                info.event.title === "Penerimaan Proposal" ? "" : "none";
            // Hardening (uji #10): guard typeof bootstrap — tanpa Bootstrap
            // (file gagal dimuat), baris ini melempar; judul/tanggal tetap terisi.
            var eventModalEl = document.getElementById("eventModal");
            if (typeof bootstrap !== 'undefined' && eventModalEl) {
                new bootstrap.Modal(eventModalEl).show();
            }
        }
    });
    calendar.render();
});
</script>
@endpush
