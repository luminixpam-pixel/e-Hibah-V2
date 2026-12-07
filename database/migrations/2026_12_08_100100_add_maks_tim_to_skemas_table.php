<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batas ukuran tim skema bisa diubah admin per skema (Batch 2,
     * C3, 8 Des 2026): sebelumnya batas di-hardcode di
     * Skema::maksUkuranTim() dari kategori (Kompetisi 3, Khusus 1,
     * lainnya tanpa batas), sehingga LPPM/admin tidak bisa mengubahnya
     * tanpa ubah kode. Kolom nullable: baris lama (NULL) tetap memakai
     * aturan baku kategori lewat fallback maksUkuranTim().
     */
    public function up(): void
    {
        Schema::table('skemas', function (Blueprint $table) {
            $table->integer('maks_tim')->nullable()->after('komposisi_tim');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skemas', function (Blueprint $table) {
            $table->dropColumn('maks_tim');
        });
    }
};
