<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- ✅ CSRF --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'E-Hibah')</title>

    {{-- Bootstrap & Icons — SELF-HOSTED (30 Nov 2026): file Bootstrap
         5.3.0 + Icons 1.11.1 disalin ke public/vendor/ agar aplikasi
         tidak lagi bergantung ke CDN jsDelivr. CDN yang gagal dimuat
         pernah mematikan klik (Temuan 1 uji #9) dan diduga kuat jadi
         penyebab F14; file lokal menghilangkan kelas kegagalan itu.
         Versi TIDAK diubah (5.3.0 / 1.11.1) dan guard `typeof
         bootstrap` tetap dipertahankan sebagai pengaman bila file
         lokal gagal dimuat. --}}
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/1.11.1/font/bootstrap-icons.css') }}" rel="stylesheet">

    {{-- Bootstrap JS dimuat di <head> (sinkron) agar semua komponen
         data-API (dropdown pengguna, modal) sudah aktif SEBELUM pengguna
         bisa mengklik apa pun. Sebelumnya bundle dimuat di akhir body
         dari CDN sehingga klik pertama kadang tidak direspons bila
         script belum selesai diunduh (B9: dropdown baru terbuka di
         klik kedua; B10: tombol Edit Profile tidak merespons). --}}
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    {{-- Font --}}
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

    {{-- FullCalendar TIDAK dimuat di layout: paket v6 tidak punya
         `main.min.css`/`main.min.js` (keduanya 404 — v6 memakai
         `index.global.min.js` dan CSS-nya sudah termasuk di dalam
         bundle JS itu). Halaman kalender memuat bundle itu sendiri
         lewat @push('scripts') (monitoring-data dan
         proposal/admin/calendar). --}}

   <style>
    /* =========================================================
       GLOBAL
       ========================================================= */

    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #d9fcd4, #f6fef7);
        min-height: 100vh;
    }

    /* =========================================================
       SYARAT SKEMA TERSTRUKTUR (Skema::syaratHtml())
       Dipakai kotak info skema di form buat/edit proposal.
       ========================================================= */

    .syarat-bagian {
        margin: 0 0 8px;
    }

    .syarat-bagian:last-child {
        margin-bottom: 0;
    }

    .syarat-judul,
    .syarat-label {
        font-weight: 700;
        color: var(--sidebar-bg);
    }

    .syarat-daftar {
        margin: 2px 0 0;
        padding-left: 18px;
    }

    .syarat-daftar li {
        margin-bottom: 2px;
    }

    /* =========================================================
       NAVBAR E-HIBAH
       ========================================================= */

    /* =========================================================
   E-HIBAH SIDEBAR MODERN
   ========================================================= */

:root {
    --sidebar-width: 260px;
    --sidebar-bg: #123c2d;
    --sidebar-hover: #1c5942;
    --sidebar-active: #267451;
    --primary-green: #1fbd4c;
    --soft-green: #e8f5ed;
}

/* Sidebar */
#mainNavbar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    width: var(--sidebar-width);
    height: 100vh;
    background: var(--sidebar-bg);
    color: white;
    z-index: 3100;
    overflow-y: auto;
    overflow-x: hidden;
    border-right: 1px solid rgba(255,255,255,.08);
    transition: all .3s ease;
}

/* Logo */
#mainNavbar .navbar-brand {
    color: white !important;
    text-decoration: none;
}

.brand-logo {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px 15px;
}

.brand-logo img {
    width: 190px;
    height: auto;
    object-fit: contain;
    margin: 0;
}

/* Menu sidebar */
#mainNavbar .navbar-nav {
    display: flex;
    flex-direction: column;
    width: 100%;
}

#mainNavbar .nav-item {
    width: 100%;
}

#mainNavbar .main-nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 18px !important;
    margin: 4px 12px;
    width: calc(100% - 24px);
    border-radius: 10px;
    font-size: 13px;
    font-weight: 500;
    color: rgba(255,255,255,.85) !important;
    text-decoration: none;
    transition: .2s ease;
}

#mainNavbar .main-nav-link i {
    width: 22px;
    text-align: center;
    font-size: 17px;
}

#mainNavbar .main-nav-link:hover {
    background: var(--sidebar-hover);
    color: white !important;
}

#mainNavbar .main-nav-link-active {
    background: var(--sidebar-active);
    color: white !important;
}

/* Dropdown */
#mainNavbar .dropdown-menu {
    position: static !important;
    float: none;
    width: calc(100% - 30px);
    margin: 0 15px 8px;
    background: rgba(255,255,255,.06);
    border: none;
    box-shadow: none;
    border-radius: 10px;
}

#mainNavbar .dropdown-item {
    color: rgba(255,255,255,.85);
    font-size: 12px;
    padding: 10px 12px;
    border-radius: 8px;
}

#mainNavbar .dropdown-item:hover {
    background: rgba(255,255,255,.10);
    color: white;
}

#mainNavbar .dropdown-divider {
    border-color: rgba(255,255,255,.15);
}

#mainNavbar .dropdown-toggle::after {
    margin-left: auto;
}

/* Brand */
.brand-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.15);
    color: white;
    font-size: 18px;
}

.brand-title {
    font-size: 16px;
    line-height: 1.1;
}

.brand-subtitle {
    font-size: 9px;
    opacity: .75;
    letter-spacing: .2px;
}

/* User */
.user-menu {
    display: flex;
    align-items: center;
    gap: 7px;
    color: white !important;
    font-size: 13px;
}

.user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.15);
}

.user-name {
    max-width: 120px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-info {
    min-width: 190px;
}

/* Notification */
.notification-link {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex !important;
    align-items: center;
    justify-content: center;
    color: white !important;
}

.notification-link:hover {
    background: rgba(255,255,255,.12);
}

/* Coming soon */
.menu-coming-soon {
    color: #aaa !important;
    cursor: default;
    display: flex;
    align-items: center;
    gap: 4px;
}

.coming-badge {
    margin-left: auto;
    font-size: 9px;
    padding: 3px 7px;
    border-radius: 20px;
    background: #f1f3f5;
    color: #888;
}

/* Content */
#mainContent {
    margin-left: calc(var(--sidebar-width) + 20px);
    width: calc(100% - var(--sidebar-width) - 20px);
    padding: 20px;
    backdrop-filter: blur(10px);
    background-color: rgba(255,255,255,.80);
    border-radius: 15px;
    margin-top: 20px;
}

/* Responsive */
@media (max-width: 991.98px) {
    #mainNavbar {
        width: 220px;
    }

    #mainContent {
        margin-left: 240px;
        width: calc(100% - 240px);
    }
}

@media (max-width: 575.98px) {
    #mainContent {
        padding: 12px;
        margin-top: 12px;
        border-radius: 10px;
    }

    .brand-subtitle {
        display: none !important;
    }

    .notif-popup {
        width: calc(100vw - 20px);
    }
}

    /* =========================================================
       CONTENT
       ========================================================= */

  /* =========================================================
   SIDEBAR & HEADER FINAL
   ========================================================= */

/* Sidebar Brand */
.sidebar-brand {
    padding: 15px 10px 10px;
    border-bottom: 1px solid rgba(255,255,255,.10);
    margin-bottom: 10px;
}

.sidebar-menu {
    padding: 8px 0 25px;
}

.sidebar-label {
    padding: 14px 20px 8px;
    font-size: 10px;
    letter-spacing: 1.5px;
    color: rgba(255,255,255,.45);
    font-weight: 600;
}

/* Sidebar group */
.sidebar-group {
    width: 100%;
}

/* Submenu */
.sidebar-submenu {
    padding: 3px 0 8px 15px;
}

.sidebar-submenu a,
.sidebar-submenu .sidebar-disabled {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 15px;
    margin: 2px 15px 2px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 11.5px;
    color: rgba(255,255,255,.70);
    transition: .2s ease;
}

.sidebar-submenu a i,
.sidebar-submenu .sidebar-disabled i {
    width: 18px;
    text-align: center;
}

.sidebar-submenu a:hover {
    background: rgba(255,255,255,.10);
    color: white;
    transform: translateX(2px);
}

.sidebar-disabled {
    opacity: .55;
    cursor: default;
}

/* Isian terkunci (17 Des 2026): kolom yang tidak bisa diedit harus
   terlihat nonaktif di seluruh sistem, bukan seperti isian aktif
   yang terasa error saat diklik. Berlaku untuk readonly (nilainya
   tetap terkirim) dan disabled (tidak terkirim). */
body input[readonly]:not([type="checkbox"]):not([type="radio"]),
body textarea[readonly],
body input:disabled:not([type="checkbox"]):not([type="radio"]),
body select:disabled,
body textarea:disabled {
    background-color: #eef1f3 !important;
    color: #6b7280 !important;
    border-color: #d7dde2 !important;
    cursor: not-allowed !important;
    box-shadow: none !important;
}
body button:disabled,
body .btn.disabled,
body a.btn.disabled {
    opacity: .55 !important;
    cursor: not-allowed !important;
    pointer-events: none;
}

/* Header */
#topHeader {
    position: sticky;
    top: 0;
    margin-left: var(--sidebar-width);
    width: calc(100% - var(--sidebar-width));
    min-height: 75px;
    background: rgba(255,255,255,.95);
    backdrop-filter: blur(10px);
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 15px;
    padding: 10px 30px;
    z-index: 2000;
    border-bottom: 1px solid rgba(0,0,0,.05);
    box-shadow: 0 3px 15px rgba(0,0,0,.03);
}

/* Header user */
#topHeader .user-menu {
    color: #1f2937 !important;
}

#topHeader .user-avatar {
    background: #e8f5ed;
    color: #17603d;
}

#topHeader .notification-link {
    color: #17603d !important;
}

/* Content */
#mainContent {
    margin-left: calc(var(--sidebar-width) + 20px);
    width: calc(100% - var(--sidebar-width) - 40px);
    padding: 25px;
    backdrop-filter: blur(10px);
    background-color: rgba(255,255,255,.85);
    border-radius: 15px;
    margin-top: 20px;
    margin-bottom: 30px;
}

/* Dropdown profil */
#topHeader .dropdown-menu {
    border: none;
    border-radius: 12px;
    box-shadow: 0 12px 35px rgba(0,0,0,.12);
    padding: 8px;
}

/* Wadah toast flash (B9 + Bug #2/#3/#5): posisinya fixed di pojok kanan
   atas, tepat di atas menu pengguna.
   - Bug #5: wadah dan kotak alert TEMBUS KLIK; hanya tombol tutup
     (.btn-close) yang bisa diklik. Sebelumnya `#alertPlaceholder > div`
     memakai pointer-events: auto sehingga kotak toast yang tampil
     (5 detik untuk flash, 8 detik untuk pop-up tenggat saat login)
     menutupi menu pengguna di header dan menelan klik — dropdown
     pengguna (termasuk dekan) kadang tidak terbuka dan tautan di
     area atas tidak merespons.
   - Bug #3: lebar wadah dibatasi min(420px, 100vw - 2rem) dan teks
     alert membungkus penuh, supaya toast tidak lebih lebar dari
     viewport dan kalimatnya tidak terpotong di tepi kanan layar. */
#alertPlaceholder {
    pointer-events: none;
    max-width: min(420px, calc(100vw - 2rem));
    /* L13 (uji manual #20): inset eksplisit 1rem dari tepi viewport
       (menimpa top-0/end-0 + p-3 pada div-nya) supaya toast — termasuk
       tombol tutupnya — tidak pernah menempel/melewati tepi kanan
       layar, berapa pun lebar pesannya. */
    top: 1rem;
    right: 1rem;
}
#alertPlaceholder > div,
#alertPlaceholder .alert {
    pointer-events: none;
}
#alertPlaceholder .alert .btn-close {
    pointer-events: auto;
}
#alertPlaceholder .alert {
    white-space: normal;
    overflow-wrap: break-word;
    word-break: break-word;
}

/* Bug #2 (KRITIS) — z-index modal/backdrop Bootstrap. Sidebar
   #mainNavbar memakai z-index 3100 dan header #topHeader 2000,
   sementara modal Bootstrap default 1055 (backdrop 1050): sidebar dan
   header menutupi modal dari atas, dan karena sidebar selebar ~220px
   di kiri, bagian kiri modal tampak terpotong ("bergeser ke kiri").
   Modal dan backdrop dinaikkan DI ATAS sidebar/header, tapi tetap DI
   BAWAH wadah toast #alertPlaceholder (z-index 9999) agar notifikasi
   tetap terlihat di atas modal. Aturan z-index modal/backdrop yang
   bertabrakan di halaman daftar proposal sudah dihapus (satu-satunya
   sumber kebenaran adalah di sini). Skrip pemindah modal ke <body>
   di akhir file TETAP diperlukan: backdrop-filter di #mainContent
   membuat position:fixed modal relatif terhadap wadah itu bila modal
   dirender di dalamnya. */
.modal-backdrop {
    z-index: 3200 !important;
}
.modal {
    z-index: 3210 !important;
}

/* =========================================================
   PERBAIKAN TAMPILAN L1, L2, L5, L6, L7, L8 (uji ulang 27 Nov)
   Satu tempat agar semua halaman daftar/dashboard ikut rapi.
   ========================================================= */

/* L1 (revisi uji ke-3, 27 Nov; BUG #1 uji ke-4, 28 Nov) — tabel
   muat dalam area konten (viewport 1341px, konten efektif
   ~930-990px: sidebar 220px + padding konten/kartu).
   Akar masalah uji ke-4: jumlah lebar minimum kolom + konten yang
   tidak bisa melipat MELEBIHI lebar kartu. Dua penyebab utama:
   (a) baris tombol Aksi di daftar proposal memakai `d-flex gap-1`
   TANPA wrap, padahal aturan lama hanya membungkus `.d-flex.gap-2`
   — 6 tombol ikon 32px memaksa kolom Aksi selebar ~212px+;
   (b) lebar minimum per kolom dihitung terlalu longgar (badge
   "SEDANG DIREVIEW" 170px, select pendanaan 170px, judul 220-240px)
   sehingga totalnya mendekati/melebihi ~930px; selisih kecil saja
   sudah membuat kolom kanan keluar layar. `table-layout: fixed`
   tetap TIDAK dipakai (pernah memecah kata per huruf), dan
   `.table-responsive` tetap hanya fallback terakhir, bukan solusi.
   Perbaikan: SEMUA baris flex di dalam sel tabel boleh melipat
   (bukan cuma `.gap-2`), halaman daftar memakai class
   `.table-compact` (font/padding sel lebih kecil), dan tiap halaman
   memakai anggaran lebar minimum yang jumlahnya ≤ ~830px supaya
   ada sisa ~100px untuk variasi isi/font. */
