<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\HibahPeriod;
use App\Models\JadwalKegiatan;
use Illuminate\Http\Request;

/**
 * Edit Jadwal Kegiatan hibah (khusus admin, 15 Des 2026).
 * Satu form menyimpan semua baris sekaligus: ubah judul/tanggal/
 * warna, centang Hapus untuk menghapus, isi baris kosong di bawah
 * untuk menambah kegiatan baru.
 */
class JadwalKegiatanController extends Controller
{
    public function index()
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $jadwal = JadwalKegiatan::orderBy('urutan')->orderBy('tanggal_mulai')->get();
        $hibahPeriod = HibahPeriod::orderByDesc('start_date')->orderByDesc('end_date')->orderByDesc('id')->first();

        return view('admin.jadwal-kegiatan', compact('jadwal', 'hibahPeriod'));
    }

    public function update(Request $request)
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'jadwal' => ['array'],
            'jadwal.*.id' => ['nullable', 'integer', 'exists:jadwal_kegiatans,id'],
            'jadwal.*.judul' => ['nullable', 'string', 'max:255'],
            'jadwal.*.tanggal_mulai' => ['nullable', 'date'],
            'jadwal.*.tanggal_selesai' => ['nullable', 'date'],
            'jadwal.*.warna' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'jadwal.*.hapus' => ['nullable', 'boolean'],
        ], PesanValidasi::pesan([
            'jadwal.*.judul' => 'Judul kegiatan',
            'jadwal.*.tanggal_mulai' => 'Tanggal mulai',
            'jadwal.*.tanggal_selesai' => 'Tanggal selesai',
            'jadwal.*.warna' => 'Warna',
        ]));

        $urutan = 0;
        foreach ($validated['jadwal'] ?? [] as $baris) {
            $judul = trim((string) ($baris['judul'] ?? ''));
            $id = $baris['id'] ?? null;

            if (! empty($baris['hapus']) && $id) {
                JadwalKegiatan::whereKey($id)->delete();
                continue;
            }

            // Baris kosong (baris tambah yang tidak diisi) dilewati.
            if ($judul === '' || empty($baris['tanggal_mulai'])) {
                continue;
            }

            if (! empty($baris['tanggal_selesai']) && $baris['tanggal_selesai'] < $baris['tanggal_mulai']) {
                return back()->withInput()->withErrors([
                    'jadwal' => "Tanggal selesai \"{$judul}\" tidak boleh sebelum tanggal mulai.",
                ]);
            }

            $data = [
                'judul' => $judul,
                'tanggal_mulai' => $baris['tanggal_mulai'],
                'tanggal_selesai' => $baris['tanggal_selesai'] ?? null,
                'warna' => $baris['warna'] ?? '#2e7d32',
                'urutan' => ++$urutan,
            ];

            if ($id) {
                JadwalKegiatan::whereKey($id)->update($data);
            } else {
                JadwalKegiatan::create($data);
            }
        }

        return redirect()->route('monitoring.kalender.jadwal')
            ->with('success', 'Jadwal kegiatan berhasil disimpan. Kalender dan timeline sudah memakai jadwal terbaru.');
    }
}
