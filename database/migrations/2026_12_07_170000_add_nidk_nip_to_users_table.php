<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Revisi pasca-demo LPPM 7 Des 2026, Batch 1 butir E2:
     * pencarian anggota tim harus bisa memakai NIDK dan NIP selain
     * NIDN dan nama. Kolom baru nullable: data lama (hanya punya
     * nidn) tetap valid, dan dosen tanpa NIDK/NIP tetap bisa dicari
     * lewat nama atau NIDN.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'nidk')) {
                $table->string('nidk')->nullable();
            }

            if (! Schema::hasColumn('users', 'nip')) {
                $table->string('nip')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'nidk')) {
                $table->dropColumn('nidk');
            }

            if (Schema::hasColumn('users', 'nip')) {
                $table->dropColumn('nip');
            }
        });
    }
};