#mainContent {
    min-width: 0;
}
#mainContent .container,
#mainContent .container-fluid {
    max-width: 100%;
}
#mainContent .table-responsive {
    overflow-x: auto;
}
#mainContent .table-responsive .table > :not(caption) > * > * {
    padding: .55rem .5rem;
}
#mainContent .table td,
#mainContent .table th {
    overflow-wrap: break-word;
    word-break: normal;
}
#mainContent .table th {
    white-space: normal;
}
#mainContent .table td .d-flex,
#mainContent .table td .d-inline-flex {
    flex-wrap: wrap;
}
/* Badge & tombol di dalam tabel BOLEH melipat antar kata. Dulu
   `white-space: nowrap` di sini yang membuat badge panjang
   ("SEDANG DIREVIEW", "LOLOS ADMINISTRASI") dan tombol menumpuk
   kolom sebelahnya saat kolomnya lebih sempit dari isinya. */
#mainContent .table .btn,
#mainContent .table .badge {
    white-space: normal;
    line-height: 1.35;
}

/* BUG #1 uji ke-4 (28 Nov) — tabel ringkas (opt-in, class
   .table-compact di halaman daftar): font dan padding sel
   dikecilkan supaya jumlah lebar minimum kolom muat tanpa scroll
   horizontal. Hanya dipakai halaman daftar; tabel Master Skema /
   Pengumuman tidak disentuh (tanpa class ini aturannya tidak
   berubah). */
#mainContent .table-compact {
    font-size: .85rem;
}
#mainContent .table-responsive .table-compact > :not(caption) > * > * {
    padding: .4rem .45rem;
}
#mainContent .table-compact .badge {
    font-size: .72rem;
}

/* UB5 (uji ke-5, 28 Nov) — upaya ketiga untuk tabel yang masih
   meluber di 1341px. Penyelidikan dari kode: keempat tabel SUDAH
   memakai .table-compact DAN sudah dibungkus .table-responsive,
   jadi pembungkus/class bukan penyebabnya. Akar masalahnya ada
   dua: (a) anggaran lebar batch 18b09a2b dihitung terhadap lebar
   konten ~990px (viewport 1341px CSS), padahal di Windows dengan
   scaling 150% lebar CSS efektif hanya ~894px — sidebar 220px +
   margin/padding menyisakan konten ~604px, sementara jumlah
   min-width kolom (cek-kuota 636px, disetujui 628px + judul,
   monev 616px di dalam .main-card yang hanya ~550px) sudah
   melebihi itu; (b) badge Status di daftar proposal memakai class
   Bootstrap `text-nowrap` (!important) yang mengalahkan aturan
   global "badge boleh melipat" di atas, sehingga "SEDANG
   DIREVIEW" memaksa kolomnya ~170px. Perbaikan di sini TIDAK
   memakai anggaran lebar baru (cara itu sudah dua kali terbukti
   salah di render nyata), melainkan struktural: badge di dalam
   tabel TIDAK BOLEH nowrap (aturan penangkal di bawah — spesifisitas
   ID + 3 class mengalahkan utilitas Bootstrap), tabel padat
   .table-padat (font/padding lebih kecil lagi, dipakai keempat
   halaman bermasalah), dan overflow WAJIB tertahan di dalam
   .table-responsive (max-width 100% + overflow-x auto) supaya
   halaman sendiri tidak pernah bergeser horizontal. Batas jujur:
   tabel terlebar (proposal-disetujui, 8 kolom) butuh konten
   ~584px, jadi muat tanpa scroll horizontal sampai lebar CSS
   ~864px (setara layar 1341px fisik pada scaling 150% = 894px
   CSS); di bawah itu tabel scroll di dalam card, bukan halaman. */
#mainContent .table-responsive {
    max-width: 100%;
}
#mainContent .table .badge.text-nowrap {
    white-space: normal;
}
#mainContent .table-padat {
    font-size: .8rem;
}
#mainContent .table-responsive .table-padat > :not(caption) > * > * {
    padding: .35rem .4rem;
}

/* F5 (uji manual 29 Nov 2026) — tabel lebar tidak boleh membuat
   HALAMAN overflow horizontal di layar ~1341px (dan ~894px CSS
   pada scaling Windows 150%). Aturan ini melengkapi, bukan
   menggantikan, perbaikan L1/UB5 di <style> layouts/app.blade.php.
   Prinsipnya: scroll horizontal WAJIB tertahan di dalam wadah
   tabel sendiri, bukan di halaman. `table-layout: fixed` tetap
   TIDAK dipakai (pernah memecah kata per huruf), dan lebar
   minimum inline di <th> tidak di-override (anggaran lebar
   per halaman sudah dihitung di L1/UB5; menimpa semuanya dengan
   !important akan memampatkan kolom). */
#mainContent .table-responsive {
    overflow-x: auto;
    max-width: 100%;
    -webkit-overflow-scrolling: touch;
}

/* Wadah tabel harus boleh menyusut: tanpa min-width: 0, kolom
   flex/grid (.row > .col-*) dan .card menahan lebar minimum
   otomatisnya sehingga .table-responsive ikut meluber keluar
   kartu dan halaman ikut bergeser. */
#mainContent .card,
#mainContent .card-body,
#mainContent .main-card,
#mainContent .row > * {
    min-width: 0;
}

/* Tabel yang TIDAK dibungkus .table-responsive (mis. tabel master
   admin/skema, periode, pengumuman, fakultas, error-report):
   jadikan tabel itu sendiri wadah scroll-nya. display: block +
   overflow-x: auto membuat tabel bisa di-scroll di dalam kartu
   tanpa memaksa halaman melebar; layout kolom di dalamnya tetap
   dihitung algoritma tabel lewat anonymous table box. Hanya
   berlaku di dalam #mainContent, jadi tabel PDF/print di luar
   layout ini tidak tersentuh.
   Dikecualikan: SEMUA tabel FullCalendar di dalam .fc — display:
   block merusak layout tabelnya sehingga grid bulan terlihat
   kosong padahal DOM-nya lengkap (kalender blank, 30 Nov 2026).
   Pengecualian lama berbasis class .fc-scrollgrid saja TIDAK
   cukup (Tugas E, 30 Nov 2026): FullCalendar 6.1.8 me-render
   tabel lain tanpa class itu — table.fc-col-header (header
   kolom), table.fc-scrollgrid-sync-table (isi daygrid), tabel
   slot timegrid dan tabel sumbu jam yang bahkan TIDAK PUNYA
   class (theme.getClass("table") kosong di tema standar) —
   semuanya tetap kena aturan ini. Lebih parah lagi, CSS
   FullCalendar sendiri memberi `.fc-scrollgrid-section table
   { height: 1px }` pada tabel-tabel bersarang itu: tidak
   berbahaya bagi tabel asli (height tabel = minimum), tapi
   begitu display: block mengubah tabel jadi block box, 1px
   menjadi tinggi mutlak dan overflow memotong isinya — inilah
   yang meruntuhkan 24 baris slot minggu/hari ke ~0 px, dan
   yang membuat tabel bulan menyusut mengikuti isi
   (shrink-to-fit, kolom ~45 px) beserta event yang terpotong.
   Karena itu pengecualiannya adalah subtree .fc seutuhnya,
   bukan satu nama class. */
#mainContent table:not(.table-responsive table):not(.fc table) {
    display: block;
    overflow-x: auto;
    max-width: 100%;
}

/* Kata panjang yang tidak bisa melipat (email, nama dokumen)
   boleh patah HANYA bila kata utuhnya tidak muat di kolomnya —
   overflow-wrap: break-word + word-break: normal, BUKAN
   break-all/anywhere (lihat peringatan .email-wrap di
   admin/users/index.blade.php). */
#mainContent .table td,
#mainContent .table th {
    overflow-wrap: break-word;
    word-break: normal;
}

/* Jaring pengaman terakhir: halaman sendiri tidak pernah
   bergeser horizontal walau ada elemen yang lolos dari aturan
   di atas. `clip` (bukan `hidden`) supaya tidak membuat scroll
   container baru dan tidak merusak `position: sticky` pada
   #topHeader. */
body {
    overflow-x: clip;
}

/* L2 — modal detail proposal: jangan lebih lebar dari viewport. */
.modal-dialog.modal-xl {
    max-width: min(1140px, calc(100vw - 2rem));
}
.modal-content {
    overflow-wrap: break-word;
}

/* L5 — pil tanggal kanan atas ("27 November 2026") jangan melipat.
   Kolom kanan header tidak boleh menyusut; kolom kiri boleh. */
#mainContent .d-flex.justify-content-between > div {
    min-width: 0;
}
#mainContent .d-flex > .text-end {
    flex-shrink: 0;
}
#mainContent .d-flex > .text-end > div {
    white-space: nowrap;
}

/* L6 — kartu statistik dashboard: label dan angka sejajar.
   Kartu reviewer/pengaju: beri ruang teks lebih lega (padding dan
   ikon lebih kecil) supaya label cukup satu baris di desktop. */
#mainContent .review-stat-card,
#mainContent .pengaju-stat-card {
    padding: 20px;
    gap: 14px;
}
#mainContent .review-stat-card .stat-icon,
#mainContent .pengaju-stat-card .stat-icon {
    width: 52px;
    height: 52px;
    min-width: 52px;
    font-size: 22px;
}
#mainContent .review-stat-card > div:last-child,
#mainContent .pengaju-stat-card > div:last-child {
    min-width: 0;
    flex: 1;
}
#mainContent .stat-label {
    line-height: 1.35;
}
/* Kartu dekan/kepala LPPM/LPPM: baris atas (ikon + label) dibuat
   setinggi ikon supaya angka di bawahnya sejajar antar kartu walau
   label melipat dua baris; label boleh menyusut, bukan mendorong. */
#mainContent .verif-stat-top,
#mainContent .klppm-stat-top,
#mainContent .lppm-stat-top {
    min-height: 45px;
}
#mainContent .verif-stat-label,
#mainContent .klppm-stat-label,
#mainContent .lppm-stat-label {
    min-width: 0;
    line-height: 1.35;
}
/* Sapaan dashboard: konten sambutan boleh menyusut di samping ikon. */
#mainContent .verif-welcome-content,
#mainContent .klppm-welcome-content,
#mainContent .lppm-welcome-content {
    min-width: 0;
}

/* L7 — badge "Belum ada ..." dan tombol "Lihat ..." jangan melipat. */
#mainContent .badge-empty {
    white-space: nowrap;
    display: inline-block;
}

/* Scrollbar sidebar */
#mainNavbar::-webkit-scrollbar {
    width: 5px;
}

#mainNavbar::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,.20);
    border-radius: 10px;
}

/* Responsive */
@media (max-width: 991.98px) {

    :root {
        --sidebar-width: 220px;
    }

    #topHeader {
        margin-left: var(--sidebar-width);
        width: calc(100% - var(--sidebar-width));
        padding: 10px 15px;
    }

    #mainContent {
        margin-left: calc(var(--sidebar-width) + 15px);
        width: calc(100% - var(--sidebar-width) - 30px);
        padding: 15px;
    }

    .user-name {
        max-width: 100px;
    }
}

