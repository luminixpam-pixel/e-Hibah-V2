<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kriteria per rubrik penilaian (Tier 2, 30 Nov 2026). Bobot
     * dalam persen; jumlah bobot kriteria AKTIF satu rubrik harus
     * 100 (ditegakkan RubrikController@update).
     */
    public function up(): void
    {
        Schema::create('rubrik_kriterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubrik_id')->constrained('rubriks')->cascadeOnDelete();
            $table->string('nama');
            $table->decimal('bobot', 5, 2);
            $table->integer('urutan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rubrik_kriterias');
    }
};
