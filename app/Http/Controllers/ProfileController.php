<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\ActivityLog;
use App\Models\Fakultas;
use App\Support\SesiPengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();

        return view('profile.show', compact('user'));
    }

    public function statusSesi(Request $request): JsonResponse
    {
        return response()->json(['sisa' => max(0, $request->attributes->get('akhir_sesi') - now()->timestamp)])->header('Cache-Control', 'no-store');
    }

    public function akhiriSesiLain(Request $request): RedirectResponse
    {
        abort_unless(SesiPengguna::periksa($request, true, true), 401);
        ActivityLog::keamanan('Sesi perangkat lain diakhiri');

        return back()->with('success', 'Semua sesi lain telah diakhiri.');
    }

    public function edit()
    {
        $user = Auth::user();
        $list_fakultas = Fakultas::all();

        return view('profile.edit', compact('user', 'list_fakultas'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        // Field diisi satu per satu secara eksplisit — 'role' dan
        // 'is_blacklisted' (yang ada di User::$fillable) TIDAK pernah
        // diambil dari request, jadi user biasa tidak bisa menyusupi
        // role admin atau menghapus blacklist-nya sendiri lewat
        // request yang dimanipulasi. Jangan ganti pola ini dengan
        // $user->update($request->all()) / $request->validated()
        // tanpa daftar field yang diizinkan.
        $request->validate([
            'name' => 'required|string|max:255',
            'nama_lengkap' => 'nullable|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'password' => $user->akunLdap() ? 'prohibited' : 'nullable|string|min:8|max:255',
            'nidn' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:20',
            'fakultas' => 'nullable|string|max:255',
            'prodi' => 'nullable|string|max:100',
            'jabatan' => 'nullable|string|max:100',
        ], PesanValidasi::pesan([
            'name' => 'Nama',
            'email' => 'Email',
            'password' => 'Kata sandi',
            'nidn' => 'NIDN',
            'phone' => 'Nomor telepon',
            'fakultas' => 'Fakultas',
            'prodi' => 'Program studi',
            'jabatan' => 'Jabatan',
        ]));

        $user->name = $request->name;
        $user->nama_lengkap = trim((string) $request->input('nama_lengkap')) ?: null;
        $user->email = $request->email;
        $user->nidn = $request->nidn;
        $user->phone = $request->phone;
        $user->fakultas = $request->fakultas;
        $user->prodi = $request->prodi;
        $user->jabatan = $request->jabatan;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        /** @var \App\Models\User $user */
        $user->save();

        return redirect()->route('profile.show')->with('success', 'Profil berhasil diperbarui!');
    }

    /**
     * Simpan nama lengkap dari pop-up wajib sebelum mengajukan
     * proposal (16 Des 2026), lalu kembali ke halaman sebelumnya.
     */
    public function simpanNamaLengkap(Request $request)
    {
        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
        ], PesanValidasi::pesan([
            'nama_lengkap' => 'Nama lengkap',
        ]));

        $user = Auth::user();
        $user->nama_lengkap = trim($request->nama_lengkap);
        $user->save();

        return back()->with('success', 'Nama lengkap berhasil disimpan.');
    }

    /**
     * Simpan fakultas dari pop-up wajib (16 Des 2026): pengusul
     * yang belum memilih fakultas diminta memilih dulu supaya
     * proposalnya terkelompok ke fakultas yang benar dan masuk
     * antrean dekan fakultas itu.
     */
    public function simpanFakultas(Request $request)
    {
        $request->validate([
            'fakultas_id' => 'required|exists:fakultas,id',
        ], PesanValidasi::pesan([
            'fakultas_id' => 'Fakultas',
        ]));

        $fakultas = Fakultas::findOrFail($request->fakultas_id);

        $user = Auth::user();
        $user->fakultas_id = $fakultas->id;
        $user->fakultas = $fakultas->nama_fakultas;
        $user->save();

        return back()->with('success', 'Fakultas berhasil disimpan.');
    }
}
