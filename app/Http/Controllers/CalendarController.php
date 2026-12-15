<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\HibahPeriod;
use App\Models\JadwalKegiatan;
use Illuminate\Http\Request;

// import class NotificationController

class CalendarController extends Controller
{
    /**
     * Menampilkan halaman kalender + periode hibah dari DB.
     */
    public function index()
    {
        // Urutan yang sama dengan activePeriod() di ProposalController:
        // periode terbaru dulu — tanpa orderBy, baris yang terpilih
        // tidak tentu bila ada periode yang tumpang tindih.
        $hibahPeriod = HibahPeriod::orderByDesc('start_date')->orderByDesc('end_date')->orderByDesc('id')->first();
        $periodes = HibahPeriod::latest()->get();
        $jadwalKegiatan = JadwalKegiatan::orderBy('urutan')->orderBy('tanggal_mulai')->get();

        return view('monitoring-data', compact('hibahPeriod', 'periodes', 'jadwalKegiatan'));
    }

    /**
     * Hanya ADMIN yang boleh menyimpan / update periode hibah.
     * Juga kirim notifikasi ke semua pengaju.
     *
     * Pemeriksaan role ada di controller (bukan hanya middleware
     * route role:admin) sebagai pertahanan berlapis — docblock lama
     * mengklaim "hanya admin" tetapi method ini sebelumnya tidak
     * memeriksa role sama sekali.
     *
     * Banyak periode aktif DIBOLEHKAN (keputusan audit 28 Nov 2026):
     * tidak ada validasi satu-periode-aktif di sini maupun di
     * PeriodeController. Form kalender mengirim period_id periode
     * yang dimaksud; update mengenai periode itu saja, bukan selalu
     * periode pertama. Bila period_id tidak dikirim (mis. klien lama
     * / pemanggil lama), perilaku lama dipertahankan: update baris
     * pertama bila ada, atau buat periode baru bila tabel kosong.
     */
    public function updatePeriod(Request $request)
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'period_id' => ['nullable', 'integer', 'exists:hibah_periods,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], array_merge(
            PesanValidasi::pesan([
                'start_date' => 'Tanggal mulai',
                'end_date' => 'Tanggal selesai',
            ]),
            ['period_id.exists' => 'Periode yang dipilih tidak ditemukan.']
        ));

        if (! empty($validated['period_id'])) {
            $periode = HibahPeriod::findOrFail($validated['period_id']);
            $periode->update([
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
            ]);
        } else {
            // Perilaku lama (tanpa period_id): update baris pertama bila
            // ada, atau buat periode baru bila tabel kosong. Urutan
            // "terbaru dulu" seperti activePeriod() sengaja TIDAK dipakai
            // di sini — jalur ini harus tetap mengupdate periode pertama
            // (dikunci oleh test butir 12 KeputusanAuditAdminTest).
            $existing = HibahPeriod::first();

            if ($existing) {
                $existing->update([
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                ]);
            } else {
                HibahPeriod::create([
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                ]);
            }
        }

        // 🔔 Kirim notifikasi ke semua pengaju
        NotificationController::notifyPeriodUpdated();

        return redirect()
            ->route('monitoring.kalender')
            ->with('success', 'Periode pengajuan hibah berhasil disimpan dan notifikasi telah dikirim.');
    }
}
