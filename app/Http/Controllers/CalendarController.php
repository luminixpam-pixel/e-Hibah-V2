<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\HibahPeriod;
use App\Models\JadwalKegiatan;
use App\Models\Proposal;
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

    /**
     * Atur tenggat Laporan Kemajuan & Laporan Akhir per periode
     * hibah (17 Des 2026). Admin dan LPPM, dari halaman Jadwal &
     * Kalender. Tanggal boleh dikosongkan = tenggat dicabut,
     * notifikasi untuk periode itu berhenti.
     */
    public function updateTenggatLaporan(Request $request)
    {
        if (! in_array(auth()->user()?->role, ['admin', 'lppm'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'period_id' => ['required', 'integer', 'exists:hibah_periods,id'],
            'tenggat_laporan_kemajuan' => ['nullable', 'date'],
            'tenggat_laporan_akhir' => ['nullable', 'date'],
        ], array_merge(
            PesanValidasi::pesan([
                'period_id' => 'Periode',
                'tenggat_laporan_kemajuan' => 'Tenggat laporan kemajuan',
                'tenggat_laporan_akhir' => 'Tenggat laporan akhir',
            ]),
            ['period_id.exists' => 'Periode yang dipilih tidak ditemukan.']
        ));

        if (! empty($validated['tenggat_laporan_kemajuan'])
            && ! empty($validated['tenggat_laporan_akhir'])
            && $validated['tenggat_laporan_akhir'] < $validated['tenggat_laporan_kemajuan']) {
            return back()->withInput()->withErrors([
                'tenggat_laporan_akhir' => 'Tenggat laporan akhir tidak boleh sebelum tenggat laporan kemajuan.',
            ]);
        }

        HibahPeriod::findOrFail($validated['period_id'])->update([
            'tenggat_laporan_kemajuan' => $validated['tenggat_laporan_kemajuan'] ?? null,
            'tenggat_laporan_akhir' => $validated['tenggat_laporan_akhir'] ?? null,
        ]);

        return redirect()
            ->route('monitoring.kalender')
            ->with('success', 'Tenggat laporan periode berhasil disimpan. Pengaju proposal Disetujui akan diingatkan H-7, H-3, H-1, dan hari-H.');
    }

    /**
     * Perpanjangan tenggat laporan khusus satu proposal oleh admin
     * (17 Des 2026), dari halaman Tinjau Proposal. Kosongkan untuk
     * kembali mengikuti tenggat periode.
     */
    public function updateTenggatProposal(Request $request, Proposal $proposal)
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'tenggat_laporan_kemajuan' => ['nullable', 'date'],
            'tenggat_laporan_akhir' => ['nullable', 'date'],
        ], PesanValidasi::pesan([
            'tenggat_laporan_kemajuan' => 'Tenggat laporan kemajuan',
            'tenggat_laporan_akhir' => 'Tenggat laporan akhir',
        ]));

        $proposal->update([
            'tenggat_laporan_kemajuan' => $validated['tenggat_laporan_kemajuan'] ?? null,
            'tenggat_laporan_akhir' => $validated['tenggat_laporan_akhir'] ?? null,
        ]);

        return back()->with('success', 'Tenggat laporan proposal ini berhasil disimpan.');
    }
}
