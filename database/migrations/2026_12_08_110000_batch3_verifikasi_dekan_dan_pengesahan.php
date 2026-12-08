<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batch 3 (revisi pasca-demo LPPM 7 Des 2026, diputuskan user
     * 8 Des 2026):
     * - Verifikasi fakultas pindah dari verifikator ke Dekan.
     *   Status lama 'Lolos Administrasi' / 'Revisi Administrasi'
     *   diganti 'Lolos Verifikasi Fakultas' / 'Revisi Verifikasi
     *   Fakultas' — termasuk DATA LIVE yang sudah berstatus lama
     *   (mis. EH-2026-0043): nilainya di-rename di sini, bukan
     *   hanya di kode, supaya tidak ada proposal yang tertinggal
     *   dengan status yang tidak lagi dikenali alur mana pun.
     * - Pengesahan tercatat di proposals: siapa + kapan Dekan
     *   mengesahkan (aksi Sahkan) dan siapa + kapan Kepala LPPM
     *   mengesahkan (saat ranking selesai / status jadi
     *   'Menunggu Keputusan'). Kolom nullable: bila belum ada,
     *   Bagian C dokumen gabungan menampilkan 'Belum disahkan'.
     * - Verifikasi menyimpan centang pernyataan tanggung jawab
     *   Dekan (wajib saat mengesahkan).
     *
     * Kolom verifications.verifikator_id DIPERTAHANKAN namanya
     * (kini menyimpan id Dekan / LPPM yang memeriksa) agar tidak
     * perlu rename kolom di MySQL live.
     */
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->string('disahkan_dekan_oleh')->nullable()->after('catatan_revisi');
            $table->dateTime('disahkan_dekan_pada')->nullable()->after('disahkan_dekan_oleh');
            $table->string('disahkan_kepala_lppm_oleh')->nullable()->after('disahkan_dekan_pada');
            $table->dateTime('disahkan_kepala_lppm_pada')->nullable()->after('disahkan_kepala_lppm_oleh');
        });

        Schema::table('verifications', function (Blueprint $table) {
            $table->boolean('pernyataan_tanggung_jawab')->default(false)->after('catatan');
        });

        // Rename nilai status lama di data live (dan data uji yang
        // sudah ada) ke nama baru Batch 3.
        DB::table('proposals')
            ->where('status', 'Lolos Administrasi')
            ->update(['status' => 'Lolos Verifikasi Fakultas']);

        DB::table('proposals')
            ->where('status', 'Revisi Administrasi')
            ->update(['status' => 'Revisi Verifikasi Fakultas']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('proposals')
            ->where('status', 'Lolos Verifikasi Fakultas')
            ->update(['status' => 'Lolos Administrasi']);

        DB::table('proposals')
            ->where('status', 'Revisi Verifikasi Fakultas')
            ->update(['status' => 'Revisi Administrasi']);

        Schema::table('verifications', function (Blueprint $table) {
            $table->dropColumn('pernyataan_tanggung_jawab');
        });

        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn([
                'disahkan_dekan_oleh',
                'disahkan_dekan_pada',
                'disahkan_kepala_lppm_oleh',
                'disahkan_kepala_lppm_pada',
            ]);
        });
    }
};
