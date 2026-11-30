<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penilaian Monev PkM (Tier 2, Tugas C; DRAF Panduan Hibah
     * Internal PkM UY 2027, 7.4–7.7). Hanya untuk proposal PkM
     * yang didanai (status Disetujui) — ditegakkan di controller,
     * bukan di database.
     *
     * 9 skor aspek (1–4), total = Σ(skor/4 × bobot), skala 25–100.
     * Satu penilaian per (proposal, jenis): Monev I sekali,
     * Monev II sekali. `seleksi_manual` mencatat bahwa Monev II
     * dibuat atas keputusan selektif LPPM (bukan karena total
     * Monev I < 65) — kriteria selektif lain adalah penilaian
     * LPPM dan tidak dikarang di sistem.
     */
    public function up(): void
    {
        Schema::create('monev_penilaians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposals')->cascadeOnDelete();
            $table->string('jenis'); // 'Monev I' / 'Monev II'
            $table->unsignedTinyInteger('skor_kemajuan');
            $table->unsignedTinyInteger('skor_kesesuaian');
            $table->unsignedTinyInteger('skor_mitra');
            $table->unsignedTinyInteger('skor_mahasiswa');
            $table->unsignedTinyInteger('skor_luaran');
            $table->unsignedTinyInteger('skor_anggaran');
            $table->unsignedTinyInteger('skor_dokumentasi');
            $table->unsignedTinyInteger('skor_capaian');
            $table->unsignedTinyInteger('skor_kendala');
            $table->decimal('total', 5, 2);
            $table->string('kategori');
            $table->text('rekomendasi')->nullable();
            $table->date('batas_tindak_lanjut')->nullable();
            $table->boolean('seleksi_manual')->default(false);
            $table->foreignId('penilai_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['proposal_id', 'jenis']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monev_penilaians');
    }
};
