<?php

namespace App\Providers;

use App\Models\Fakultas;
// TAMBAHKAN 3 BARIS DI BAWAH INI:
use App\Models\Notification;
use App\Models\Template;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::updated(function (User $user): void {
            if ($user->wasChanged('role') && Auth::check()) {
                \App\Models\ActivityLog::keamanan('Perubahan peran pengguna #'.$user->id.' dari '.$user->getOriginal('role').' menjadi '.$user->role);
            }
        });

        // Gunakan View Composer
        view()->composer('*', function ($view) {

            // 1. Cek tabel fakultas
            if (Schema::hasTable('fakultas')) {
                $view->with('list_fakultas', Fakultas::all());
            }

            // 2. Cek tabel templates
            if (Schema::hasTable('templates')) {
                $view->with('template_kemajuan', Template::where('jenis', 'laporan_kemajuan')->first());
                $view->with('template_akhir', Template::where('jenis', 'laporan_akhir')->first());
                // Template laporan kemajuan per kategori (8 Des 2026):
                // halaman /laporan-kemajuan menampilkan template sesuai
                // kategori proposal terpilih; 'laporan_kemajuan'
                // generik dipakai sebagai fallback bila template
                // kategori belum diunggah.
                $view->with('template_kemajuan_penelitian', Template::where('jenis', 'laporan_kemajuan_penelitian')->first());
                $view->with('template_kemajuan_pkm', Template::where('jenis', 'laporan_kemajuan_pkm')->first());
                // Template proposal (8 Des 2026): tautan unduh di form
                // buat/edit proposal — tampil sesuai track skema terpilih
                // (penelitian -> Template Proposal Penelitian, pkm ->
                // Template Proposal PkM), diatur JS di kedua form.
                $view->with('template_proposal_penelitian', Template::where('jenis', 'proposal_penelitian')->first());
                $view->with('template_proposal_pkm', Template::where('jenis', 'proposal_pkm')->first());
            }

            // 3. Notifikasi (badge bell)
            $notifUnread = 0;
            $notifTotal = 0;

            if (Schema::hasTable('notifications') && Auth::check()) {
                // ✅ PENTING: pakai users.id (angka), BUKAN Auth::id() (username)
                $uid = Auth::user()->id;

                $notifUnread = Notification::where('user_id', $uid)
                    ->where('is_read', false)
                    ->count();

                $notifTotal = Notification::where('user_id', $uid)->count();
            }

            $view->with('notif_unread_count', $notifUnread);
            $view->with('notif_total_count', $notifTotal);
        });

        // Daftar dosen untuk autocomplete anggota — HANYA untuk form
        // pengajuan proposal. Sebelumnya dibagikan ke SEMUA view lewat
        // composer '*' di atas, sehingga <datalist id="dosenList"> di
        // layout global me-render nama semua dosen di setiap halaman
        // (mis. /admin/reviewer), yang merusak assertion pagination.
        view()->composer(['proposal.create', 'proposal.edit-proposal'], function ($view) {
            if (Schema::hasTable('users')) {
                $view->with('all_dosen', User::whereIn('role', ['reviewer', 'pengaju'])->get());
            }
        });
    }
}
