<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rubrik penilaian (Tier 2, 30 Nov 2026): satu baris per track
     * penilaian — 'penelitian', 'khusus', 'pkm'. Kriteria dan bobot
     * tinggal di rubrik_kriterias agar bisa dikelola admin tanpa
     * mengubah kode (keputusan user 30 Nov 2026).
     */
    public function up(): void
    {
        Schema::create('rubriks', function (Blueprint $table) {
            $table->id();
            $table->string('track')->unique();
            $table->string('nama');
            $table->integer('skala');
            $table->integer('skor_maks');
            $table->json('skor_diizinkan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rubriks');
    }
};
