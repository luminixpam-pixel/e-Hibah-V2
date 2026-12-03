@extends('layouts.app')

@section('content')

@php
    use Carbon\Carbon;

    $isAdmin = auth()->check() && auth()->user()->role === 'admin';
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
        ['title'=>'Penerimaan Proposal', 'start'=>$periodeStart ?? "$usulanYear-02-01", 'end'=>$periodeEnd ?? "$usulanYear-04-30"],
        ['title'=>'Pengumpulan Proposal ke Universitas', 'start'=>"$usulanYear-05-01", 'end'=>"$usulanYear-05-31"],
        ['title'=>'Review & Perbaikan', 'start'=>"$usulanYear-06-01", 'end'=>"$usulanYear-07-31"],
        ['title'=>'Pengumuman Proposal Didanai', 'start'=>"$usulanYear-07-15", 'end'=>null],
        ['title'=>'Tanda Tangan Kontrak', 'start'=>"$usulanYear-08-01", 'end'=>"$usulanYear-08-31"],
        ['title'=>'Pencairan Dana Penelitian', 'start'=>"$usulanYear-08-10", 'end'=>null],
        ['title'=>'Pelaksanaan Penelitian', 'start'=>"$ajaranStartYear-08-15", 'end'=>"$ajaranEndYear-07-31"],
        ['title'=>'Monitoring Evaluasi', 'start'=>"$ajaranEndYear-03-10", 'end'=>"$ajaranEndYear-03-20"],
        ['title'=>'Laporan Akhir', 'start'=>"$ajaranEndYear-07-10", 'end'=>"$ajaranEndYear-07-31"],
        ['title'=>'Publikasi & Seminar', 'start'=>"$ajaranEndYear-08-01", 'end'=>"$ajaranEndYear-12-31"],
    ];
@endphp

<div class="container py-4">

    <h3 class="fw-bold mb-4">KALENDER & TIMELINE HIBAH</h3>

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
                        <tr>
                            <td>{{ $periode }}</td>
                            <td>{{ $event['title'] }}</td>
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
            <input id="tahun-usulan" class="form-control" type="text" readonly>
        </div>
        <div class="w-25 min-w-200">
            <label class="fw-semibold">Tahun Ajaran Pelaksanaan</label>
            <input id="tahun-ajaran" class="form-control" type="text" readonly>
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
                <div class="d-flex gap-2">
                    <button class="btn btn-success w-50" id="openPopupBtnCalendar">Ajukan Proposal</button>
                    <button class="btn btn-outline-success w-50">Edit Proposal</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.card-custom { border-radius: 18px; padding: 25px; background:#fff; box-shadow:0 8px 30px rgba(0,0,0,0.08); }
.table-bordered td, .table-bordered th { vertical-align: middle; }
#calendar { background:#fff; padding:20px; border-radius:18px; box-shadow:0 8px 30px rgba(0,0,0,0.08); }
.filter-box { background:#f8f9fa; padding:18px; border-radius:14px; margin-bottom:20px; box-shadow:0 4px 20px rgba(0,0,0,0.05); }
.min-w-200 { min-width:200px; }
.popup-overlay { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.45); backdrop-filter: blur(1px); justify-content:center; align-items:center; z-index:99999; }
.popup-content { background:#fff; padding:25px; border-radius:14px; width:430px; position:relative; transform:scale(0.85); opacity:0; transition:.25s ease; box-shadow:0 8px 30px rgba(0,0,0,0.3); }
.popup-overlay.active .popup-content { transform:scale(1); opacity:1; }
.close-popup { position:absolute; top:12px; right:15px; font-size:25px; cursor:pointer; color:#444; }
.close-popup:hover { color:red; }
.fc .fc-button-group .fc-button { border:none; font-weight:500; color:#fff; }
.fc .fc-dayGridMonth-button { background:#0f172a; } .fc .fc-dayGridMonth-button:hover { background:#111827; }
.fc .fc-timeGridWeek-button { background:#1f2937; } .fc .fc-timeGridWeek-button:hover { background:#232f3e; }
.fc .fc-timeGridDay-button { background:#263447; } .fc .fc-timeGridDay-button:hover { background:#2c3e50; }
.fc .fc-button-primary.fc-button-active { background:#020617; }
/* Temuan 2 (uji #11): toolbar kalender meluap di kontainer sempit —
   label tombol Indonesia panjang ("Jadwal Bulan ini" dsb.) + judul
   1.75em membuat judul "November 2026" tertutup tombol dan
   kontainer memunculkan scrollbar horizontal. Biarkan toolbar
   melipat ke baris berikut dan kecilkan judul. */
.fc .fc-toolbar.fc-header-toolbar { flex-wrap: wrap; gap: .5rem .75rem; }
.fc .fc-toolbar-title { font-size: 1.25rem; }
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
        const todayStr = new Date().toISOString().slice(0,10);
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

    function buildEvents(usulanYear, ajaranStartYear){
        const pelaksanaanEnd = ajaranStartYear+1;
        const defaultMulai = `${usulanYear}-02-01`;
        const defaultAkhir = `${usulanYear}-04-30`;
        const mulaiPengajuan = periodStartFromDb || defaultMulai;
        const akhirPengajuan = periodEndFromDb || defaultAkhir;

        return [
            { title:"Penerimaan Proposal", start:mulaiPengajuan, end:akhirPengajuan, color:"#2e7d32" },
            { title:"Pengumpulan ke Universitas", start:`${usulanYear}-05-01`, end:`${usulanYear}-05-31`, color:"#1565c0" },
            { title:"Review & Perbaikan", start:`${usulanYear}-06-01`, end:`${usulanYear}-07-31`, color:"#f9a825" },
            { title:"Pengumuman Proposal Didanai", start:`${usulanYear}-07-15`, color:"#8e24aa" },
            { title:"Tanda Tangan Kontrak", start:`${usulanYear}-08-01`, end:`${usulanYear}-08-31`, color:"#5d4037" },
            { title:"Pencairan Dana Penelitian", start:`${usulanYear}-08-10`, color:"#00897b" },
            { title:"Pelaksanaan Penelitian", start:`${ajaranStartYear}-08-15`, end:`${pelaksanaanEnd}-07-31`, color:"#388e3c" },
            { title:"Monitoring Evaluasi", start:`${pelaksanaanEnd}-03-10`, end:`${pelaksanaanEnd}-03-20`, color:"#ff9800" },
            { title:"Laporan Akhir", start:`${pelaksanaanEnd}-07-10`, end:`${pelaksanaanEnd}-07-31`, color:"#3f51b5" },
            { title:"Publikasi & Seminar", start:`${pelaksanaanEnd}-08-01`, end:`${pelaksanaanEnd}-12-31`, color:"#6d4c41" }
        ];
    }

    const today = new Date();
    let currentUsulanYear = today.getFullYear();
    let currentAjaranStartYear = currentUsulanYear;
    setYearLabels(currentUsulanYear, currentAjaranStartYear);

    const calendarEl = document.getElementById("calendar");
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView:'dayGridMonth',
        height:'750px',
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
            const viewYear = fetchInfo.start.getFullYear();
            successCallback(buildEvents(viewYear, viewYear));
        },
        datesSet: info=>{
            // Hanya label tahun (efek samping ke DOM luar, bukan
            // mutasi kalender) — inilah yang semestinya dilakukan
            // `datesSet` menurut dokumentasi FullCalendar.
            const viewYear = info.view.currentStart.getFullYear();
            currentUsulanYear=viewYear;
            currentAjaranStartYear=viewYear;
            setYearLabels(currentUsulanYear,currentAjaranStartYear);
        },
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
