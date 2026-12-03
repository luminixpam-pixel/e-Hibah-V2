<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan revisi dari keputusan pendanaan (temuan uji manual #18,
     * 3 Des 2026): sebelumnya modal keputusan admin di /proposal-selesai
     * tidak punya kolom catatan revisi, sehingga admin tidak bisa
     * menuliskan apa yang harus diperbaiki saat memutuskan Direvisi —
     * dan kotak "Catatan revisi" di dashboard pengaju selama ini
     * menampilkan komentar review terakhir (bukan catatan khusus).
     * Kolom nullable: keputusan lama (NULL) tetap tampil tanpa catatan.
     * Catatan hanya diisi untuk keputusan Direvisi; keputusan lain
     * mengosongkannya (lihat ProposalController::keputusan()).
     */
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->text('catatan_revisi')->nullable()->after('status_pendanaan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn('catatan_revisi');
        });
    }
};
