<?php

namespace App\Http\Controllers;

use App\Models\AdminDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdminDocumentController extends Controller
{
    /**
     * Tulis dokumen hanya boleh dilakukan admin. Route sudah di dalam
     * grup middleware role:admin, tapi controller tetap memeriksa
     * sendiri (defense in depth) agar pemindahan route di masa depan
     * tidak membuka celah.
     */
    private function ensureAdmin(): void
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Hanya admin yang boleh mengelola dokumen.');
        }
    }

    /**
     * Menampilkan halaman dokumen untuk semua role
     */
    public function index()
    {
        // Admin melihat semua, User hanya yang is_visible
        $docs = (Auth::user()->role === 'admin')
                ? AdminDocument::latest()->get()
                : AdminDocument::where('is_visible', true)->latest()->get();

        // Arahkan ke file view yang Anda inginkan (misal di folder user)
        return view('user.dokumen.index', compact('docs'));
    }

    /**
     * Simpan dokumen baru (Admin Only)
     */
    public function store(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'judul' => 'required|string|max:255',
            'file' => 'required|mimes:pdf,doc,docx|max:5120',
        ]);

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('admin_docs', 'public');

            AdminDocument::create([
                'judul' => $request->judul,
                'file_path' => $path,
                // JANGAN pakai Auth::id(): di aplikasi ini ia
                // mengembalikan USERNAME, bukan users.id numerik.
                'uploaded_by' => auth()->user()->id,
                'is_visible' => true,
            ]);

            return back()->with('success', 'Dokumen berhasil dipublikasikan!');
        }

        return back()->with('error', 'Gagal mengunggah file.');
    }

    /**
     * Sembunyikan atau Tampilkan dokumen (Admin Only)
     */
    public function toggleVisibility($id)
    {
        $this->ensureAdmin();

        $doc = AdminDocument::findOrFail($id);
        $doc->is_visible = ! $doc->is_visible;
        $doc->save();

        $status = $doc->is_visible ? 'ditampilkan' : 'disembunyikan';

        // Tetap di halaman yang sama agar data tidak hilang dari layar admin
        return back()->with('success', "Dokumen '{$doc->judul}' berhasil $status.");
    }

    /**
     * Proses Download
     */
    /**
     * Hapus dokumen (file + record).
     * (Route DELETE /admin/dokumen/{id} — dulu method ini tidak ada, route 500.)
     */
    public function destroy($id)
    {
        $this->ensureAdmin();

        $doc = AdminDocument::findOrFail($id);

        if ($doc->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($doc->file_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($doc->file_path);
        }

        $doc->delete();

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }

    public function download($id)
    {
        $doc = AdminDocument::findOrFail($id);

        // Keamanan: Cegah user biasa unduh file yang sedang disembunyikan via URL.
        // Route ini publik (tombol landing) — guest diperlakukan seperti
        // user biasa: dokumen visible boleh diunduh, yang tidak visible
        // 403. Auth::user() bisa null untuk guest — cek dulu.
        if (! $doc->is_visible && ! (Auth::check() && Auth::user()->role === 'admin')) {
            abort(403);
        }

        if (! $doc->file_path || ! Storage::disk('public')->exists($doc->file_path)) {
            return back()->with('error', 'Berkas fisik tidak ditemukan.');
        }

        $ext = pathinfo($doc->file_path, PATHINFO_EXTENSION);

        return Storage::disk('public')->download($doc->file_path, $doc->judul.'.'.$ext);
    }

    /**
     * Preview dokumen admin.
     * Otorisasi sama seperti download(): non-admin dilarang bila
     * dokumen tidak visible (403).
     */
    public function preview($id)
    {
        $doc = AdminDocument::findOrFail($id);

        // Keamanan: Cegah user biasa melihat file yang sedang disembunyikan via URL.
        // Sama seperti download(): Auth::user() bisa null — cek dulu.
        if (! $doc->is_visible && ! (Auth::check() && Auth::user()->role === 'admin')) {
            abort(403);
        }

        if (! $doc->file_path || ! Storage::disk('public')->exists($doc->file_path)) {
            return back()->with('error', 'Berkas fisik tidak ditemukan.');
        }

        $ext = pathinfo($doc->file_path, PATHINFO_EXTENSION);

        return $this->previewStoredFile(
            $doc->file_path,
            $doc->judul.'.'.$ext,
            'dokumen.download',
            ['id' => $id]
        );
    }
}
