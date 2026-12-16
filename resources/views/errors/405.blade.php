{{--
    Halaman error 405 — Metode Tidak Diizinkan (tema E-Hibah).
    Standalone (tidak extends layouts/app): halaman error harus tetap
    tampil bila layout utama gagal dirender (mis. user belum login
    atau session rusak), dan tidak boleh memuat Vite/Livewire.
    Dibuat mengikuti pola errors/403.blade.php (uji ke-5 butir 9).
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>405 — Metode Tidak Diizinkan | E-Hibah</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/1.11.1/font/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #fde8e8, #fef6f6); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .error-card { background: #fff; border-radius: 16px; box-shadow: 0 10px 30px rgba(127, 29, 29, .12); max-width: 560px; width: 100%; padding: 3rem 2.5rem; text-align: center; }
        .error-code { font-size: 5rem; font-weight: 600; color: #7f1d1d; line-height: 1; }
        .error-icon { font-size: 3rem; color: #dc3545; }
        .btn-merah { background: #b91c1c; border-color: #b91c1c; color: #fff; }
        .btn-merah:hover { background: #991b1b; border-color: #991b1b; color: #fff; }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-card mx-auto">
            <div class="error-icon mb-2"><i class="bi bi-sign-stop"></i></div>
            <div class="error-code">405</div>
            <h1 class="h4 mt-3">Metode Tidak Diizinkan</h1>
            <p class="text-muted">Maaf, cara yang digunakan untuk membuka halaman ini tidak diizinkan. Halaman ini hanya menerima cara tertentu — misalnya, formulir harus dikirim lewat tombol kirim, bukan lewat tautan.</p>
            <p class="text-muted small">Bila Anda merasa ini kesalahan, hubungi admin LPPM YARSI.</p>
            <div class="d-flex gap-2 justify-content-center mt-4 flex-wrap">
                {{-- D4 (uji regresi 29 Nov 2026): sama seperti 404 — 405
                     (MethodNotAllowedHttpException) dilempar router saat
                     route matching, sebelum middleware grup `web`
                     berjalan, sehingga ternary auth()->check() selalu
                     false dan tautan selalu ke /login. Selalu ke
                     dashboard; tamu tetap diarahkan ke /login oleh
                     middleware auth di route /dashboard. --}}
                <a href="{{ route('dashboard') }}" class="btn btn-merah"><i class="bi bi-house-door me-1"></i> Kembali ke Dashboard</a>
                <button type="button" class="btn btn-outline-secondary" onclick="history.back()"><i class="bi bi-arrow-left me-1"></i> Kembali</button>
            </div>
        </div>
        <p class="text-center text-muted small mt-3">E-Hibah &middot; LPPM Universitas YARSI</p>
    </div>
</body>
</html>
