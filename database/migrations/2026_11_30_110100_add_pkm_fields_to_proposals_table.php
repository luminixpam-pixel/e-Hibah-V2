<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Field pengajuan PkM (Tier 2, Tugas C; DRAF Panduan Hibah
     * Internal PkM UY 2027 Bab IV–V). Semua nullable di database:
     * wajibnya hanya ditegakkan saat submit untuk track PkM
     * (ProposalController), draft boleh kosong.
     *
     * jalur_koordinasi: unit yang mengoordinasikan usulan —
     * 'Fakultas/SPS' (jalur Fakultas/Sekolah Pascasarjana) atau
     * 'PPKS' / 'YARSI TB Care' (keduanya masuk jalur Pusat).
     */
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->string('jalur_koordinasi')->nullable()->after('skema_id');
            $table->string('mitra_nama')->nullable();
            $table->text('mitra_kontribusi')->nullable();
            $table->string('surat_mitra_path')->nullable();
            $table->string('sdg')->nullable();
            $table->string('sdg_target')->nullable();
            $table->string('tema_unggulan')->nullable();
            $table->unsignedInteger('mahasiswa_jumlah')->nullable();
            $table->text('mahasiswa_peran')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn([
                'jalur_koordinasi',
                'mitra_nama',
                'mitra_kontribusi',
                'surat_mitra_path',
                'sdg',
                'sdg_target',
                'tema_unggulan',
                'mahasiswa_jumlah',
                'mahasiswa_peran',
            ]);
        });
    }
};