@media (max-width: 575.98px) {

    #topHeader {
        min-height: 60px;
        padding: 8px 10px;
        gap: 8px;
    }

    #mainContent {
        padding: 12px;
        margin-top: 12px;
        border-radius: 10px;
    }

    .user-name {
        max-width: 90px;
    }

    .sidebar-submenu a,
    .sidebar-submenu .sidebar-disabled {
        font-size: 10.5px;
    }
}

    /* =========================================================
       POPUP PROPOSAL
       ========================================================= */

    .popup-overlay {
        display: none;

        position: fixed;

        top: 0;
        left: 0;

        width: 100%;
        height: 100%;

        background: transparent;

        z-index: 5000;

        justify-content: center;
        align-items: center;
    }

    .popup-overlay.active {
        display: flex;
    }

    .popup-content {
        background: #fff;

        padding: 20px;

        border-radius: 12px;

        max-width: 500px;
        width: 90%;

        box-shadow: 0 5px 15px rgba(0,0,0,.30);

        position: relative;
    }

    .close-popup {
        position: absolute;

        top: 10px;
        right: 10px;

        font-size: 1.5rem;

        cursor: pointer;
    }

    /* =========================================================
       NOTIFIKASI
       ========================================================= */

    .notif-popup-overlay {
        display: none;

        position: fixed;

        inset: 0;

        background: transparent;

        z-index: 4000;

        /* Perbaikan uji ulang ke-3 (tautan dashboard tidak merespons):
           overlay transparan ini menutupi seluruh viewport dan menelan
           klik pertama di mana pun setelah lonceng dibuka. Dibuat tembus
           klik; hanya kotak notifikasi di dalamnya yang menerima klik. */
        pointer-events: none;
    }

    .notif-popup-overlay .notif-popup {
        pointer-events: auto;
    }

    .notif-popup {
        background: #fff;

        border-radius: 12px;

        width: 350px;
        max-height: 80vh;

        overflow: hidden;

        display: flex;
        flex-direction: column;

        box-shadow: 0 5px 15px rgba(0,0,0,.30);

        position: fixed;

        top: 0;
        left: 0;

        right: auto;

        margin: 0 !important;

        transform: none !important;
    }

    .notif-popup.large {
        width: 600px;
        max-height: 90vh;
    }

    .notif-header {
        padding: 10px 15px;

        border-bottom: 1px solid #ddd;

        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .notif-list {
        overflow-y: auto;
        flex: 1;
    }

    .notif-item {
        display: block;
        padding: 10px 15px;
        border-bottom: 1px solid #eee;
        color: inherit;
        text-decoration: none;
    }

    a.notif-item:hover {
        background: #f0f6ff;
        text-decoration: none;
    }

    .notif-item.unread {
        background: #eef7ff;
        border-left: 4px solid #0d6efd;
    }

    .notif-item.unread .notif-title {
        font-weight: 700;
        color: #111827;
    }

    .notif-item.read {
        background: #f8f8f8;
        color: #999;
    }

    .notif-item.read .notif-title {
        font-weight: 500;
    }

    .mark-read {
        cursor: pointer;
        color: #0d6efd;
        font-size: .9rem;
    }

    .mark-read.disabled {
        color: gray;
        cursor: default;
        pointer-events: none;
    }

    /* =========================================================
       KALENDER
       ========================================================= */

    #calendar {
        max-width: 100%;
        margin: 0 auto;
        background: #fff;
        border-radius: 12px;
    }

    /* =========================================================
       TOAST FILE ERROR
       ========================================================= */

    #toastFileError {
        position: fixed;

        top: 70px;
        right: 20px;

        z-index: 99999;

        display: none;
    }

    /* =========================================================
       MOBILE / TABLET
       ========================================================= */

    @media (max-width: 1199.98px) {

        #mainNavbar .navbar-nav {
            padding-top: 8px;
            padding-bottom: 8px;
        }

        #mainNavbar .main-nav-link {
            width: 100%;
        }

        #mainNavbar .dropdown-menu {
            box-shadow: none;
            border: 1px solid rgba(0,0,0,.06);
        }

        .user-name {
            max-width: none;
        }

        #mainNavbar .navbar-left {
            max-height: 70vh;
            overflow-y: auto;
        }
    }

    @media (max-width: 575.98px) {

        #mainContent {
            padding: 12px;
            margin-top: 12px;
            border-radius: 10px;
        }

        .brand-subtitle {
            display: none !important;
        }

        #mainNavbar .navbar-brand {
            min-width: auto;
        }

        .notif-popup {
            width: calc(100vw - 20px);
        }
    }
    .brand-logo img {
    width: 180px;
    height: 65px;
    object-fit: contain;
    display: block;
    margin-left: -200px;
}


/* ==========================================
   E-HIBAH MODERN UI ENHANCEMENT
   ========================================== */

:root {
    --sidebar-bg: #123b2e;
    --sidebar-hover: #1b503d;
    --sidebar-active: #24734f;
    --primary-green: #16834a;
    --soft-green: #edf7f0;
}

/* BACKGROUND */
body {
    background: #f3f7f4 !important;
}

/* SIDEBAR */
#mainNavbar {
    background: linear-gradient(180deg, #123b2e 0%, #0d3025 100%) !important;
    box-shadow: 5px 0 25px rgba(15, 45, 32, 0.08);
}

.sidebar-brand {
    padding: 25px 15px 22px !important;
    margin-bottom: 18px !important;
    border-bottom: 1px solid rgba(255,255,255,.08);
}

.brand-logo img {
    width: 200px !important;
    transition: .3s ease;
}

#mainNavbar .main-nav-link {
    margin: 5px 12px !important;
    width: calc(100% - 24px) !important;
    padding: 13px 16px !important;
    border-radius: 10px !important;
    font-size: 13px !important;
}

#mainNavbar .main-nav-link:hover {
    background: rgba(255,255,255,.09) !important;
    transform: translateX(3px);
}

#mainNavbar .main-nav-link-active {
    background: linear-gradient(135deg, #278357, #319968) !important;
    box-shadow: 0 4px 12px rgba(20, 120, 70, .18);
}

.sidebar-submenu a:hover {
    background: rgba(255,255,255,.08) !important;
}

/* HEADER */
#topHeader {
    background: rgba(255,255,255,.92) !important;
    min-height: 78px !important;
    border-bottom: 1px solid #e8eee9 !important;
    box-shadow: 0 3px 15px rgba(30,60,40,.035) !important;
}

/* MAIN CONTENT */
#mainContent {
    background: #ffffff !important;
    border: 1px solid #e8eee9;
    box-shadow: 0 8px 30px rgba(30,60,40,.045);
    border-radius: 20px !important;
    padding: 32px !important;
}

/* HEADINGS */
#mainContent h1,
#mainContent h2,
#mainContent h3 {
    color: #1c3327;
    font-weight: 700;
}

/* CARDS */
#mainContent .card {
    border: 1px solid #e8eee9 !important;
    border-radius: 15px !important;
    box-shadow: 0 5px 20px rgba(30,60,40,.04) !important;
    transition: .25s ease;
}

#mainContent .card:hover {
    box-shadow: 0 8px 25px rgba(30,60,40,.08) !important;
}

/* BUTTONS */
#mainContent .btn-primary {
    background: #16834a !important;
    border-color: #16834a !important;
    border-radius: 9px !important;
}

#mainContent .btn-primary:hover {
    background: #116b3c !important;
    border-color: #116b3c !important;
}

#mainContent .btn-outline-primary {
    color: #16834a !important;
    border-color: #16834a !important;
    border-radius: 9px !important;
}

#mainContent .btn-outline-primary:hover {
    background: #16834a !important;
    color: white !important;
}

/* TABLE — sudut membulat tabel data. Dikecualikan: semua tabel
   FullCalendar di dalam .fc (lihat catatan Tugas E pada aturan
   display:block di atas): overflow: hidden pada tabel slot
   timegrid ikut memotong baris slot yang tingginya sudah 1px
   karena `.fc-scrollgrid-section table { height: 1px }`. */
#mainContent table:not(.fc table) {
    border-radius: 12px;
    overflow: hidden;
}

#mainContent thead {
    background: #edf7f0;
}

/* NOTIFICATION */
#topHeader .notification-link:hover {
    background: #edf7f0 !important;
    border-radius: 12px;
}

/* PROFILE */
#topHeader .user-avatar {
    background: #e8f5ed !important;
    color: #16834a !important;
}

/* SMOOTH */
#mainContent,
#mainNavbar,
#topHeader,
#mainContent .card,
#mainContent .btn {
    transition: all .25s ease;
}


/* ======================================
   SIDEBAR BRAND & HEADER REFINEMENT
   ====================================== */

/* SIDEBAR LEBIH TERANG */
#mainNavbar {
    background: #246B4B !important;
}

/* BRAND SIDEBAR */
.sidebar-brand {
    min-height: 100px !important;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px !important;
    border-bottom: 1px solid rgba(255,255,255,.12) !important;
}

.sidebar-brand-text {
    font-size: 25px;
    font-weight: 800;
    letter-spacing: 1px;
    color: #ffffff;
}

/* MENU SIDEBAR */
#mainNavbar .main-nav-link {
    color: #f3fff7 !important;
}

#mainNavbar .main-nav-link:hover {
    background: rgba(255,255,255,.13) !important;
}

#mainNavbar .main-nav-link-active {
    background: #2F805A !important;
}

/* HEADER */
#topHeader {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
}

/* LOGO DI HEADER */
.header-logo {
    display: flex;
    align-items: center;
    margin-right: auto;
}

.header-logo img {
    width: 145px;
    height: auto;
    object-fit: contain;
}

.header-logo a {
    display: flex;
    align-items: center;
}

/* RESPONSIVE LOGO */
@media (max-width: 575.98px) {
    .header-logo img {
        width: 110px;
    }

    .sidebar-brand-text {
        font-size: 20px;
    }
}

/* ==================================
   COLLAPSIBLE SIDEBAR
   ================================== */

:root {
    --sidebar-width: 220px;
    --sidebar-collapsed-width: 75px;
}

#mainNavbar {
    width: var(--sidebar-width) !important;
    transition: width .3s ease;
}

#topHeader {
    margin-left: var(--sidebar-width) !important;
    width: calc(100% - var(--sidebar-width)) !important;
    transition: margin .3s ease, width .3s ease;
}

#mainContent {
    margin-left: calc(var(--sidebar-width) + 20px) !important;
    width: calc(100% - var(--sidebar-width) - 40px) !important;
    transition: margin .3s ease, width .3s ease;
}

/* Tombol toggle */
.sidebar-brand {
    display: flex !important;
    align-items: center;
    justify-content: space-between !important;
}

.sidebar-toggle {
    border: none;
    background: rgba(255,255,255,.12);
    color: white;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    cursor: pointer;
    transition: .2s ease;
}

.sidebar-toggle:hover {
    background: rgba(255,255,255,.25);
}

/* SIDEBAR KECIL */
body.sidebar-collapsed {
    --sidebar-width: 75px;
}

body.sidebar-collapsed #mainNavbar {
    width: 75px !important;
}

body.sidebar-collapsed .sidebar-brand {
    justify-content: center !important;
}

body.sidebar-collapsed .sidebar-brand-title,
body.sidebar-collapsed .sidebar-label,
body.sidebar-collapsed #mainNavbar .main-nav-link span,
body.sidebar-collapsed #mainNavbar .main-nav-link .menu-text,
body.sidebar-collapsed .sidebar-submenu,
body.sidebar-collapsed #mainNavbar .dropdown-toggle::after {
    display: none !important;
}

body.sidebar-collapsed #mainNavbar .main-nav-link {
    justify-content: center !important;
    padding: 12px 0 !important;
    margin: 5px 10px !important;
    width: calc(100% - 20px) !important;
}

body.sidebar-collapsed #mainNavbar .main-nav-link i {
    margin: 0 !important;
}

body.sidebar-collapsed .sidebar-toggle {
    position: absolute;
    right: -17px;
    top: 28px;
    background: #ffffff;
    color: #246B4B;
    border: 1px solid #e2e8e3;
    box-shadow: 0 3px 10px rgba(0,0,0,.12);
    z-index: 3200;
}

/* Responsif */
@media (max-width: 991.98px) {
    #mainContent {
        padding: 15px !important;
    }
}


/* RESPONSIVE E-HIBAH - TAMBAHAN SAJA
   L11 (4 Des 2026): breakpoint blok ini 991.98px -> 767.98px.
   Aturan di sini (sidebar 75px, margin konten 95px) mengasumsikan
   sidebar strip — di rentang 768-991.98px sidebar kini docked
   220px (jendela user ~1271px dengan scaling Windows >=150%
   memberi lebar CSS ~847px, sebelumnya jatuh ke mode drawer). */
@media (max-width: 767.98px) {
    body {
        --sidebar-width: 75px;
    }

    /* L11 (uji manual #22): aturan #mainNavbar 75px + sembunyikan
       label + pusatkan tautan DIHAPUS dari blok ini — ketiganya
       bertentangan dengan drawer 260px di bawah (SIDEBAR DRAWER)
       dan membuat sidebar tampil sebagai strip ikon sempit.
       Lebar ciut desktop 75px tetap diatur aturan
       body.sidebar-collapsed di atas. */
    #topHeader {
        margin-left: 75px !important;
        width: calc(100% - 75px) !important;
        padding-left: 15px;
        padding-right: 15px;
    }

    #mainContent {
        margin-left: 95px !important;
        width: calc(100% - 115px) !important;
        padding: 20px !important;
        min-width: 0;
    }
}

@media (max-width: 575.98px) {
    #topHeader {
        min-height: 60px;
        padding: 8px 10px;
        gap: 8px;
    }

    #mainContent {
        margin-left: 85px !important;
        width: calc(100% - 100px) !important;
        padding: 12px !important;
        margin-top: 12px;
        border-radius: 12px !important;
    }

    #mainContent .table-responsive {
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    #mainContent .card,
    #mainContent .card-body,
    #mainContent .row > * {
        min-width: 0;
    }

    .header-logo img {
        max-width: 120px;
        height: auto;
    }

    .user-name {
        max-width: 75px;
    }
}


/* SIDEBAR DRAWER UNTUK TABLET DAN HP
   L11 (4 Des 2026): breakpoint drawer 991.98px -> 767.98px.
   Jendela laptop user ~1271px dengan scaling Windows >=150%
   memberi lebar CSS ~847px — di bawah 991.98px lama sehingga
   sidebar selalu tersembunyi (hanya hamburger) meski sudah
   Ctrl+0 + reload (Ctrl+0 hanya mereset zoom Chrome, bukan
   scaling Windows). Di rentang 768-991.98px sidebar kini
   docked 220px (aturan :root --sidebar-width: 220px + blok
   991.98px di atas); drawer hanya berlaku di bawah 767.98px. */
#mobileMenuToggle,
#mobileSidebarOverlay {
    display: none;
}

@media (max-width: 767.98px) {
    #mainNavbar {
        position: fixed !important;
        top: 0;
        left: 0;
        bottom: 0;
        width: 260px !important;
        transform: translateX(-100%);
        transition: transform .3s ease;
        z-index: 3100;
    }

    body.mobile-sidebar-open #mainNavbar {
        transform: translateX(0);
    }

    /* Kembalikan nama menu saat drawer terbuka */
    #mainNavbar .sidebar-brand-title,
    #mainNavbar .sidebar-label,
    #mainNavbar .main-nav-link span,
    #mainNavbar .sidebar-submenu,
    #mainNavbar .dropdown-toggle::after {
        display: initial;
    }

    #mainNavbar .sidebar-label {
        display: block;
    }

    #mainNavbar .sidebar-submenu {
        display: block;
    }

    #mainNavbar .sidebar-submenu.collapse:not(.show) {
        display: none;
    }

    #mainNavbar .main-nav-link {
        justify-content: flex-start !important;
        padding: 12px 18px !important;
        margin: 4px 12px !important;
        width: calc(100% - 24px) !important;
    }

    #topHeader {
        margin-left: 0 !important;
        width: 100% !important;
        padding-left: 60px !important;
    }

    #mainContent {
        margin-left: 10px !important;
        width: calc(100% - 20px) !important;
        padding: 20px !important;
    }

    #mobileMenuToggle {
        display: flex;
        position: fixed;
        top: 19px;
        left: 12px;
        width: 38px;
        height: 38px;
        align-items: center;
        justify-content: center;
        border: none;
        border-radius: 9px;
        background: #246B4B;
        color: white;
        font-size: 24px;
        z-index: 3205;
        cursor: pointer;
    }

    #mobileSidebarOverlay {
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,.40);
        z-index: 3090;
    }

    body.mobile-sidebar-open #mobileSidebarOverlay {
        display: block;
    }
}

