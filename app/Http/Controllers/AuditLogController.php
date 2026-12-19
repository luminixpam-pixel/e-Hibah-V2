<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Halaman daftar activity_logs (baca saja, untuk admin).
     * Urut terbaru dulu, 20 baris per halaman.
     *
     * Pemeriksaan role ada di controller sebagai pertahanan berlapis
     * di samping middleware route role:admin.
     */
    public function index(Request $request): View
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'jenis' => 'nullable|in:keamanan,login,akses,peran,sesi,unduhan',
            'tanggal' => 'nullable|date_format:Y-m-d',
            'cari' => 'nullable|string|max:100',
        ]);
        $awalan = match ($request->input('jenis')) {
            'keamanan' => 'Keamanan - ',
            'login' => 'Keamanan - Login',
            'akses' => 'Keamanan - Akses',
            'peran' => 'Keamanan - Perubahan',
            'sesi' => 'Keamanan - Sesi',
            'unduhan' => 'Keamanan - Unduh',
            default => null,
        };
        $logs = ActivityLog::with('user')
            ->when($awalan, fn ($q) => $q->where('activity', 'like', $awalan.'%'))
            ->when($request->filled('tanggal'), fn ($q) => $q->whereDate('created_at', $request->tanggal))
            ->when($request->filled('cari'), fn ($q) => $q->whereHas('user', fn ($user) => $user
                ->where('username', 'like', '%'.$request->cari.'%')->orWhere('name', 'like', '%'.$request->cari.'%')))
            ->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        $ringkasan = ActivityLog::where('created_at', '>=', today())
            ->where('activity', 'like', 'Keamanan - %')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN activity = 'Keamanan - Login gagal' THEN 1 ELSE 0 END) as gagal, SUM(CASE WHEN activity LIKE 'Keamanan - Akses ditolak%' THEN 1 ELSE 0 END) as ditolak")
            ->first();

        return view('admin.audit-log.index', compact('logs', 'ringkasan'));
    }
}
