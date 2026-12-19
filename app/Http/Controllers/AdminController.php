<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash; // Tambahkan ini untuk hashing password
use Illuminate\Validation\Rule;       // Tambahkan ini untuk validasi unique

class AdminController extends Controller
{
    /**
     * Halaman hasil review
     */
    public function hasilReview()
    {
        // Ambil review asli (dulu $reviews = [] kosong dan view-nya
        // 'admin.hasil-review' tidak ada di disk -> halaman 500).
        $reviews = \App\Models\Review::with(['proposal', 'reviewer'])->latest()->get();

        return view('proposal.admin.hasil-review', compact('reviews'));
    }

    /**
     * Halaman kalender (admin).
     *
     * Mengirim $events ke proposal/admin/calendar.blade.php — blade
     * itu memakai @json($events) sebagai sumber event FullCalendar,
     * dan sebelumnya tidak ada controller yang mengirimkannya
     * (ditambah route-nya pun belum ada).
     *
     * Daftar event mengikuti pola monitoring-data.blade.php (halaman
     * /monitoring-kalender yang hidup): 10 kegiatan hibah, dengan
     * "Penerimaan Proposal" memakai tanggal periode terbaru dari DB
     * dan jatuh ke templat 1 Feb–30 Apr tahun usulan bila belum ada
     * periode. Warna diambil dari buildEvents() di blade yang sama.
     *
     * Duplikasi kecil yang disengaja, bukan pemakaian ulang: logika
     * sumbernya hidup di Blade/JS monitoring-data (bukan di kelas
     * PHP), jadi tidak ada builder bersama yang bisa dipakai tanpa
     * menyentuh halaman kalender yang sedang hidup itu — refactor
     * bersama di luar cakupan tugas ini dan berisiko merusak
     * /monitoring-kalender.
     */
    public function calendar()
    {
        // Pertahanan berlapis seperti method admin lain di controller
        // ini (indexUsers, update): route sudah memakai
        // middleware role:admin, tetapi guard eksplisit menjaga bila
        // route berubah di masa depan.
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }

        // Urutan yang sama dengan CalendarController@index: periode
        // terbaru dulu.
        $hibahPeriod = HibahPeriod::orderByDesc('start_date')->orderByDesc('end_date')->orderByDesc('id')->first();

        $periodeStart = $hibahPeriod?->start_date?->format('Y-m-d');
        $periodeEnd = $hibahPeriod?->end_date?->format('Y-m-d');

        $usulanYear = $hibahPeriod?->start_date?->format('Y') ?? date('Y');
        $ajaranStartYear = $usulanYear;
        $ajaranEndYear = $ajaranStartYear + 1;

        $events = [
            ['title' => 'Penerimaan Proposal', 'start' => $periodeStart ?? "$usulanYear-02-01", 'end' => $periodeEnd ?? "$usulanYear-04-30", 'color' => '#2e7d32'],
            ['title' => 'Pengumpulan Proposal ke Universitas', 'start' => "$usulanYear-05-01", 'end' => "$usulanYear-05-31", 'color' => '#1565c0'],
            ['title' => 'Review & Perbaikan', 'start' => "$usulanYear-06-01", 'end' => "$usulanYear-07-31", 'color' => '#f9a825'],
            ['title' => 'Pengumuman Proposal Didanai', 'start' => "$usulanYear-07-15", 'end' => null, 'color' => '#8e24aa'],
            ['title' => 'Tanda Tangan Kontrak', 'start' => "$usulanYear-08-01", 'end' => "$usulanYear-08-31", 'color' => '#5d4037'],
            ['title' => 'Pencairan Dana Penelitian', 'start' => "$usulanYear-08-10", 'end' => null, 'color' => '#00897b'],
            ['title' => 'Pelaksanaan Penelitian', 'start' => "$ajaranStartYear-08-15", 'end' => "$ajaranEndYear-07-31", 'color' => '#388e3c'],
            ['title' => 'Monitoring Evaluasi', 'start' => "$ajaranEndYear-03-10", 'end' => "$ajaranEndYear-03-20", 'color' => '#ff9800'],
            ['title' => 'Laporan Akhir', 'start' => "$ajaranEndYear-07-10", 'end' => "$ajaranEndYear-07-31", 'color' => '#3f51b5'],
            ['title' => 'Publikasi & Seminar', 'start' => "$ajaranEndYear-08-01", 'end' => "$ajaranEndYear-12-31", 'color' => '#6d4c41'],
        ];

