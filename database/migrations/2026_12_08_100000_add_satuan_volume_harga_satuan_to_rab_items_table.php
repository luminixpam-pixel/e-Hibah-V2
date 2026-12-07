<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batch 2 butir C1: rincian per item RAB — satuan, volume, dan
     * harga satuan. Ketiga kolom nullable: baris RAB lama (hanya
     * nama + jumlah) tetap jalan tanpa perubahan; jumlah terhitung
     * (volume x harga satuan) hanya dipakai bila keduanya terisi
     * (lihat ProposalController::jumlahRabItemTerhitung()).
     */
    public function up(): void
    {
        Schema::table('rab_items', function (Blueprint $table) {
            $table->string('satuan')->nullable()->after('nama_komponen');
            $table->decimal('volume', 12, 2)->nullable()->after('satuan');
            $table->decimal('harga_satuan', 15, 2)->nullable()->after('volume');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rab_items', function (Blueprint $table) {
            $table->dropColumn(['satuan', 'volume', 'harga_satuan']);
        });
    }
};
