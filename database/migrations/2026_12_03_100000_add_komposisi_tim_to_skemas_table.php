<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Komposisi Tim skema bisa diubah admin per skema (info popup
     * detail skema di landing page, 3 Des 2026): sebelumnya teks
     * Komposisi Tim di-hardcode di landing/index.blade.php dari
     * kategori, sehingga admin tidak bisa mengubahnya. Kolom
     * nullable: baris lama (NULL) tetap tampil sama persis lewat
     * fallback Skema::teksKomposisiTim().
     */
    public function up(): void
    {
        Schema::table('skemas', function (Blueprint $table) {
            $table->text('komposisi_tim')->nullable()->after('kuota');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skemas', function (Blueprint $table) {
            $table->dropColumn('komposisi_tim');
        });
    }
};