        return view('proposal.admin.calendar', compact('events'));
    }

    /**
     * ================================
     * MANAJEMEN USER (LDAP & LOKAL)
     * ================================
     */

    /**
     * Menampilkan daftar user
     */
    // app/Http/Controllers/DashboardController.php

    public function index()
    {
        $role = auth()->user()->role;

        // Ambil jumlah dokumen panduan yang aktif
        $templateCount = \App\Models\AdminDocument::where('is_visible', true)->count();

        // Pastikan variabel ini dikirim ke view dashboard
        // Sebutkan saja variabel apa saja yang mau dikirim ke view
        return view('dashboard', compact('templateCount', 'role'));

    }

    public function indexUsers(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        // Pagination + pencarian sederhana: sebelumnya User::all() memuat
        // ratusan baris sekaligus tanpa pencarian.
        $search = trim((string) $request->input('search', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $daftarFakultas = \App\Models\Fakultas::orderBy('nama_fakultas')->get();

        return view('admin.users.index', compact('users', 'search', 'daftarFakultas'));
    }

    /**
     * Tambah pengguna baru oleh admin (uji manual menyeluruh butir 43).
     */
    public function storeUser(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:255', Rule::unique('users')],
            'email' => 'nullable|email|max:255|unique:users,email',
            'role' => 'required|in:admin,pengaju,reviewer,lppm,dekan,kepala_lppm',
            'fakultas_id' => 'required_if:role,dekan|nullable|exists:fakultas,id',
            'password' => 'required|string|min:8|max:255|confirmed',
        ], PesanValidasi::pesan([
            'name' => 'Nama',
            'username' => 'Username',
            'email' => 'Email',
            'role' => 'Role',
            'password' => 'Kata sandi',
        ]));

        $fakultas = $request->filled('fakultas_id')
            ? \App\Models\Fakultas::find($request->fakultas_id)
            : null;

        User::create([
            'name' => $request->name,
            'nama_lengkap' => $request->name,
            'username' => $request->username,
            'email' => $request->email ?: $request->username.'@yarsi.ac.id',
            'role' => $request->role,
            'fakultas_id' => $request->fakultas_id,
            'fakultas' => $fakultas?->nama_fakultas,
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    /**
     * Update data user (Username & Password)
     */
    public function updateUser(Request $request, $id)
    {
        // 🔒 pastikan admin
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $user = User::findOrFail($id);

        // ✅ validasi
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', Rule::unique('users')->ignore($user->id)],
            'role' => 'required|in:admin,pengaju,reviewer,lppm,dekan,kepala_lppm',
            // Dekan wajib punya fakultas: tanpa itu cakupan datanya
            // kosong dan ia melihat semua fakultas (16 Des 2026).
            'fakultas_id' => 'required_if:role,dekan|nullable|exists:fakultas,id',
            'password' => $user->akunLdap() ? 'prohibited' : 'nullable|string|min:8|max:255|confirmed', // 'confirmed' berarti butuh input password_confirmation
        ], PesanValidasi::pesan([
            'name' => 'Nama',
            'username' => 'Username',
            'role' => 'Role',
            'password' => 'Kata sandi',
        ]));

        // 🔒 Admin tidak boleh mengubah role akunnya sendiri: tanpa
        // guard ini admin bisa menurunkan dirinya menjadi pengaju
        // (mengunci diri keluar dari admin) atau menaikkan akun
        // lain sembarangan lewat request yang dimanipulasi. Ubah
        // role admin lain tetap dimungkinkan — keduanya sudah admin
        // penuh — dan bila itu pun ingin dibatasi, perlu keputusan tim.
        if ((int) $user->id === (int) auth()->user()->id && $request->role !== $user->role) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        // Update data dasar
        $user->name = $request->name;
        $user->username = $request->username;
        $user->role = $request->role;
        $user->fakultas_id = $request->role === 'dekan' ? $request->fakultas_id : $user->fakultas_id;

        // 🔑 Jika password diisi (untuk user lokal), update hashed passwordnya
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return back()->with('success', 'Data user berhasil diperbarui.');
    }

    /**
     * CATATAN: method ini TIDAK dipakai route mana pun (tidak ada route
     * yang menunjuk ke AdminController@update) — kode mati. Tetap
     * diperketat agar tidak menjadi celah bila suatu saat di-route:
     * sebelumnya method ini tidak memeriksa role sama sekali, sehingga
     * user login mana pun bisa mengubah username/password user lain
     * lewat ID di URL. Sekarang hanya admin, dan hanya field
     * username/password yang disentuh (tidak ada mass assignment
     * role/is_blacklisted dari request).
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $user = \App\Models\User::findOrFail($id);
        $request->validate([
            'username' => 'required|string|max:255|unique:users,username,'.$id,
            'password' => $user->akunLdap() ? 'prohibited' : 'nullable|string|min:8|max:255|confirmed', // password opsional, diisi jika ingin diubah
        ], PesanValidasi::pesan([
            'username' => 'Username',
            'password' => 'Kata sandi',
        ]));

        $user->username = $request->username;

        // Hanya update password jika kolom diisi
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return back()->with('success', 'Data user berhasil diperbarui!');
    }
}
