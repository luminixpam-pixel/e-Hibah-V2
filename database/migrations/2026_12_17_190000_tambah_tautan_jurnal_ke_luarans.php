<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tautan/alamat web jurnal luaran (17 Des 2026, masukan bimbingan):
 * publikasi luaran bisa dicek langsung dari sistem. Opsional,
 * divalidasi sebagai URL di LuaranController.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('luarans', 'tautan_jurnal')) {
            Schema::table('luarans', function (Blueprint $table) {
                $table->string('tautan_jurnal', 2048)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('luarans', 'tautan_jurnal')) {
            Schema::table('luarans', function (Blueprint $table) {
                $table->dropColumn('tautan_jurnal');
            });
        }
    }
};
