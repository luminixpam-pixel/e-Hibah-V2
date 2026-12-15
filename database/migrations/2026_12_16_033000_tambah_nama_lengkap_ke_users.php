<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama lengkap resmi pengguna (16 Des 2026), terpisah dari
     * `name` yang sering berupa username. Wajib diisi lewat
     * pop-up sebelum mengajukan proposal; nama ketua pengusul
     * diambil dari kolom ini.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'nama_lengkap')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nama_lengkap')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'nama_lengkap')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('nama_lengkap');
            });
        }
    }
};
