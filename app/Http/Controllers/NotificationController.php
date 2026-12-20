<?php

namespace App\Http\Controllers;

use App\Helpers\NotificationHelper;
use App\Helpers\PesanValidasi;
use App\Helpers\TenggatLaporan;
use App\Models\MonevFinding;
use App\Models\Notification;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class NotificationController extends Controller
{
    /**
     * Format sisa waktu:
     * - >= 24 jam => "Tinggal X hari lagi" (pakai diffInDays, bukan ceil biar lebih natural)
     * - <  24 jam => "Tinggal X jam lagi"
     */
    private static function remainingText(Carbon $now, Carbon $deadline, string $tz = 'Asia/Jakarta'): string
    {
        $nowT = $now->copy()->timezone($tz);
        $dlT = $deadline->copy()->timezone($tz);

        $secondsLeft = $nowT->diffInSeconds($dlT, false);

        if ($secondsLeft <= 0) {
            return 'Tenggat sudah lewat';
        }

        if ($secondsLeft >= 86400) {
            $days = (int) $nowT->diffInDays($dlT, false);
            if ($days < 1) {
                $days = 1;
            }

            return "Tinggal {$days} hari lagi";
        }

        $hours = (int) $nowT->diffInHours($dlT, false);
        if ($hours < 1) {
            $hours = 1;
        }

        return "Tinggal {$hours} jam lagi";
    }

    /**
     * Hapus snapshot hitung mundur "Tinggal X hari/jam lagi" dari
     * badan pesan notifikasi (L16, uji manual #21).
     *
     * Generator lama menempel frasa itu di akhir pesan saat
     * notifikasi dibuat, jadi angkanya membeku di tanggal
     * pembuatan (1 Des: "Tinggal 16 hari lagi") sementara
     * remaining_text dihitung live (3 Des: "Tinggal 14 hari
     * lagi"). Generator baru sudah tidak menempelkannya, tapi
     * baris lama yang tersimpan tetap membawanya — karena
     * generateDeadlineNotifsForReviewer() hanya memperbarui
     * notifikasi untuk proposal yang masih berstatus review,
     * baris untuk proposal di luar status itu tidak pernah
     * dibersihkan. Strip dilakukan saat dirender (fetch /
     * deadlineCheck), bukan di database: idempotent, tidak
     * mengubah baris tersimpan, dan memperbaiki semua notifikasi
     * lama sekaligus.
     */
    private static function stripStaleCountdown(?string $message): string
    {
        if (! $message) {
            return '';
        }

        $cleaned = preg_replace('/\s*Tinggal\s+\d+\s+(?:hari|jam)\s+lagi\.?/iu', '', $message);
        $cleaned = preg_replace('/ {2,}/', ' ', $cleaned ?? $message);

        return trim($cleaned ?? $message);
    }

    /**
     * Apakah notifikasi ini membawa hitung mundur tenggat review
     * (temuan (j), uji manual #21).
     *
     * Hanya notifikasi tugas review yang relevan dengan tenggat
     * penilaian: "Tugas Review Proposal", peringatan "Tenggat
     * review ...", dan "Tenggat Review Diperpanjang". Notifikasi
     * keputusan (Disetujui/Ditolak) dan jenis lain
     * tidak memakai tenggat review — proposalnya sudah
     * diputuskan, jadi menempelkan remaining_text dari
     * proposal.review_deadline hanya menampilkan angka yang
     * tidak bermakna ("Tinggal 13 hari lagi" pada notifikasi
     * "Proposal Disetujui").
     */
    private static function isReviewDeadlineNotif(?string $title): bool
    {
        if (! $title) {
            return false;
        }

        return $title === 'Tugas Review Proposal'
            || str_starts_with($title, 'Tenggat review')
            || $title === 'Tenggat Review Diperpanjang';
    }

    /**
     * Ambil deadline dari notif.message (biar sesuai yang tampil di bell).
     * Support format:
     *  - "Tenggat penilaian: 24 Jan 2026 05:59 WIB"
     *  - "harus dinilai sebelum 24 Jan 2026 05:59 WIB"
     */
    private static function extractDeadlineFromMessage(?string $message, string $tz = 'Asia/Jakarta'): ?Carbon
    {
        if (! $message) {
            return null;
        }

        $patterns = [
            '/Tenggat\s+penilaian\s*:\s*([0-9]{1,2}\s+[A-Za-z]{3}\s+[0-9]{4}\s+[0-9]{2}:[0-9]{2})\s*WIB/i',
            '/sebelum\s+([0-9]{1,2}\s+[A-Za-z]{3}\s+[0-9]{4}\s+[0-9]{2}:[0-9]{2})\s*WIB/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message, $m)) {
                $dt = trim($m[1]);
                try {
                    return Carbon::createFromFormat('d M Y H:i', $dt, $tz);
                } catch (\Throwable $e) {
                    return null;
                }
            }
        }

        return null;
    }

    /**
     * Generate notif reviewer:
     * 1) "Tugas Review Proposal" (info) selalu ada untuk tiap penugasan aktif
     * 2) "Tenggat review ..." (warning) H-3/H-2/H-1 dan hari-H,
     *    dan kalau <24 jam jadi jam
     *
     * ✅ IMPORTANT FIX:
     * Saat dedupe, selalu prioritas simpan notif yang is_read = 0 (unread),
     * supaya badge tidak tiba-tiba jadi 0.
     */
    private static function generateDeadlineNotifsForReviewer(int $reviewerId): void
    {
        $tz = 'Asia/Jakarta';
        $now = Carbon::now($tz);

        $proposals = Proposal::query()
            ->with('reviewers')
            ->whereNotNull('review_deadline')
            ->whereIn('status', ['Dikirim', 'Perlu Direview', 'Sedang Direview'])
            ->whereHas('reviewers', function ($q) use ($reviewerId) {
                $q->where('users.id', $reviewerId);
            })
            ->get();

        // Perbaikan 15 Des 2026 (laporan notifikasi tiba-tiba
        // muncul): generator ini berjalan setiap polling lonceng
        // (30 detik), jadi proposal yang SUDAH dinilai reviewer
        // ini pada putaran berjalan tidak boleh dibuatkan lagi
        // notifikasi tugas/tenggat — status proposal bisa tetap
        // "Sedang Direview" selagi menunggu reviewer lain,
        // sehingga tanpa saringan ini notifikasi hantu muncul
        // berulang padahal tidak ada aktivitas baru.
        $sudahDinilai = Review::where('reviewer_id', $reviewerId)
            ->whereIn('proposal_id', $proposals->pluck('id'))
            ->get(['proposal_id', 'putaran'])
            ->groupBy('proposal_id');

        $proposals = $proposals->reject(function ($proposal) use ($sudahDinilai) {
            return $sudahDinilai->get($proposal->id, collect())
                ->contains(fn ($review) => (int) $review->putaran === (int) $proposal->putaran_review);
        })->values();

        // Bersihkan notifikasi tugas/tenggat basi: proposal yang
        // sudah tidak aktif untuk reviewer ini (sudah dinilai,
        // status berubah, tenggat lewat/dihapus) tidak lagi
        // menyisakan notifikasi belum-dibaca yang menggantung.
        $proposalAktifIds = $proposals
            ->filter(fn ($proposal) => Carbon::parse($proposal->review_deadline, $tz)->gte($now))
            ->pluck('id');

        Notification::where('user_id', $reviewerId)
            ->whereNotNull('proposal_id')
            ->whereNotIn('proposal_id', $proposalAktifIds)
            ->where(function ($q) {
                $q->where(fn ($sub) => $sub->where('type', 'info')->where('title', 'Tugas Review Proposal'))
                    ->orWhere(fn ($sub) => $sub->where('type', 'warning')->where('title', 'like', 'Tenggat review%'));
            })
            ->delete();

        foreach ($proposals as $proposal) {
            if (! $proposal->review_deadline) {
                continue;
            }

            $deadline = ($proposal->review_deadline instanceof Carbon)
                ? $proposal->review_deadline->copy()->timezone($tz)
                : Carbon::parse($proposal->review_deadline, $tz);

            $secondsLeft = $now->diffInSeconds($deadline, false);

            // ==============================
            // 1) NOTIF "TUGAS REVIEW" (INFO)
            // ==============================
            if ($deadline->gte($now)) {
                $taskTitle = 'Tugas Review Proposal';
                // L16 (uji manual #20): "Tinggal X hari lagi" TIDAK
                // lagi ditempel di akhir pesan — fetch() sudah
                // menghitung remaining_text dari tenggat yang sama
                // dan layout menampilkannya sebagai baris biru di
                // bawah pesan, jadi menempelkannya di sini berarti
                // tampil dua kali.
                $taskMessage = 'Anda ditugaskan mereview proposal "'.($proposal->judul ?? '-').'". '.
                    'Tenggat penilaian: '.$deadline->translatedFormat('d M Y H:i').' WIB.';

                $taskBaseQuery = Notification::where('user_id', $reviewerId)
                    ->where('proposal_id', $proposal->id)
                    ->where('type', 'info')
                    ->where('title', $taskTitle);

                // ✅ pilih yang UNREAD dulu, baru fallback yang mana aja
                $existingTask = (clone $taskBaseQuery)
                    ->where('is_read', false)
                    ->orderBy('id', 'asc')
                    ->first();

                if (! $existingTask) {
                    $existingTask = (clone $taskBaseQuery)
                        ->orderBy('id', 'asc')
                        ->first();
                }

                if ($existingTask) {
                    // ✅ hapus duplikat tapi jangan sampai unread hilang
                    (clone $taskBaseQuery)->where('id', '!=', $existingTask->id)->delete();

                    // update message kalau berubah (tanpa maksa jadi unread)
                    if (($existingTask->message ?? '') !== $taskMessage) {
                        $existingTask->update(['message' => $taskMessage]);
                    }
                } else {
                    Notification::create([
                        'user_id' => $reviewerId,
                        'proposal_id' => $proposal->id,
                        'title' => $taskTitle,
                        'message' => $taskMessage,
                        'type' => 'info',
                        'is_read' => false,
                    ]);
                }
            }

            // ==========================================
            // 2) NOTIF "TENGGAT REVIEW" (WARNING H-3/2/1 + hari-H)
            // ==========================================
            $warnBaseQuery = Notification::where('user_id', $reviewerId)
                ->where('proposal_id', $proposal->id)
                ->where('type', 'warning')
                ->where('title', 'like', 'Tenggat review%');

            // ✅ pilih yang UNREAD dulu, baru fallback
            $existingWarning = (clone $warnBaseQuery)
                ->where('is_read', false)
                ->orderBy('id', 'asc')
                ->first();

            if (! $existingWarning) {
                $existingWarning = (clone $warnBaseQuery)
                    ->orderBy('id', 'asc')
                    ->first();
            }

            if ($existingWarning) {
                (clone $warnBaseQuery)->where('id', '!=', $existingWarning->id)->delete();
            }

            // lewat deadline => warning dihapus
            if ($deadline->lt($now)) {
                if ($existingWarning) {
                    $existingWarning->delete();
                }

                continue;
            }

            // trigger warning berdasarkan H-3/H-2/H-1 dan hari-H
            // (stabil pakai startOfDay WIB). Hari-H (daysLeft 0)
            // WAJIB termasuk: sebelumnya jendela hanya [3,2,1],
            // sehingga peringatan yang sudah tampil sejak H-1
            // justru dihapus generator pada hari tenggatnya,
            // selagi tenggat belum lewat. Pembersihan baru terjadi
            // setelah tenggat lewat (cabang deadline->lt(now) di
            // atas) atau proposal tidak lagi aktif bagi reviewer.
            // Cast (int) wajib: Carbon 3 mengembalikan float dari diffInDays() (2.0 untuk H-2),
            // sedangkan in_array strict di bawah membandingkan tipe — tanpa cast, 2.0 === 2 false.
            $daysLeft = (int) $now->copy()->startOfDay()->diffInDays($deadline->copy()->startOfDay(), false);

            if (! in_array($daysLeft, [3, 2, 1, 0], true)) {
                if ($existingWarning) {
                    $existingWarning->delete();
                }

                continue;
            }

            // title warning jam kalau <24 jam
            if ($secondsLeft < 86400) {
                $hoursLeft = (int) $now->diffInHours($deadline, false);
                if ($hoursLeft < 1) {
                    $hoursLeft = 1;
                }
                $warnTitle = "Tenggat review tinggal {$hoursLeft} jam lagi";
            } else {
                $warnTitle = "Tenggat review {$daysLeft} hari lagi";
            }

            // L16 (uji manual #20): tanpa "Tinggal X hari lagi" di
            // akhir pesan — baris biru remaining_text di dropdown
            // sudah menampilkannya (lihat komentar di pesan tugas
            // di atas).
            $warnMessage = 'Proposal "'.($proposal->judul ?? '-').'" harus dinilai sebelum '
                .$deadline->translatedFormat('d M Y H:i').' WIB.';

            if ($existingWarning) {
                if ($existingWarning->title !== $warnTitle || $existingWarning->message !== $warnMessage) {
                    // Badge hanya dimunculkan lagi bila LEVEL
                    // peringatan naik (H-3 -> H-2 -> H-1 -> jam).
                    // Sebelumnya setiap perubahan judul — termasuk
                    // angka jam yang berubah tiap jam — memaksa
                    // is_read=false, sehingga notifikasi yang sudah
                    // dibaca tiba-tiba muncul lagi tiap jam tanpa
                    // aktivitas apa pun (laporan 15 Des 2026).
                    $levelBaru = $secondsLeft < 86400 ? 'jam' : 'hari-'.$daysLeft;
                    $levelLama = str_contains($existingWarning->title, 'jam lagi')
                        ? 'jam'
                        : (preg_match('/Tenggat review (\d+) hari lagi/', $existingWarning->title, $m)
                            ? 'hari-'.$m[1]
                            : null);

                    $existingWarning->update([
                        'title' => $warnTitle,
                        'message' => $warnMessage,
                        'type' => 'warning',
                        'is_read' => $levelLama === $levelBaru ? $existingWarning->is_read : false,
                    ]);
                }
            } else {
                Notification::create([
                    'user_id' => $reviewerId,
                    'proposal_id' => $proposal->id,
                    'title' => $warnTitle,
                    'message' => $warnMessage,
                    'type' => 'warning',
                    'is_read' => false,
                ]);
            }
        }
    }

    public function count()
    {
        if (! Auth::check()) {
            return response()->json([
                'count' => 0,
                'unread' => 0,
                'total' => 0,
            ]);
        }

        // ✅ FIX: jangan pakai Auth::id() (bisa username), pakai users.id
        $uid = (int) (Auth::user()->id ?? 0);

        if (Auth::user()->role === 'reviewer') {
            try {
                self::generateDeadlineNotifsForReviewer($uid);
            } catch (\Throwable $e) {
                Log::error('deadline notif error (count): '.$e->getMessage());
            }
        }

        // Tenggat laporan (17 Des 2026): penerima ketua + anggota
        // Diterima proposal Disetujui, peran apa pun.
        try {
            TenggatLaporan::generateNotifikasiUntukUser(Auth::user());
        } catch (\Throwable $e) {
            Log::error('tenggat laporan notif error (count): '.$e->getMessage());
        }

        $unread = Notification::where('user_id', $uid)
            ->where('is_read', false)
            ->count();

        $total = Notification::where('user_id', $uid)->count();

        return response()->json([
            'count' => $unread,
            'unread' => $unread,
            'total' => $total,
        ]);
    }

    public function fetch()
    {
        if (! Auth::check()) {
            return response()->json([]);
        }

        $user = Auth::user();
        $uid = (int) ($user->id ?? 0);

        if ($user->role === 'reviewer') {
            try {
                self::generateDeadlineNotifsForReviewer($uid);
            } catch (\Throwable $e) {
                Log::error('deadline notif error (fetch): '.$e->getMessage());
            }
        }

        try {
            TenggatLaporan::generateNotifikasiUntukUser($user);
        } catch (\Throwable $e) {
            Log::error('tenggat laporan notif error (fetch): '.$e->getMessage());
        }

        $notifications = Notification::where('user_id', $uid)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        // fallback map deadline dari proposal (kalau message gak ada deadline)
        $proposalIds = $notifications->pluck('proposal_id')->filter()->unique()->values();
        $proposalMap = [];

        if ($proposalIds->count() > 0) {
            $proposalMap = Proposal::whereIn('id', $proposalIds->all())
                ->get(['id', 'review_deadline'])
                ->keyBy('id')
                ->all();
        }

        $tz = 'Asia/Jakarta';
        $now = Carbon::now($tz);

        $notifications->transform(function ($notif) use ($proposalMap, $tz, $now) {
            if (empty($notif->title)) {
                $notif->title = 'Pemberitahuan Sistem';
            }

            // ✅ utama: ambil deadline dari message biar sesuai yang tampil
            $deadline = self::extractDeadlineFromMessage($notif->message, $tz);

            // ✅ fallback: ambil dari proposal.review_deadline
            if (! $deadline && ! empty($notif->proposal_id) && isset($proposalMap[$notif->proposal_id])) {
                $p = $proposalMap[$notif->proposal_id];
                if (! empty($p->review_deadline)) {
                    $deadline = ($p->review_deadline instanceof Carbon)
                        ? $p->review_deadline->copy()->timezone($tz)
                        : Carbon::parse($p->review_deadline, $tz);
                }
            }

            // L16 (uji manual #21): hilangkan snapshot "Tinggal X
            // hari lagi" dari badan pesan lama (strip saat render —
            // lihat stripStaleCountdown). Dilakukan SETELAH
            // ekstraksi tenggat di atas, supaya pola tanggal di
            // pesan tetap bisa dibaca. Hanya untuk notifikasi
            // tugas review — pesan jenis lain (mis. siaran admin)
            // tidak disentuh.
            if (self::isReviewDeadlineNotif($notif->title)) {
                $notif->message = self::stripStaleCountdown($notif->message);
            }

            // (j) (uji manual #21): hitung mundur hanya untuk
            // notifikasi tugas review — sumber tunggalnya
            // remaining_text yang live. Notifikasi keputusan dan
            // jenis lain tidak mendapatkannya, meski proposalnya
            // masih menyimpan review_deadline.
            if ($deadline && self::isReviewDeadlineNotif($notif->title)) {
                $notif->remaining_text = self::remainingText($now, $deadline, $tz);
                $notif->deadline_iso = $deadline->toIso8601String();
            }

            return $notif;
        });

        return response()->json($notifications);
    }

    /**
     * Tandai SATU notifikasi sebagai dibaca (temuan (a), uji
     * manual #21: klik item notifikasi tidak menandai dibaca —
     * badge lonceng tetap dan highlight biru tidak hilang).
     *
     * Hanya pemilik notifikasi yang boleh menandainya; id yang
     * tidak ada menghasilkan 404 dari route model binding.
     * Mengembalikan sisa belum-dibaca supaya JavaScript bisa
     * memperbarui badge tanpa memanggil count() lagi.
     */
    public function markAsRead(Notification $notification)
    {
        if (! Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        // ✅ FIX: jangan pakai Auth::id() (bisa username), pakai users.id
        $uid = (int) (Auth::user()->id ?? 0);

        if ((int) $notification->user_id !== $uid) {
            abort(403, 'Notifikasi ini bukan milik Anda.');
        }

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        $unread = Notification::where('user_id', $uid)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'status' => 'success',
            'message' => 'Notifikasi telah ditandai dibaca',
            'unread' => $unread,
        ]);
    }

    public function markAllAsRead()
    {
        if (! Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        // ✅ FIX: jangan pakai Auth::id() (bisa username), pakai users.id
        $uid = (int) (Auth::user()->id ?? 0);

        Notification::where('user_id', $uid)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'status' => 'success',
            'message' => 'Semua notifikasi telah dibaca',
        ]);
    }

    public function deadlineCheck()
    {
        if (! Auth::check()) {
            return response()->json(['popups' => []]);
        }

        // ✅ FIX: jangan pakai Auth::id() (bisa username), pakai users.id
        $uid = (int) (Auth::user()->id ?? 0);

        try {
            if (Auth::user()->role === 'reviewer') {
                self::generateDeadlineNotifsForReviewer($uid);
            }
            TenggatLaporan::generateNotifikasiUntukUser(Auth::user());
        } catch (\Throwable $e) {
            Log::error('deadline notif error (deadlineCheck): '.$e->getMessage());

            return response()->json(['popups' => []]);
        }

        $items = Notification::where('user_id', $uid)
            ->where('is_read', false)
            ->where('type', 'warning')
            ->where(function ($q) {
                $q->where('title', 'like', 'Tenggat review%')
                    ->orWhere('title', 'like', 'Tenggat Laporan %')
                    ->orWhere('title', 'like', 'Laporan % terlambat');
            })
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get(['title', 'message']);

        return response()->json([
            'popups' => $items->map(fn ($n) => [
                'title' => $n->title,
                // L16 (uji manual #21): pesan peringatan lama bisa
                // membawa snapshot "Tinggal X hari lagi" — strip
                // saat dirender, sama seperti di fetch().
                'message' => self::stripStaleCountdown($n->message),
            ])->values(),
        ]);
    }

    public function sendToAll(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'nullable|string',
            'type' => 'nullable|in:info,success,warning',
        ], PesanValidasi::pesan([
            'title' => 'Judul notifikasi',
            'message' => 'Pesan notifikasi',
            'type' => 'Tipe notifikasi',
        ]));

        NotificationHelper::sendToAll(
            $request->title,
            $request->message,
            $request->type ?? 'info'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Notifikasi berhasil dikirim ke semua user',
        ]);
    }

    public function sendToUser(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'message' => 'nullable|string',
            'type' => 'nullable|in:info,success,warning',
        ], PesanValidasi::pesan([
            'user_id' => 'User tujuan',
            'title' => 'Judul notifikasi',
            'message' => 'Pesan notifikasi',
            'type' => 'Tipe notifikasi',
        ]));

        NotificationHelper::send(
            $request->user_id,
            $request->title,
            $request->message,
            $request->type ?? 'info'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Notifikasi berhasil dikirim ke user',
        ]);
    }

    // ================== KODE LAMA (AMAN) ==================
    public static function notifyPeriodUpdated()
    {
        $users = User::where('role', 'pengaju')->get();

        foreach ($users as $user) {
            NotificationHelper::send(
                $user->id,
                'Periode Upload Proposal Diperbarui',
                'Periode upload proposal baru telah diperbarui. Silakan cek dashboard.',
                'info'
            );
        }
    }

    public static function notifyProposalSubmitted($userId)
    {
        NotificationHelper::send(
            $userId,
            'Proposal Dikirim',
            'Proposal Anda berhasil dikirim dan menunggu proses review.',
            'success'
        );
    }

    public static function notifyProposalUnderReview($userId)
    {
        NotificationHelper::send(
            $userId,
            'Proposal Sedang Direview',
            'Proposal Anda sedang dalam proses review oleh reviewer.',
            'info'
        );
    }

    public static function notifyProposalApproved($userId)
    {
        NotificationHelper::send(
            $userId,
            'Proposal Disetujui',
            'Selamat! Proposal Anda telah disetujui.',
            'success'
        );
    }

    public static function notifyProposalRejected($userId)
    {
        NotificationHelper::send(
            $userId,
            'Proposal Ditolak',
            'Proposal Anda ditolak. Silakan cek catatan dari reviewer.',
            'warning'
        );
    }

    /**
     * Fase 5, story 10 — LPPM mencatat temuan monev: beri tahu
     * pengaju pemilik proposal.
     */
    public static function notifyMonevDibuat(Proposal $proposal, MonevFinding $finding)
    {
        NotificationHelper::send(
            (int) $proposal->user_id,
            'Temuan Monev Baru',
            'LPPM mencatat temuan monev pada proposal "'.$proposal->judul.'": '.$finding->uraian_temuan,
            'warning',
            $proposal->id
        );
    }

    /**
     * Fase 5, story 10 — pengaju mengirim RTL + bukti perbaikan:
     * beri tahu SEMUA user role lppm.
     */
    public static function notifyRtlDikirim(Proposal $proposal, MonevFinding $finding)
    {
        NotificationHelper::sendToAll(
            'RTL Dikirim',
            'Pengaju mengirim RTL dan bukti perbaikan untuk temuan monev pada proposal "'.$proposal->judul.'". Silakan verifikasi.',
            'info',
            'lppm',
            $proposal->id
        );
    }
}
