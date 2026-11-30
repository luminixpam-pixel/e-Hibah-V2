<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track siklus pada periode hibah (Tier 2, Tugas C): periode
     * hanya menerima pengajuan dari track yang cocok — 'penelitian',
     * 'pkm', atau 'semua' (kedua track). Default 'penelitian':
     * periode berjalan (25 Nov–25 Des 2026) otomatis menjadi
     * periode penelitian, sehingga skema PkM terblokir sampai admin
     * membuka periode PkM. TANGGAL pembukaan PkM TIDAK dikarang di
     * sini — admin yang membuat periode PkM saat waktunya tiba.
     */
    public function up(): void
    {
        Schema::table('hibah_periods', function (Blueprint $table) {
            $table->string('track')->default('penelitian')->after('end_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hibah_periods', function (Blueprint $table) {
            $table->dropColumn('track');
        });
    }
};