@media (max-width: 575.98px) {
    #mainContent {
        padding: 12px !important;
    }

    #topHeader {
        min-height: 60px;
    }
}


/* PERBAIKAN: TAMPILKAN NAMA MENU SAAT DRAWER HP TERBUKA
   L11 (4 Des 2026): breakpoint mengikuti drawer -> 767.98px. */
@media (max-width: 767.98px) {
    body.mobile-sidebar-open #mainNavbar .sidebar-brand-title,
    body.mobile-sidebar-open #mainNavbar .sidebar-label,
    body.mobile-sidebar-open #mainNavbar .main-nav-link span {
        display: inline !important;
    }

    body.mobile-sidebar-open #mainNavbar .sidebar-label {
        display: block !important;
    }

    body.mobile-sidebar-open #mainNavbar .sidebar-submenu {
        display: block !important;
    }

    body.mobile-sidebar-open #mainNavbar .sidebar-submenu.collapse:not(.show) {
        display: none !important;
    }

    body.mobile-sidebar-open #mainNavbar .main-nav-link {
        justify-content: flex-start !important;
    }

    body.mobile-sidebar-open #mainNavbar .sidebar-brand {
        justify-content: space-between !important;
    }
}

/* PAKSA TAMPILKAN TEKS MENU SAAT DRAWER HP TERBUKA
   L11 (4 Des 2026): breakpoint mengikuti drawer -> 767.98px. */
@media (max-width: 767.98px) {
    body.mobile-sidebar-open.sidebar-collapsed #mainNavbar .sidebar-brand-title,
    body.mobile-sidebar-open.sidebar-collapsed #mainNavbar .main-nav-link span {
        display: inline !important;
        visibility: visible !important;
        opacity: 1 !important;
    }

    body.mobile-sidebar-open.sidebar-collapsed #mainNavbar .sidebar-label {
        display: block !important;
        visibility: visible !important;
    }

    body.mobile-sidebar-open.sidebar-collapsed #mainNavbar .sidebar-submenu {
        visibility: visible !important;
    }

    body.mobile-sidebar-open.sidebar-collapsed #mainNavbar .main-nav-link {
        justify-content: flex-start !important;
    }
/* L11 (uji manual #21) — drawer HP/tablet TIDAK BOLEH menciut.
   Akar masalah: `body.sidebar-collapsed #mainNavbar { width: 75px
   !important; }` (spesifisitas lebih tinggi) mengalahkan lebar
   drawer 260px di media query ini, sehingga drawer yang sedang
   terbuka menyusut jadi strip 75px (teks "E-" / "Hiba", label
   "Dash…") sementara overlay tetap tampil dan hamburger tidak
   memulihkan. Di bawah 767.98px lebar drawer DIPAKSA 260px dan
   tombol toggle dikembalikan ke posisi normal di dalam brand —
   state ciut apa pun yang tertinggal tidak lagi merusak tampilan
   (JS di bawah juga menghapus state itu saat drawer dibuka). */
@media (max-width: 767.98px) {
    body.sidebar-collapsed #mainNavbar {
        width: 260px !important;
    }

    body.sidebar-collapsed .sidebar-toggle {
        position: static;
        right: auto;
        top: auto;
        background: rgba(255,255,255,.12);
        color: #fff;
        border: none;
        box-shadow: none;
        z-index: auto;
    }
}

} /* L11 (uji manual #22): penutup @media PAKSA TAMPILKAN TEKS
     yang hilang — tanpanya blok @media itu tidak pernah
     tertutup (kedalaman kurawal 1 sampai penutup style). */

</style>

    @stack('styles')
    @yield('styles')
</head>
<body>

{{-- Wadah notifikasi flash (success/error) — dipakai script showAlert di bawah.
     Tanpa div ini, session('success')/session('error') tidak pernah tampil
     karena showAlert memanggil appendChild pada null. --}}
<div id="alertPlaceholder" class="position-fixed top-0 end-0 p-3" style="z-index:9999;"></div>
<script>
function tutupPemberitahuan(wrapper, jeda = 5000) {
    if (typeof bootstrap === 'undefined' || !bootstrap.Alert) return;
    setTimeout(() => {
        const elemen = wrapper.querySelector('.alert.show');
        if (elemen) bootstrap.Alert.getOrCreateInstance(elemen).close();
    }, jeda);
}
</script>

@php
    $routeName = \Illuminate\Support\Facades\Route::currentRouteName();
    $isMonitoringMenuActive = in_array($routeName, [
        'monitoring.proposalDikirim',
        'monitoring.proposalPerluDireview',
        'monitoring.proposalSedangDireview',
        'monitoring.proposalDisetujui',
        'monitoring.proposalDitolak',
        'monitoring.proposalDirevisi',
        'monitoring.hasilRevisi',
        'monitoring.kalender',
        'monitoring.kalender.jadwal',
    ]);

    $isReviewerMenuActive = ($routeName === 'admin.reviewer.index');
    $isRiwayatMenuActive = ($routeName === 'admin.riwayatDosen' || $routeName === 'admin.dosen.detail'
        // Rubrik Penilaian (Tier 2, 30 Nov 2026): halamannya ada di
        // submenu Data Hibah, jadi submenu harus terbuka di sana.
        || str_starts_with((string) $routeName, 'admin.rubrik.'));

    // F7 (uji manual 29 Nov 2026): ketiga variabel di atas dihitung
    // tapi TIDAK PERNAH dipakai — submenu selalu dirender tertutup,
    // apa pun halaman aktifnya, sehingga menu tidak pernah
    // mencerminkan posisi pengguna. Dipakai di bawah untuk membuka
    // submenu bagian yang sedang aktif (kelas `show` + aria-expanded
    // pada pemicu). Review memakai gabungan: halaman Kelola Reviewer
    // plus semua halaman daftar review yang ada di submenu itu.
    $isReviewMenuActive = $isReviewerMenuActive || in_array($routeName, [
        'dashboard.reviewer',
        'monitoring.proposalPerluDireview',
        'monitoring.proposalSedangDireview',
        'monitoring.daftarReview',
        'monitoring.reviewSelesai',
        'admin.hasil-review',
    ]);

    // Temuan 4 (uji #11): pola F7 yang sama untuk Pelaporan —
    // sebelumnya tidak ada variabelnya, jadi submenu Pelaporan
    // selalu dirender tertutup di /laporan-kemajuan dan
    // /laporan-akhir. Monev termasuk karena tautannya ada di
    // submenu ini (untuk dekan/kepala LPPM/admin).
    $isPelaporanMenuActive = in_array($routeName, [
        'laporan.kemajuan.index',
        'laporan.akhir.index',
        'monev.index',
        'monev-penilaian.index',
        'logbook.index',
        'luaran.index',
    ]);
@endphp

{{-- =========================
     NAVBAR E-HIBAH
     ========================= --}}
{{-- =========================
     SIDEBAR E-HIBAH
     ========================= --}}
