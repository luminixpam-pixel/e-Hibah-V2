<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tenggat Laporan Kemajuan & Laporan Akhir (17 Des 2026, masukan
 * bimbingan): diatur admin/LPPM per periode hibah di halaman
 * Jadwal & Kalender. Kolom di proposals adalah perpanjangan khusus
 * per proposal oleh admin — bila terisi, mengalahkan tenggat
 * periode. Keduanya nullable: belum diatur berarti tidak ada
 * tenggat (tidak ada notifikasi), bukan tenggat karangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hibah_periods', 'tenggat_laporan_kemajuan')) {
            Schema::table('hibah_periods', function (Blueprint $table) {
                $table->date('tenggat_laporan_kemajuan')->nullable();
            });
        }

        if (! Schema::hasColumn('hibah_periods', 'tenggat_laporan_akhir')) {
            Schema::table('hibah_periods', function (Blueprint $table) {
                $table->date('tenggat_laporan_akhir')->nullable();
            });
        }

        if (! Schema::hasColumn('proposals', 'tenggat_laporan_kemajuan')) {
            Schema::table('proposals', function (Blueprint $table) {
                $table->date('tenggat_laporan_kemajuan')->nullable();
            });
        }

        if (! Schema::hasColumn('proposals', 'tenggat_laporan_akhir')) {
            Schema::table('proposals', function (Blueprint $table) {
                $table->date('tenggat_laporan_akhir')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['tenggat_laporan_kemajuan', 'tenggat_laporan_akhir'] as $kolom) {
            if (Schema::hasColumn('hibah_periods', $kolom)) {
                Schema::table('hibah_periods', function (Blueprint $table) use ($kolom) {
                    $table->dropColumn($kolom);
                });
            }

            if (Schema::hasColumn('proposals', $kolom)) {
                Schema::table('proposals', function (Blueprint $table) use ($kolom) {
                    $table->dropColumn($kolom);
                });
            }
        }
    }
};
