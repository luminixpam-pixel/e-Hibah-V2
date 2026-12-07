<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Revisi pasca-demo LPPM 7 Des 2026, Batch 1 butir F1:
     * target luaran yang dituju pengusul (Buku ajar / Buku
     * referensi / Jurnal Nasional ber-Sinta / Jurnal Internasional
     * Scopus). Kolom nullable: proposal lama (NULL) tetap tampil
     * tanpa target luaran; wajibnya hanya saat kirim pengajuan
     * (lihat ProposalController::store/update/submit).
     */
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->string('target_luaran')->nullable()->after('nama_ketua');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn('target_luaran');
        });
    }
};