<nav id="mainNavbar" class="shadow-sm">

    {{-- LOGO --}}
  {{-- BRAND SIDEBAR --}}
    <div class="sidebar-brand">
        <div class="sidebar-brand-text">
            <span class="sidebar-brand-title">E-Hibah</span>
        </div>

        <button type="button" id="sidebarToggle" class="sidebar-toggle"
                title="Perbesar / Perkecil Sidebar">
            <i class="bi bi-layout-sidebar-inset"></i>
        </button>
    </div>

    {{-- MENU --}}
    <div class="sidebar-menu">

        <div class="sidebar-label">MENU UTAMA</div>

        {{-- DASHBOARD --}}
        <a href="{{ route('dashboard') }}"
           class="main-nav-link {{ $routeName === 'dashboard' ? 'main-nav-link-active' : '' }}">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>
        </a>

        {{-- INFORMASI --}}
        <div class="sidebar-group">
            <a class="main-nav-link dropdown-toggle"
               data-bs-toggle="collapse"
               href="#menuInformasi">
                <i class="bi bi-megaphone"></i>
                <span>Informasi</span>
            </a>

            <div class="collapse sidebar-submenu" id="menuInformasi">
                <a href="{{ route('proposal.pengumuman') }}">
                    <i class="bi bi-megaphone"></i> Pengumuman Hibah
                </a>
                @if(in_array(Auth::user()->role, ['admin', 'lppm']))
                <a href="{{ route('admin.pengumuman.index') }}">
                    <i class="bi bi-megaphone"></i> Kelola Pengumuman
                </a>
                @endif
                {{-- Kalender Hibah DIHAPUS dari grup Informasi
                     (15 Des 2026): tautan yang sama sudah ada di
                     grup Monitoring sebagai Jadwal & Kalender,
                     jadi menunya dobel. --}}
            </div>
        </div>

        {{-- PENGAJUAN --}}
        @if(in_array(Auth::user()->role, ['pengaju', 'reviewer']))
        <div class="sidebar-group">
            <a class="main-nav-link dropdown-toggle"
               data-bs-toggle="collapse"
               href="#menuPengajuan">
                <i class="bi bi-file-earmark-plus"></i>
                <span>Pengajuan</span>
            </a>

            <div class="collapse sidebar-submenu" id="menuPengajuan">
                <a href="{{ route('proposal.create') }}">
                    <i class="bi bi-plus-circle"></i> Ajukan Proposal
                </a>
                {{-- Menu per kelompok status (16 Des 2026):
                     langsung masuk halaman proposal kelompoknya. --}}
                <a href="{{ route('proposal.index', ['kelompok' => 'draft']) }}">
                    <i class="bi bi-pencil-square"></i> Proposal Draft
                </a>
                <a href="{{ route('proposal.index', ['kelompok' => 'proses']) }}">
                    <i class="bi bi-send"></i> Proposal Dikirim &amp; Proses
                </a>
                <a href="{{ route('proposal.index', ['kelompok' => 'disetujui']) }}">
                    <i class="bi bi-check-circle"></i> Proposal Disetujui
                </a>
                <a href="{{ route('proposal.index', ['kelompok' => 'ditolak']) }}">
                    <i class="bi bi-x-circle"></i> Proposal Ditolak
                </a>
                <a href="{{ route('dosen.cek-kuota') }}">
                    <i class="bi bi-speedometer2"></i> Keikutsertaan Pengajuan
                </a>
                {{-- Batch 1b (perbaikan tertunda pasca-demo, disetujui
                     7 Des 11:38 WIB): Laporan Kemajuan, Laporan Akhir,
                     Logbook, dan Luaran DIHAPUS dari grup Pengajuan —
                     keempatnya sudah ada di grup Pelaporan (duplikat
                     sejak perbaikan L8 uji #20). Grup Pengajuan kini
                     hanya Ajukan Proposal, Proposal Saya, Cek Kuota
                     Pengajuan, dan Monev. --}}
                @if(Auth::user()->role === 'pengaju')
                <a href="{{ route('monev.index') }}">
                    <i class="bi bi-clipboard-check"></i> Monev
                </a>
                @endif
            </div>
        </div>
        @endif

        {{-- VERIFIKASI FAKULTAS (Batch 3: verifikator dihapus,
             verifikasi dilakukan Dekan; LPPM bisa override) --}}
        @if(in_array(Auth::user()->role, ['dekan', 'lppm', 'admin']))
        <div class="sidebar-group">
            <a class="main-nav-link dropdown-toggle"
               data-bs-toggle="collapse"
               href="#menuVerifikasi">
                <i class="bi bi-check2-square"></i>
                <span>Verifikasi</span>
            </a>

            <div class="collapse sidebar-submenu" id="menuVerifikasi">
                @if(Auth::user()->role === 'dekan')
                <a href="{{ route('verifikasi.antrean') }}">
                    <i class="bi bi-hourglass-split"></i> Antrean Verifikasi Fakultas
                </a>
                @endif
                {{-- 17 Des 2026: Daftar Proposal di grup Verifikasi
                     dihapus — halaman yang sama sudah ada sebagai
                     Monitoring → Status Proposal (navigasi ganda). --}}
                <a href="{{ route('monitoring.proposalDisetujui') }}">
                    <i class="bi bi-check-circle"></i> Proposal Disetujui
                </a>
                <a href="{{ route('monitoring.proposalDirevisi') }}">
                    <i class="bi bi-arrow-repeat"></i> Perlu Revisi
                </a>
                <a href="{{ route('monitoring.proposalDitolak') }}">
                    <i class="bi bi-x-circle"></i> Proposal Ditolak
                </a>
            </div>
        </div>
        @endif

        {{-- PLOTTING (LPPM) --}}
        @if(Auth::user()->role === 'lppm')
        <div class="sidebar-group">
            <a class="main-nav-link dropdown-toggle"
               data-bs-toggle="collapse"
               href="#menuPlotting">
                <i class="bi bi-diagram-3"></i>
                <span>Plotting</span>
            </a>

            <div class="collapse sidebar-submenu" id="menuPlotting">
                <a href="{{ route('lppm.plotting') }}">
                    <i class="bi bi-person-plus"></i> Plotting Reviewer
                </a>
                {{-- 17 Des 2026: Pemantauan Review (= Dashboard),
                     Monev, dan Monev Penilaian di grup Plotting
                     dihapus — ganda dengan Dashboard dan grup
                     Pelaporan. --}}
                <a href="{{ route('admin.error-report.index') }}">
                    <i class="bi bi-bug"></i> Laporan Error
                </a>
            </div>
        </div>
        @endif

        {{-- REVIEW --}}
        {{-- Kepala LPPM ikut grup ini (17 Des 2026): tugas
             utamanya meranking di halaman Review Selesai, tetapi
             sebelumnya tidak punya menu sidebar ke sana. Untuk
             kepala_lppm hanya menu Review Selesai yang tampil;
             antrean reviewer dan menu admin tetap dibatasi di
             bawah. Route monitoring.reviewSelesai tidak dibatasi
             role dan route proposal.keputusan mengizinkan
             admin,kepala_lppm. --}}
        @if(in_array(Auth::user()->role, ['reviewer', 'admin', 'kepala_lppm']))
        <div class="sidebar-group">
            <a class="main-nav-link dropdown-toggle{{ $isReviewMenuActive ? '' : ' collapsed' }}"
               data-bs-toggle="collapse"
               href="#menuReview"
               aria-expanded="{{ $isReviewMenuActive ? 'true' : 'false' }}">
                <i class="bi bi-search"></i>
                <span>Review</span>
            </a>

            <div class="collapse sidebar-submenu{{ $isReviewMenuActive ? ' show' : '' }}" id="menuReview">
                @if(in_array(Auth::user()->role, ['reviewer', 'admin']))
                <a href="{{ route('monitoring.proposalPerluDireview') }}">
                    <i class="bi bi-inbox"></i> Perlu Direview
                </a>
                <a href="{{ route('monitoring.proposalSedangDireview') }}">
                    <i class="bi bi-hourglass-split"></i> Sedang Direview
                </a>
                <a href="{{ route('monitoring.daftarReview') }}">
                    <i class="bi bi-list-check"></i> Daftar Review
                </a>
                @endif
                <a href="{{ route('monitoring.reviewSelesai') }}">
                    <i class="bi bi-check2-circle"></i> Review Selesai
                </a>
                {{-- M2/M3 (uji manual #20): halaman hasil review
                     (semua review, /admin/hasil-review) sebelumnya
                     tidak ada di sidebar mana pun. Rutenya hanya
                     diizinkan role admin (routes/web.php, grup
                     role:admin) — LPPM tidak diizinkan, jadi menu
                     ini hanya untuk admin. --}}
                @if(Auth::user()->role === 'admin')
                <a href="{{ route('admin.hasil-review') }}">
                    <i class="bi bi-clipboard-data"></i> Hasil Review
                </a>
                @endif

                @if(Auth::user()->role === 'admin')
                <a href="{{ route('admin.reviewer.index') }}">
                    <i class="bi bi-person-check"></i> Kelola Reviewer
                </a>
                @endif
            </div>
        </div>
        @endif

        {{-- MONITORING --}}
        <div class="sidebar-group">
            <a class="main-nav-link dropdown-toggle{{ $isMonitoringMenuActive ? '' : ' collapsed' }}"
               data-bs-toggle="collapse"
               href="#menuMonitoring"
               aria-expanded="{{ $isMonitoringMenuActive ? 'true' : 'false' }}">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Monitoring</span>
            </a>

            <div class="collapse sidebar-submenu{{ $isMonitoringMenuActive ? ' show' : '' }}" id="menuMonitoring">
                <a href="{{ route('proposal.index') }}">
                    <i class="bi bi-list-check"></i> Status Proposal
                </a>
                {{-- L10 (uji manual #20): "Review Selesai" DIHAPUS
                     dari grup Monitoring — tautan yang sama sudah ada
                     di grup Review (untuk reviewer/admin), jadi peran
                     itu melihatnya dua kali. --}}
                <a href="{{ route('monitoring.hasilRevisi') }}">
                    <i class="bi bi-arrow-clockwise"></i> Hasil Revisi
                </a>
                <a href="{{ route('monitoring.kalender') }}">
                    <i class="bi bi-calendar-event"></i> Jadwal & Kalender
                </a>
            </div>
        </div>

        {{-- PELAPORAN --}}
        <div class="sidebar-group">
            <a class="main-nav-link dropdown-toggle{{ $isPelaporanMenuActive ? '' : ' collapsed' }}"
               data-bs-toggle="collapse"
               href="#menuPelaporan"
               aria-expanded="{{ $isPelaporanMenuActive ? 'true' : 'false' }}">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Pelaporan</span>
            </a>

            <div class="collapse sidebar-submenu{{ $isPelaporanMenuActive ? ' show' : '' }}" id="menuPelaporan">
                <a href="{{ route('laporan.kemajuan.index') }}">
                    <i class="bi bi-file-earmark-arrow-up"></i> Laporan Kemajuan
                </a>
                <a href="{{ route('laporan.akhir.index') }}">
                    <i class="bi bi-file-earmark-check"></i> Laporan Akhir
                </a>
                {{-- L8 (uji manual #20): Logbook + Luaran juga di grup
                     Pelaporan untuk pengaju — sebelumnya hanya ada di
                     grup Pengajuan (submenu tertutup), sehingga
                     pengaju tidak menemukannya di samping Laporan
                     Kemajuan/Akhir. --}}
                @if(Auth::user()->role === 'pengaju')
                <a href="{{ route('logbook.index') }}">
                    <i class="bi bi-journal-text"></i> Logbook
                </a>
                <a href="{{ route('luaran.index') }}">
                    <i class="bi bi-award"></i> Luaran
                </a>
                @endif
                {{-- L9 (uji manual #20): Monev & RTL + Monev Penilaian
                     (PkM) untuk LPPM di grup Pelaporan — sebelumnya
                     hanya dekan/kepala_lppm/admin yang punya "Monev &
                     RTL" di sini, sementara LPPM hanya menemukannya
                     di grup Plotting. --}}
                @if(in_array(Auth::user()->role, ['dekan', 'kepala_lppm', 'admin', 'lppm']))
                <a href="{{ route('monev.index') }}">
                    <i class="bi bi-clipboard-check"></i> Monev & RTL
                </a>
                @endif
                @if(Auth::user()->role === 'lppm')
                <a href="{{ route('monev-penilaian.index') }}">
                    <i class="bi bi-clipboard-check"></i> Monev Penilaian (PkM)
                </a>
                @endif
            </div>
        </div>

        {{-- DATA HIBAH (hanya admin/LPPM: peran lain tidak punya
             menu master, grupnya akan kosong) --}}
        @if(in_array(Auth::user()->role, ['admin', 'lppm']))
        <div class="sidebar-group">
            <a class="main-nav-link dropdown-toggle{{ $isRiwayatMenuActive ? '' : ' collapsed' }}"
               data-bs-toggle="collapse"
               href="#menuDataHibah"
               aria-expanded="{{ $isRiwayatMenuActive ? 'true' : 'false' }}">
                <i class="bi bi-database"></i>
                <span>Data Hibah</span>
            </a>

            <div class="collapse sidebar-submenu{{ $isRiwayatMenuActive ? ' show' : '' }}" id="menuDataHibah">
                {{-- 17 Des 2026: Database Proposal dihapus — halaman
                     yang sama sudah ada sebagai Monitoring → Status
                     Proposal (navigasi ganda). Grup ini hanya untuk
                     admin/LPPM yang punya menu master di bawah. --}}
                @if(in_array(Auth::user()->role, ['admin', 'lppm']))
                <a href="{{ route('admin.skema.index') }}">
                    <i class="bi bi-diagram-3"></i> Master Skema
                </a>
                <a href="{{ route('admin.periode.index') }}">
                    <i class="bi bi-calendar-range"></i> Master Periode
                </a>
                <a href="{{ route('admin.fakultas.index') }}">
                    <i class="bi bi-bank"></i> Master Fakultas
                </a>
                @endif

                @if(Auth::user()->role === 'admin')
                <a href="{{ route('admin.riwayatDosen') }}">
                    <i class="bi bi-person-vcard"></i> Riwayat Dosen
                </a>
                <a href="{{ route('admin.rubrik.index') }}">
                    <i class="bi bi-list-check"></i> Rubrik Penilaian
                </a>
                @endif
            </div>
        </div>
        @endif

        {{-- LAINNYA --}}
        <div class="sidebar-group">
            <a class="main-nav-link dropdown-toggle"
               data-bs-toggle="collapse"
               href="#menuLainnya">
                <i class="bi bi-three-dots"></i>
                <span>Lainnya</span>
            </a>

            <div class="collapse sidebar-submenu" id="menuLainnya">
                {{-- Empat menu di sini (Penetapan & Kontrak, Pendanaan &
                     Keuangan, Luaran & Dampak, Analitik Institusi)
                     dihapus 3 Des 2026: placeholder mati (span tanpa
                     route) dan tidak ada di user story mana pun. --}}
                {{-- Dokumentasi teknis hanya untuk admin (16 Des 2026):
                     isinya panduan teknis sistem, bukan untuk pengusul. --}}
                @if(Auth::user()->role === 'admin')
                <a href="{{ route('dokumentasi') }}">
                    <i class="bi bi-book"></i> Dokumentasi Teknis
                </a>
                @endif
                <a href="{{ route('error-report.create') }}">
                    <i class="bi bi-bug"></i> Laporkan Error
                </a>

                @if(Auth::user()->role === 'admin')
                <a href="{{ route('admin.dokumen.index') }}">
                    <i class="bi bi-gear"></i> Administrasi Sistem
                </a>
                <a href="{{ route('admin.template.index') }}">
                    <i class="bi bi-file-earmark-arrow-up"></i> Template Laporan
                </a>
                <a href="{{ route('admin.error-report.index') }}">
                    <i class="bi bi-bug"></i> Laporan Error
                </a>
                <a href="{{ route('admin.audit-log.index') }}">
                    <i class="bi bi-clock-history"></i> Audit Log
                </a>
                <a href="{{ route('admin.settings.index') }}">
                    <i class="bi bi-sliders"></i> Setelan Admin
                </a>
                @endif
            </div>
        </div>

    </div>
</nav>
<div id="mobileSidebarOverlay"></div>

{{-- =========================
     HEADER ATAS
     ========================= --}}
<div id="topHeader">
    <button type="button" id="mobileMenuToggle"
        aria-label="Buka menu">
    <i class="bi bi-list"></i>
</button>

    {{-- LOGO HEADER --}}
<div class="header-logo">
    <a href="{{ route('landing') }}">
        <img src="{{ asset('image/logo-e-hibah.png') }}"
             alt="Logo E-Hibah">
    </a>
</div>

    {{-- NOTIFIKASI --}}
    @php
        $bellCount = $notif_unread_count ?? 0;
        $bellText  = $bellCount > 99 ? '99+' : $bellCount;
    @endphp

    <a id="notifBell"
       class="notification-link position-relative"
       style="cursor:pointer;"
       title="Notifikasi">

        <i class="bi bi-bell"></i>

        <span id="notifCount"
              class="position-absolute badge rounded-pill bg-danger"
              style="
                display: {{ $bellCount > 0 ? 'inline-block' : 'none' }};
                font-size:10px;
                padding:4px 6px;
                top:2px;
                right:2px;
              ">
            {{ $bellText }}
        </span>
    </a>

    {{-- PROFIL --}}
    <div class="dropdown">
        <a class="dropdown-toggle user-menu"
           href="#"
           data-bs-toggle="dropdown">

            <span class="user-avatar">
                <i class="bi bi-person"></i>
            </span>

            <span class="user-name">
                {{ Auth::user()->name ?? 'Pengguna' }}
            </span>
        </a>

        <ul class="dropdown-menu dropdown-menu-end smooth-dropdown">

            <li>
                <div class="px-3 py-2 user-info">
                    <small class="text-muted d-block">Masuk sebagai</small>
                    <strong>{{ Auth::user()->name ?? 'Pengguna' }}</strong>
                </div>
            </li>

            <li><hr class="dropdown-divider"></li>

            <li>
                <a class="dropdown-item"
                   href="{{ route('profile.show') }}">
                    <i class="bi bi-person-circle me-2"></i> Profil
                </a>
            </li>

            <li>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="dropdown-item">
                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                    </button>
                </form>
            </li>
        </ul>
    </div>
</div>

{{-- Content --}}
<div id="mainContent" class="container content-wrapper mt-3">
    @yield('content')
</div>

{{-- Datalist dosen TIDAK lagi di sini: sebelumnya dirender di layout
     global sehingga nama semua dosen bocor ke HTML setiap halaman
     (mis. /admin/reviewer, merusak assertion pagination).
     Sejak F4 (uji manual 29 Nov 2026), form pengajuan memakai kotak
     saran fetch (anggota) dan filter lokal (komponen RAB) — tidak
     ada lagi datalist di form mana pun. --}}

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. LOGIKA FORMAT RUPIAH (HANYA SATU SCRIPT)
    const biayaDisplay = document.getElementById('biaya_display');
    const biayaHidden = document.getElementById('biaya_hidden');

    if (biayaDisplay) {
        biayaDisplay.addEventListener('input', function(e) {
            let value = this.value.replace(/[^0-9]/g, '');
            if (biayaHidden) biayaHidden.value = value;

            if (value) {
                const formatted = new Intl.NumberFormat('id-ID').format(value);
                this.value = 'Rp ' + formatted;
            } else {
                this.value = '';
            }
        });
    }

    // (Dulu ada handler "Tambah Anggota" di sini yang membuat input
    // dengan list ke datalist global — dihapus: masing-masing form
    // pengajuan punya handler sendiri. Handler ganda di layout ini
    // menambah DUA baris tiap klik di halaman edit.)
});

// (F4, uji manual 29 Nov 2026: script pendeteksi pilihan datalist
// "nama_ketua" dihapus — datalist sudah tidak ada lagi, form
// pengajuan memakai kotak saran.)
</script>

<script>
    const biayaDisplay = document.getElementById('biaya_display');
    const biayaHidden = document.getElementById('biaya_hidden');

    // Hanya di halaman form proposal (sebelumnya melempar TypeError di
    // semua halaman lain karena elemennya tidak ada).
    if (biayaDisplay && biayaHidden) {
        biayaDisplay.addEventListener('keyup', function(e) {
        let numberString = this.value.replace(/[^,\d]/g, '').toString();
        let split = numberString.split(',');
        let sisa = split[0].length % 3;
        let rupiah = split[0].substr(0, sisa);
        let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }

        rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;

        this.value = 'Rp ' + rupiah;
        biayaHidden.value = numberString.replace(/\./g, '');
        });
    }
</script>

{{-- Notifikasi --}}
<div id="notifPopup" class="notif-popup-overlay">
    <div id="notifBox" class="notif-popup">
        <div class="notif-header">
            <h5 class="m-0 fw-bold">Notifikasi</h5>
            <div class="d-flex align-items-center gap-3">
                <span id="markRead" class="mark-read">Sudah dibaca semua</span>
            </div>
        </div>
        <div id="notifList" class="notif-list">
            <div class="text-center text-secondary py-3">Memuat notifikasi...</div>
        </div>
    </div>
</div>

{{-- Toast File Error --}}
<div id="toastFileError" class="toast align-items-center text-white bg-danger border-0 position-fixed" style="top:70px;right:20px;z-index:99999;" role="alert">
    <div class="d-flex">
        <div class="toast-body">Format file tidak valid! Hanya PDF/DOC/DOCX yang diperbolehkan.</div>
    </div>
</div>

{{-- Scripts (bundle Bootstrap sudah dimuat di <head>, lihat atas).
     FullCalendar TIDAK dimuat di sini: paket v6 tidak punya
     `main.min.js` (404 — v6 memakai `index.global.min.js`, yang
     dimuat tiap halaman kalender lewat @push('scripts')). Skrip
     sinkron yang 404 itu juga menunda SEMUA skrip akhir body —
     termasuk pengikat klik lonceng (D5, uji regresi 29 Nov 2026)
     — sampai CDN menjawab. --}}

<script>
document.addEventListener("DOMContentLoaded",()=>{

    // FLASH MESSAGE
    const alertPlaceholder=document.getElementById('alertPlaceholder');
    const success=@json(session('success'));
    const error=@json(session('error'));
    function showAlert(message,type='success'){
        const wrapper=document.createElement('div');
        wrapper.innerHTML=`<div class="alert alert-${type} alert-dismissible fade show" role="alert"><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
        wrapper.querySelector('.alert').prepend(document.createTextNode(String(message ?? '')));
        alertPlaceholder.appendChild(wrapper);
        tutupPemberitahuan(wrapper);
    }
    if(success) showAlert(success,'success');
    if(error) showAlert(error,'danger');

    // POPUP PROPOSAL
    const popup=document.getElementById("proposalPopup");
    const openBtn = document.getElementById("openPopupBtn");
    const closeBtn=document.getElementById("closePopupBtn");
    if(openBtn && popup){
        openBtn.addEventListener("click",(e)=>{
            e.preventDefault();
            popup.classList.add("active");
        });
    }
    if(closeBtn && popup) closeBtn.addEventListener("click",()=>popup.classList.remove("active"));

    // (Dulu ada handler "Tambah Anggota" kedua di sini (onclick, membuat
    // input dengan list ke datalist global) plus dua delegasi hapus
    // yang sama persis — semuanya dihapus: form edit punya handler
    // tambah/hapus sendiri yang benar (daftar anggota, hapus via
    // .anggota-row), form create punya tambahAnggota()/hapusAnggota()
    // sendiri. Handler ganda di layout ini menambah baris ganda tiap
    // klik di halaman edit, dan delegasi hapusnya melempar TypeError
    // karena baris edit tidak punya leluhur .input-group.)


    // ==========================================
    // ✅ NOTIF TENGGAT MUNCUL SAAT LOGIN (TETAP)
    // ==========================================
    const showDeadlinePopup = (title, message) => {
        if (!alertPlaceholder) return;

        const wrapper = document.createElement('div');
        wrapper.innerHTML = `
            <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert" style="min-width:min(320px,100%);max-width:100%;">
                <div class="fw-bold"></div>
                <div class="small"></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        wrapper.querySelector('.fw-bold').textContent = title;
        wrapper.querySelector('.small').textContent = message || '';
        alertPlaceholder.appendChild(wrapper);

        tutupPemberitahuan(wrapper, 8000);
    };

    const runDeadlineCheckOnce = async () => {
        try {
            if (sessionStorage.getItem('deadline_check_done') === '1') return;
            sessionStorage.setItem('deadline_check_done', '1');

            const res = await fetch("{{ route('notifications.deadlineCheck') }}", {
                cache: "no-store",
                credentials: "include",
                headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
            });

            const data = await res.json();
            const popups = data.popups || [];

            if (popups.length > 0) {
                popups.forEach(p => showDeadlinePopup(p.title, p.message));
                if (window.ehibahUpdateNotifCount) window.ehibahUpdateNotifCount();
            }
        } catch(e) {}
    };

    runDeadlineCheckOnce();

});
</script>

<script>
(function () {
    // Bug #9 — lonceng + badge notifikasi dipasang DI SINI (langsung saat
    // skrip akhir body ini dieksekusi), BUKAN di dalam DOMContentLoaded.
    // Akar masalah: handler lonceng baru terpasang setelah DOMContentLoaded,
    // yang menunggu skrip sinkron FullCalendar dari CDN selesai diunduh;
    // sementara itu lonceng di header sudah tampil dan bisa diklik, sehingga
    // klik pertama tidak menampilkan popup (klik berikutnya baru jalan).
    // Semua elemen yang dipakai (#notifBell, #notifPopup, #notifBox,
    // #notifList, #notifCount, #markRead) sudah ada di DOM karena skrip ini
    // berada di akhir body. Pengecekan tenggat saat login tetap di
    // DOMContentLoaded dan memanggil updateNotifCount lewat
    // window.ehibahUpdateNotifCount di bawah.

    // Sama seperti showAlert di DOMContentLoaded di bawah (tidak bisa
    // dipakai dari sini karena showAlert hidup di dalam closure itu).
    const notifAlert = function (message, type) {
        const holder = document.getElementById('alertPlaceholder');
        if (!holder) return;
        const wrapper = document.createElement('div');
        wrapper.innerHTML = `<div class="alert alert-${type || 'info'} alert-dismissible fade show" role="alert"><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
        wrapper.querySelector('.alert').prepend(document.createTextNode(String(message ?? '')));
        holder.appendChild(wrapper);
        tutupPemberitahuan(wrapper);
    };

    // =========================
    // NOTIFIKASI (BELL + COUNT)
    // =========================
    const notifBell=document.getElementById("notifBell");
    const notifPopup=document.getElementById("notifPopup");
    const notifBox=document.getElementById("notifBox");
    const notifList=document.getElementById("notifList");
    const notifCount=document.getElementById("notifCount");
    const markReadBtn=document.getElementById("markRead");

    // M5 (uji manual #20): tautan tujuan item notifikasi yang
    // menyimpan proposal_id — halaman tinjau proposal terkait.
    const tinjauUrlTemplate = "{{ route('proposal.tinjau', ['id' => '__PROPOSAL_ID__']) }}";

    // (a) (uji manual #21): endpoint tandai-satu-baca.
    const markOneReadUrlTemplate = "{{ route('notifications.markAsRead', ['notification' => '__NOTIF_ID__']) }}";

    const initialUnreadFromBlade = parseInt(@json($notif_unread_count ?? 0)) || 0;
    let lastUnreadFromList = initialUnreadFromBlade;

    const setBadge = (count) => {
        if (!notifCount) return;
        if (!count || count <= 0) {
            notifCount.style.display = "none";
            notifCount.textContent = "0";
            return;
        }
        notifCount.style.display = "inline-block";
        notifCount.textContent = count > 99 ? "99+" : String(count);
    };

    const updateNotifCount = async (force = false) => {
        try {
            const res = await fetch("{{ route('notifications.count') }}", {
                cache: "no-store",
                credentials: "include",
                headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
            });

            if (!res.ok) {
                if (force) setBadge(lastUnreadFromList);
                return;
            }

            const data = await res.json();
            const apiUnread = parseInt((data.unread ?? data.count ?? 0));

            // ✅ jaga biar badge ga tiba2 ilang sebelum list kebaca
            const finalUnread = Number.isFinite(apiUnread) ? Math.max(apiUnread, lastUnreadFromList) : lastUnreadFromList;
            setBadge(finalUnread);
        } catch(e) {
            if (force) setBadge(lastUnreadFromList);
        }
    };

    // (a) (uji manual #21): tandai SATU notifikasi dibaca.
    // Dipanggil saat item diklik — highlight + badge diperbarui
    // optimistis dulu, lalu endpoint dipanggil dengan keepalive
    // supaya tidak batal saat tautan item langsung bernavigasi
    // ke halaman tinjau. Bila server menjawab, badge
    // disinkronkan ke angka sisa belum-dibaca dari server.
    // Bila gagal, tampilan optimistis dibiarkan — pemuatan
    // daftar berikutnya menyinkronkan ulang.
    const markOneAsRead = async (notifId, itemEl) => {
        if (!notifId || !itemEl) return;
        itemEl.classList.remove('unread');
        itemEl.classList.add('read');
        lastUnreadFromList = Math.max(0, lastUnreadFromList - 1);
        setBadge(lastUnreadFromList);

        try {
            const res = await fetch(markOneReadUrlTemplate.replace('__NOTIF_ID__', notifId), {
                method: "POST",
                credentials: "include",
                keepalive: true,
                headers: {
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            });

            if (res.ok) {
                const data = await res.json().catch(() => null);
                if (data && Number.isFinite(parseInt(data.unread))) {
                    lastUnreadFromList = parseInt(data.unread);
                    setBadge(lastUnreadFromList);
                }
            }
        } catch(e) {}
    };

    const loadNotifications = async () => {
        try {
            const res = await fetch("{{ route('notifications.fetch') }}", {
                cache: "no-store",
                credentials: "include",
                headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
            });

            if (!res.ok) {
                notifList.innerHTML = '<div class="text-center py-3 text-danger">Gagal memuat notifikasi.</div>';
                return;
            }

            const data = await res.json();

            notifList.innerHTML = data.length ? '' : '<div class="text-center py-3">Tidak ada notifikasi.</div>';

            lastUnreadFromList = (data || []).filter(n => !n.is_read).length;
            setBadge(lastUnreadFromList);

            // Lonceng reviewer mati total (uji manual #22): satu item
            // rusak tidak boleh mematikan seluruh daftar — tiap item
            // dirender di try/catch sendiri; item yang gagal dilewati
            // dan sisanya tetap tampil.
            data.forEach(notif => {
                try {
                // M5 (uji manual #20): sebelumnya item selalu <div>
                // tanpa tautan apa pun, jadi notifikasi tidak bisa
                // dibuka. Bila notifikasi menyimpan proposal_id,
                // jadikan <a> ke halaman tinjau proposal itu
                // (fetch() mengembalikan proposal_id apa adanya —
                // Notification tidak punya $hidden); tanpa
                // proposal_id tetap <div> biasa.
                const item = document.createElement(notif.proposal_id ? 'a' : 'div');
                item.className = `notif-item ${notif.is_read ? 'read' : 'unread'}`;
                if (notif.proposal_id) {
                    item.href = tinjauUrlTemplate.replace('__PROPOSAL_ID__', notif.proposal_id);
                }

                for (const [kelas, teks] of [
                    ['notif-title', notif.title],
                    ['small text-muted', notif.message],
                    ['small text-primary mt-1', notif.remaining_text],
                ]) {
                    if (!teks) continue;
                    const baris = document.createElement('div');
                    baris.className = kelas;
                    baris.textContent = teks;
                    item.appendChild(baris);
                }

                // (a) (uji manual #21): klik item menandai
                // notifikasi itu dibaca (sebelumnya tidak ada
                // endpoint tandai-satu-baca, jadi badge tetap dan
                // highlight biru tidak hilang).
                if (!notif.is_read) {
                    item.addEventListener('click', () => {
                        markOneAsRead(notif.id, item);
                    });
                }

                notifList.appendChild(item);
                } catch (err) {
                    console.warn('[ehibah-notif] item notifikasi dilewati:', err);
                }
            });

            updateNotifCount();
        } catch(e) {
            notifList.innerHTML = '<div class="text-center py-3 text-danger">Gagal memuat notifikasi.</div>';
            setBadge(lastUnreadFromList);
        }
    };

    // ✅ posisikan popup tepat di bawah bell (sudut kanan popup nempel ke icon bell)
    const positionNotifBox = () => {
        if (!notifBell || !notifBox) return;

        const icon = notifBell.querySelector('i.bi-bell') || notifBell;
        const rect = icon.getBoundingClientRect();

        const boxW = notifBox.offsetWidth || 350;
        const boxH = notifBox.offsetHeight || 300;

        let top = rect.bottom;
        let left = rect.right - boxW;

        if (left < 8) left = 8;
        if (left + boxW > window.innerWidth - 8) left = window.innerWidth - boxW - 8;

        if (top + boxH > window.innerHeight - 8) {
            top = rect.top - boxH;
            if (top < 8) top = 8;
        }

        notifBox.style.top = `${Math.round(top)}px`;
        notifBox.style.left = `${Math.round(left)}px`;
        notifBox.style.right = 'auto';
    };

    // ✅ badge nongol tanpa klik bell
    setBadge(initialUnreadFromBlade);
    updateNotifCount(true);
    setInterval(updateNotifCount, 30000);

    // D5 (uji regresi 29 Nov 2026): klik lonceng HANYA MEMBUKA popup,
    // tidak lagi menutupnya (toggle). Klik kedua adalah perilaku wajar
    // saat daftar belum termuat — untuk reviewer, loadNotifications()
    // lebih dulu menjalankan generateDeadlineNotifsForReviewer di
    // server sehingga popup sempat tampil kosong ("Memuat
    // notifikasi...") — dan dulu klik kedua itu MENUTUP popup,
    // sehingga yang teramati adalah "lonceng tidak membuka popup"
    // (LPPM/reviewer diklik 2x, admin/pengaju 1x). Penutup popup
    // tetap: klik di luar kotak, tombol Escape, dan "Sudah dibaca
    // semua" (tidak menutup — perilaku lama dipertahankan).
    // Lonceng reviewer mati total (uji manual #22): panel tidak
    // pernah terbuka untuk akun reviewer (7+ percobaan) sementara
    // akun lain normal. Dari kode, popup dibuka lewat display:block
    // SEBELUM fetch — jadi kegagalan fetch/render tidak bisa
    // menjelaskan panel yang tidak pernah muncul; yang tersisa
    // adalah handler yang tidak terpasang / klik yang tidak sampai.
    // Sebagai pengaman kedua, logika buka popup ditaruh di
    // openNotifPopup() dan dipanggil dari handler langsung PADA
    // lonceng maupun dari delegasi di document (klik pada lonceng
    // yang lolos dari handler langsung tetap membuka popup).
    const openNotifPopup = async () => {
        if (!notifPopup) return;
        if (notifPopup.style.display === "block") {
            positionNotifBox();
            return;
        }
        notifPopup.style.display = "block";
        positionNotifBox();
        await loadNotifications();
        requestAnimationFrame(() => positionNotifBox());
    };

    if(notifBell) notifBell.addEventListener("click", async (e) => {
        e.preventDefault();
        await openNotifPopup();
    });

    // Jalur kedua: klik pada lonceng yang tidak ditangkap handler
    // langsung tetap membuka popup. Bila popup sudah terbuka oleh
    // handler langsung, openNotifPopup() hanya memosisikan ulang
    // (dan penutup popup di bawah tetap mengabaikan klik di lonceng).
    document.addEventListener("click", function (e) {
        if (!e.target || !e.target.closest || !e.target.closest("#notifBell")) return;
        if (notifPopup && notifPopup.style.display === "block") return;
        openNotifPopup();
    });

    // Overlay dibuat tembus klik (pointer-events: none), jadi popup
    // ditutup oleh klik di luar kotak notifikasi / lonceng, bukan oleh
    // klik pada overlay itu sendiri (klik itu kini sampai ke halaman).
    document.addEventListener("click", function (e) {
        if (!notifPopup || notifPopup.style.display !== "block") return;
        if (e.target.closest("#notifBox") || e.target.closest("#notifBell")) return;
        notifPopup.style.display = "none";
    });
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && notifPopup && notifPopup.style.display === "block") {
            notifPopup.style.display = "none";
        }
    });

    window.addEventListener('resize', () => {
        if (notifPopup && notifPopup.style.display === 'block') positionNotifBox();
    });
    window.addEventListener('scroll', () => {
        if (notifPopup && notifPopup.style.display === 'block') positionNotifBox();
    }, true);

    // ✅ MARK ALL AS READ (pakai route POST + token CSRF)
    if(markReadBtn){
        markReadBtn.addEventListener("click", async (e) => {
            e.preventDefault();
            e.stopPropagation();

            try {
                const res = await fetch("{{ route('notifications.markAllAsRead') }}", {
                    method: "POST",
                    credentials: "include",
                    headers: {
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });

                if (!res.ok) {
                    notifAlert(`Gagal menandai notifikasi dibaca (HTTP ${res.status}).`, 'danger');
                    return;
                }

                // ✅ sukses -> set 0 dulu biar instan
                lastUnreadFromList = 0;
                setBadge(0);

                await loadNotifications();

                // setelah mark read, biar count ga ke-max balik ke angka lama
                // (karena lastUnreadFromList sudah 0)
                await updateNotifCount(true);

                requestAnimationFrame(() => positionNotifBox());
            } catch(e) {
                notifAlert('Gagal menandai notifikasi dibaca.', 'danger');
            }
        });
    }

    // Dipakai pengecekan tenggat saat login (tetap di DOMContentLoaded).
    window.ehibahUpdateNotifCount = updateNotifCount;
})();
</script>

@stack('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('sidebarToggle');

    if (!toggle) return;

    // L11 (uji manual #21): di mode drawer (lebar CSS <= 767.98px,
    // mis. jendela 1271px dengan scaling 150%) tombol ini BUKAN
    // pengecil sidebar — sidebar sedang tampil sebagai drawer
    // 260px; menciutkannya membuat strip 75px + overlay nyangkut.
    // Jadi di mode drawer tombol ini menutup drawer (overlay ikut
    // hilang) dan menghapus state ciut supaya hamburger berikutnya
    // membuka drawer lebar penuh. Di desktop perilakunya tetap.
    toggle.addEventListener('click', function () {
        if (window.matchMedia('(max-width: 767.98px)').matches) {
            document.body.classList.remove('mobile-sidebar-open');
            document.body.classList.remove('sidebar-collapsed');
            return;
        }
        document.body.classList.toggle('sidebar-collapsed');
    });
});
</script>

<!-- SCRIPT TAMBAHAN UNTUK MENU HP -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const menuButton = document.getElementById('mobileMenuToggle');
    const overlay = document.getElementById('mobileSidebarOverlay');

    if (!menuButton || !overlay) return;

    // L11 (uji manual #22): penjaga saat muat — bila halaman
    // dibuka langsung dalam mode drawer (lebar CSS <= 767.98px),
    // hapus state ciut yang mungkin tertinggal supaya sidebar
    // tidak tampil sebagai strip 75px sejak awal; hamburger
    // berikutnya membuka drawer lebar penuh.
    if (window.matchMedia('(max-width: 767.98px)').matches) {
        document.body.classList.remove('sidebar-collapsed');
    }

    // L11 (uji manual #21): drawer SELALU dibuka lebar penuh —
    // hapus state ciut yang mungkin tertinggal (mis. diciutkan di
    // desktop lalu jendela dikecilkan) sebelum membuka, supaya
    // drawer tidak terbuka sebagai strip 75px.
    menuButton.addEventListener('click', function () {
        if (!document.body.classList.contains('mobile-sidebar-open')) {
            document.body.classList.remove('sidebar-collapsed');
        }
        document.body.classList.toggle('mobile-sidebar-open');
    });

    overlay.addEventListener('click', function () {
        document.body.classList.remove('mobile-sidebar-open');
    });
});
</script>

{{-- Pindahkan semua modal Bootstrap ke <body> (B3, B10). Modal yang dirender
     di dalam #mainContent ikut mengandung-block dari backdrop-filter di
     wadah itu: position:fixed modal jadi relatif terhadap #mainContent
     (bergeser ke kanan selebar sidebar, atas terpotong) dan backdrop
     milik body menutupi modal sehingga tombolnya tidak bisa diklik dan
     Escape tidak menutup. Di <body>, modal kembali terposisi relatif
     terhadap viewport dan backdrop berada di bawahnya. Skrip lokal yang
     sama di halaman daftar proposal kini menjadi redundan tapi dibiarkan
     (tidak berbahaya). --}}
<script>
    document.querySelectorAll('.modal').forEach(function (modal) {
        document.body.appendChild(modal);
    });
</script>

{{-- ============================================================
     POP-UP BERSAMA (Bagian D): pengganti confirm()/alert()/
     prompt() bawaan browser. Dialog browser menampilkan judul
     domain situs ("... says") — yang disebut user "pop up local
     host". Semua konfirmasi hapus/ubah peran/keputusan kini lewat
     modal Bootstrap ini, dan semua info singkat lewat toast
     (ehibahToast) di #alertPlaceholder yang sama dengan flash.
     Pakai: <form data-ehibah-confirm="pesan?" ...> — submit
     ditahan, modal tampil, form baru terkirim bila dikonfirmasi.
     Atribut opsional: data-ehibah-confirm-title,
     data-ehibah-confirm-label (teks tombol), data-ehibah-confirm-btn
     (kelas tombol, mis. btn-danger). Untuk info tanpa pilihan:
     ehibahAlert(judul, pesan). Untuk toast: ehibahToast(pesan, tipe).
     ============================================================ --}}
<div class="modal fade" id="ehibahConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="ehibahConfirmTitle">Konfirmasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="mb-0 text-secondary" id="ehibahConfirmMessage"></p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" id="ehibahConfirmCancel" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="ehibahConfirmOk">Ya, Lanjutkan</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var modalEl = document.getElementById('ehibahConfirmModal');
    var titleEl = document.getElementById('ehibahConfirmTitle');
    var messageEl = document.getElementById('ehibahConfirmMessage');
    var cancelBtn = document.getElementById('ehibahConfirmCancel');
    var okBtn = document.getElementById('ehibahConfirmOk');
    // Temuan 1 (uji manual regresi #9, 29 Nov 2026): SEMUA alur
    // konfirmasi aplikasi bergantung pada `bootstrap` global dari
    // file lokal di <head> (bootstrap.bundle.min.js — dulu dari CDN;
    // Temuan 1 terjadi saat CDN itu gagal dimuat). Bila file itu gagal
    // dimuat, baris `new bootstrap.Modal(...)` di bawah melempar
    // ReferenceError SEBELUM window.ehibahConfirm sempat terdefinisi
    // — lalu pemanggilnya (mis. handler change select keputusan
    // pendanaan di /proposal-selesai) ikut melempar: modal tidak
    // pernah tampil, form tidak pernah terkirim, dan tidak ada pesan
    // apa pun, sehingga keputusan tampak "tidak tersimpan" walau
    // endpoint-nya sehat (dibuktikan test bb6 + kp). Karena itu
    // modal dibuat null-tolerant: tanpa Bootstrap, konfirmasi jatuh
    // ke dialog bawaan browser (confirm/alert) dan toast tetap
    // tampil sebagai alert biasa — degradasi yang terlihat, bukan
    // kegagalan diam-diam.
    var modal = (typeof bootstrap !== 'undefined' && modalEl) ? new bootstrap.Modal(modalEl) : null;
    var resolveCurrent = null;

    function showModal(title, message, okLabel, okClass, showOk, focusOk) {
        // textContent (bukan innerHTML): pesan berisi nama dari database.
        titleEl.textContent = title || 'Konfirmasi';
        messageEl.textContent = message || '';
        okBtn.textContent = okLabel || 'Ya, Lanjutkan';
        okBtn.className = 'btn ' + (okClass || 'btn-danger');
        okBtn.style.display = showOk === false ? 'none' : '';
        cancelBtn.textContent = showOk === false ? 'Tutup' : 'Batal';
        modal.show();
        // Fokus ke tombol aman (Batal/Tutup), bukan ke aksi destruktif.
        // Pengecualian (L7 uji manual #20): pemanggil boleh meminta
        // fokus ke tombol aksi (focusOk) bila konfirmasinya BUKAN
        // destruktif — mis. "Simpan Keputusan" — supaya Enter
        // mengonfirmasi, bukan membatalkan lalu mengembalikan pilihan.
        modalEl.addEventListener('shown.bs.modal', function onShown() {
            modalEl.removeEventListener('shown.bs.modal', onShown);
            if (focusOk) {
                okBtn.focus();
            } else {
                cancelBtn.focus();
            }
        });
    }

    // Konfirmasi dua pilihan; resolve(true) bila tombol aksi ditekan.
    window.ehibahConfirm = function (options) {
        var opts = typeof options === 'string' ? { message: options } : (options || {});
        // Tanpa Bootstrap (lihat catatan di atas): pakai confirm()
        // bawaan browser agar alur tetap jalan.
        if (!modal) {
            return Promise.resolve(window.confirm((opts.title ? opts.title + '\n\n' : '') + (opts.message || '')));
        }
        return new Promise(function (resolve) {
            resolveCurrent = resolve;
            showModal(opts.title, opts.message, opts.okLabel, opts.okClass, true, opts.focusOk === true);
        });
    };

    // Info satu tombol (pengganti alert()/Swal yang tidak termuat).
    window.ehibahAlert = function (title, message) {
        if (!modal) {
            window.alert((title ? title + '\n\n' : '') + (message || ''));
            return;
        }
        resolveCurrent = null;
        showModal(title, message, '', '', false);
    };

    // Toast di #alertPlaceholder, sama seperti flash server (showAlert).
    window.ehibahToast = function (message, type) {
        var holder = document.getElementById('alertPlaceholder');
        if (!holder) return;
        var wrapper = document.createElement('div');
        wrapper.innerHTML = '<div class="alert alert-' + (type || 'info') + ' alert-dismissible fade show" role="alert"></div>';
        wrapper.querySelector('.alert').textContent = message;
        wrapper.querySelector('.alert').insertAdjacentHTML('beforeend', '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>');
        holder.appendChild(wrapper);
        tutupPemberitahuan(wrapper);
    };

    okBtn.addEventListener('click', function () {
        if (modal) modal.hide();
        if (resolveCurrent) { var r = resolveCurrent; resolveCurrent = null; r(true); }
    });
    modalEl.addEventListener('hidden.bs.modal', function () {
        if (resolveCurrent) { var r = resolveCurrent; resolveCurrent = null; r(false); }
    });
    // Semua form data-ehibah-confirm: tahan submit, tanya dulu lewat
    // modal bersama. form.submit() (bukan requestSubmit) melewati
    // listener ini sehingga tidak berputar.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.hasAttribute('data-ehibah-confirm') || form.dataset.ehibahConfirmed) return;
        e.preventDefault();
        e.stopPropagation();
        window.ehibahConfirm({
            title: form.getAttribute('data-ehibah-confirm-title') || 'Konfirmasi',
            message: form.getAttribute('data-ehibah-confirm'),
            okLabel: form.getAttribute('data-ehibah-confirm-label') || 'Ya, Lanjutkan',
            okClass: form.getAttribute('data-ehibah-confirm-btn') || 'btn-danger'
        }).then(function (ok) {
            if (ok) { form.dataset.ehibahConfirmed = '1'; form.submit(); }
        });
    }, true);
})();
</script>

{{-- ============================================================
     MODAL PRATINJAU DOKUMEN BERSAMA: menampilkan isi dokumen
     (PDF/gambar) langsung di dalam aplikasi lewat iframe, tanpa
     membuka tab baru atau mengunduh dulu. Satu modal untuk semua
     titik preview — tombol di halaman mana pun cukup memakai
     atribut data, tanpa onclick inline (menghindari masalah
     quoting pada judul dokumen):
       <button type="button" data-preview-url="..."
               data-preview-title="..." data-download-url="..."
               data-previewable="1">
     data-previewable dihitung di Blade dari ekstensi file (pdf /
     jpg / jpeg / png / gif / webp -> "1", sisanya "0"). File yang
     tidak bisa di-preview (doc/docx/xlsx) membuka modal yang sama
     dengan pesan "Pratinjau tidak tersedia" (8 Des 2026) — bukan
     tab kosong dan bukan unduhan diam-diam; tombol Download di
     footer modal menjadi jalan keluar. Pakai:
     ehibahPreview(url, judul, downloadUrl) untuk berkas yang bisa
     tampil, ehibahPreviewUnavailable(judul, downloadUrl) untuk
     yang tidak. Route preview mengembalikan file inline bila
     tipenya bisa ditampilkan (pdf/jpg/png); route preview template
     untuk tipe lain mengembalikan halaman pesan yang sama.
     ============================================================ --}}
<div class="modal fade" id="ehibahPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="ehibahPreviewTitle">Pratinjau Dokumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-2">
                <iframe id="ehibahPreviewFrame" style="width: 100%; height: 70vh; border: 0;"></iframe>
                {{-- Pesan bila berkas tidak bisa di-preview browser
                     (docx/xlsx, 8 Des 2026): tampil menggantikan iframe
                     di dalam modal yang sama, bukan tab kosong. --}}
                <div id="ehibahPreviewUnavailable" class="d-none text-center py-5">
                    <i class="bi bi-file-earmark-x display-4 text-muted"></i>
                    <p class="mt-3 mb-1 fw-bold">Pratinjau tidak tersedia untuk tipe file ini.</p>
                    <p class="text-muted small mb-0">File ini tidak bisa ditampilkan di browser — silakan unduh untuk membukanya.</p>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <a href="#" id="ehibahPreviewDownload" class="btn btn-primary" target="_blank">
                    <i class="bi bi-download me-1"></i> Download
                </a>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var modalEl = document.getElementById('ehibahPreviewModal');
    var frameEl = document.getElementById('ehibahPreviewFrame');
    var unavailableEl = document.getElementById('ehibahPreviewUnavailable');
    var titleEl = document.getElementById('ehibahPreviewTitle');
    var downloadEl = document.getElementById('ehibahPreviewDownload');
    // Sama seperti IIFE ehibahConfirm di atas (Temuan 1, uji manual
    // regresi #9): tanpa Bootstrap, `new bootstrap.Modal` melempar
    // sebelum window.ehibahPreview terdefinisi DAN sebelum handler
    // klik delegated di bawah terpasang — tombol preview mati total
    // tanpa pesan. Fallback: buka berkas di tab baru.
    var modal = (typeof bootstrap !== 'undefined' && modalEl) ? new bootstrap.Modal(modalEl) : null;

    // Tampilkan pratinjau dokumen di modal bersama.
    window.ehibahPreview = function (url, title, downloadUrl) {
        if (!modal) {
            window.open(url, '_blank');
            return;
        }
        // textContent (bukan innerHTML): judul berisi nama dari database.
        titleEl.textContent = title || 'Pratinjau Dokumen';
        downloadEl.href = downloadUrl || url;
        if (unavailableEl) unavailableEl.classList.add('d-none');
        frameEl.classList.remove('d-none');
        frameEl.src = url;
        modal.show();
    };

    // Pratinjau tidak tersedia (8 Des 2026): berkas yang tidak bisa
    // ditampilkan browser (docx/xlsx) menampilkan pesan ini DI DALAM
    // modal yang sama — bukan tab kosong dan bukan unduhan diam-diam.
    // Tombol Download di footer modal tetap menjadi jalan keluar.
    window.ehibahPreviewUnavailable = function (title, downloadUrl) {
        if (!modal) {
            window.ehibahToast('Preview tidak tersedia untuk tipe file ini. File diunduh sebagai gantinya.', 'info');
            window.location.href = downloadUrl;
            return;
        }
        titleEl.textContent = title || 'Pratinjau Dokumen';
        downloadEl.href = downloadUrl;
        frameEl.src = '';
        frameEl.classList.add('d-none');
        if (unavailableEl) unavailableEl.classList.remove('d-none');
        modal.show();
    };

    // Bug #6b: tombol Preview pada baris yang berkasnya sudah tidak ada
    // di disk (mis. arsip laporan akhir) tidak boleh membuka tab baru
    // yang hanya menampilkan flash "File tidak ditemukan di server".
    // Route download/preview mengembalikan redirect ke halaman
    // sebelumnya bila berkas tidak ada, jadi periksa dulu dengan HEAD:
    // bila yang kembali berupa berkas (Content-Disposition
    // attachment/inline, atau tipe PDF/gambar), lanjutkan seperti
    // biasa; bila yang kembali halaman HTML (redirect ke daftar),
    // tampilkan toast error di dalam sistem dan jangan buka tab/modal
    // baru. Bila pemeriksaan gagal (mis. jaringan), pakai perilaku
    // lama agar unduhan/pratinjau yang sah tidak terblokir.
    function ehibahFileExists(url) {
        return fetch(url, { method: 'HEAD', credentials: 'same-origin' })
            .then(function (resp) {
                var disp = (resp.headers.get('content-disposition') || '').toLowerCase();
                var type = (resp.headers.get('content-type') || '').toLowerCase();
                if (disp.indexOf('attachment') !== -1 || disp.indexOf('inline') !== -1) return true;
                if (type.indexOf('application/pdf') === 0 || type.indexOf('image/') === 0) return true;
                // Halaman HTML pratinjau (template DOCX / isi hasil edit,
                // uji manual menyeluruh butir 47) adalah isi yang sah,
                // bukan tanda berkas hilang. Berkas yang tidak ada
                // dikembalikan sebagai redirect ke halaman daftar —
                // itulah yang ditolak di sini.
                if (resp.redirected) return false;
                return resp.ok;
            })
            .catch(function () { return true; });
    }

    // Tombol preview di halaman mana pun: baca atribut data, tanpa
    // onclick inline. Delegated agar tombol di dalam tabel/modal
    // yang dirender belakangan tetap tertangkap. Bila file tidak
    // bisa di-preview (data-previewable="0", mis. docx/xlsx):
    // JANGAN buka tab baru — tab itu hanya tampil kosong (route
    // download mengembalikan attachment). Periksa dulu keberadaan
    // berkas (HEAD, penjaga Bug #6b), lalu tampilkan pesan
    // "Pratinjau tidak tersedia" di dalam modal yang sama;
    // pengguna mengunduh lewat tombol Download di footer modal.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-preview-url]');
        if (!btn) return;
        e.preventDefault();
        var previewUrl = btn.getAttribute('data-preview-url');
        var downloadUrl = btn.getAttribute('data-download-url') || previewUrl;
        if (btn.getAttribute('data-previewable') === '0') {
            ehibahFileExists(downloadUrl).then(function (exists) {
                if (!exists) {
                    window.ehibahToast('File tidak ditemukan di server.', 'danger');
                    return;
                }
                window.ehibahPreviewUnavailable(
                    btn.getAttribute('data-preview-title'),
                    downloadUrl
                );
            });
            return;
        }
        ehibahFileExists(previewUrl).then(function (exists) {
            if (!exists) {
                window.ehibahToast('File tidak ditemukan di server.', 'danger');
                return;
            }
            window.ehibahPreview(
                previewUrl,
                btn.getAttribute('data-preview-title'),
                downloadUrl
            );
        });
    });

    // Kosongkan iframe saat modal ditutup supaya PDF berhenti dimuat,
    // dan kembalikan tampilan modal ke mode iframe untuk bukaan
    // berikutnya (pesan "tidak tersedia" disembunyikan lagi).
    modalEl.addEventListener('hidden.bs.modal', function () {
        frameEl.src = '';
        frameEl.classList.remove('d-none');
        if (unavailableEl) unavailableEl.classList.add('d-none');
    });
})();
</script>

{{-- Pop-up nama lengkap untuk SEMUA role (16 Des 2026): muncul
     terus sampai nama lengkap terisi, di halaman mana pun. --}}
@auth
    @if (empty(auth()->user()->nama_lengkap))
        <div class="modal fade" id="modalNamaLengkap" tabindex="-1" aria-hidden="true"
             data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 16px;">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Lengkapi Nama Lengkap</h5>
                    </div>
                    <form action="{{ route('profile.nama-lengkap') }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <p class="text-muted small">
                                Nama lengkap Anda belum terisi. Isi sesuai dokumen resmi —
                                nama ini dipakai di proposal, laporan, dan dokumen resmi lainnya.
                            </p>
                            <label class="form-label fw-bold small text-muted">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" required
                                   maxlength="255" placeholder="Contoh: Dr. Budi Santoso, M.Kom."
                                   style="border-radius: 10px; padding: 10px;">
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary">Edit Profil</a>
                            <button type="submit" class="btn btn-success fw-bold">Simpan &amp; Lanjutkan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById('modalNamaLengkap');
            if (el && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(el).show();
            }
        });
        </script>
    @endif

    {{-- Pop-up fakultas (16 Des 2026): pengaju/reviewer/dekan yang
         belum punya fakultas wajib memilih dulu, supaya proposal
         terkelompok per fakultas dan masuk antrean dekan yang
         benar. Muncul setelah nama lengkap terisi. --}}
    @if (!empty(auth()->user()->nama_lengkap)
        && empty(auth()->user()->fakultas_id)
        && in_array(auth()->user()->role, ['pengaju', 'reviewer', 'dekan'], true))
        <div class="modal fade" id="modalFakultas" tabindex="-1" aria-hidden="true"
             data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 16px;">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Pilih Fakultas Anda</h5>
                    </div>
                    <form action="{{ route('profile.fakultas') }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <p class="text-muted small">
                                Fakultas Anda belum terisi. Pilih fakultas tempat Anda
                                bernaung — proposal yang Anda ajukan akan dikelompokkan
                                ke fakultas ini dan diverifikasi oleh dekan fakultas tersebut.
                            </p>
                            <label class="form-label fw-bold small text-muted">Fakultas</label>
                            <select name="fakultas_id" class="form-select" required
                                    style="border-radius: 10px; padding: 10px;">
                                <option value="">— Pilih Fakultas —</option>
                                @foreach (\App\Models\Fakultas::orderBy('nama_fakultas')->get() as $fak)
                                    <option value="{{ $fak->id }}">{{ $fak->nama_fakultas }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary">Edit Profil</a>
                            <button type="submit" class="btn btn-success fw-bold">Simpan &amp; Lanjutkan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById('modalFakultas');
            if (el && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(el).show();
            }
        });
        </script>
    @endif
@endauth
@auth
@if(request()->attributes->has('akhir_sesi'))
<dialog id="peringatanSesi" aria-labelledby="judulSesi" class="border-0 rounded-4 shadow p-4 text-center" style="width:min(92vw,420px);color:#123c2d">
    <i class="bi bi-clock-history fs-2 text-success" aria-hidden="true"></i>
    <h5 id="judulSesi" class="fw-bold mt-2">Sesi Anda akan berakhir</h5>
    <p class="small text-muted" id="pesanSesi">Simpan pekerjaan Anda sebelum waktu habis.</p>
    <div class="fs-3 fw-bold mb-3" role="timer" id="sisaSesi"></div>
    <div class="d-flex gap-2 justify-content-center">
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary">Keluar</button></form>
        <button class="btn btn-success" id="lanjutSesi" type="button">Lanjutkan sesi</button>
    </div>
</dialog>
<script>
(() => {
    const dialog = document.getElementById('peringatanSesi');
    const timer = document.getElementById('sisaSesi');
    const lanjut = document.getElementById('lanjutSesi');
    const pesan = document.getElementById('pesanSesi');
    const masuk = @js(route('login'));
    let akhir = Date.now() + {{ max(0, request()->attributes->get('akhir_sesi') - now()->timestamp) }} * 1000;
    let aktif = false, sibuk = false, terakhir = 0;
    async function periksa(perpanjang) {
        if (sibuk) return;
        sibuk = true;
        terakhir = Date.now();
        try {
            const res = await fetch(@js(route('sesi.status')), {
                method: perpanjang ? 'POST' : 'GET',
                headers: {'Accept':'application/json','X-CSRF-TOKEN': @js(csrf_token())},
                cache: 'no-store', signal: AbortSignal.timeout(10000)
            });
            if ([401,419].includes(res.status) || res.redirected) return location.replace(masuk);
            if (!res.ok) throw new Error();
            const {sisa} = await res.json();
            akhir = Date.now() + sisa * 1000;
            if (sisa <= 0) return location.replace(masuk);
            if (sisa > 120 && dialog.open) dialog.close();
            if (perpanjang && sisa <= 120) {
                pesan.textContent = 'Batas maksimum sesi tercapai. Simpan pekerjaan dan masuk kembali.';
                lanjut.hidden = true;
            }
        } catch {
            if (Date.now() >= akhir) return location.replace(masuk);
            pesan.textContent = 'Koneksi terganggu. Periksa jaringan Anda dan coba lagi.';
        } finally { sibuk = false; }
    }
    for (const jenis of ['pointerdown','keydown','input','scroll']) {
        document.addEventListener(jenis, e => { if (e.isTrusted && !dialog.open) aktif = true; }, {passive:true});
    }
    lanjut.onclick = () => periksa(true);
    dialog.addEventListener('cancel', e => e.preventDefault());
    setInterval(() => {
        const sisa = Math.ceil((akhir - Date.now()) / 1000);
        if (sisa <= 0) return periksa(false);
        if (!dialog.open && aktif && Date.now() - terakhir >= 30000) {
            aktif = false;
            periksa(true);
        }
        if (sisa <= 120) {
            if (!dialog.open) { dialog.showModal(); periksa(false); }
            timer.textContent = Math.floor(sisa / 60) + ':' + String(sisa % 60).padStart(2,'0');
        }
    }, 1000);
})();
</script>
@endif
@endauth
</body>
</html>
