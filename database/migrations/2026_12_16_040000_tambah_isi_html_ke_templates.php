<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Isi template yang diedit admin langsung di sistem (16 Des 2026).
 * Bila terisi, pratinjau dan unduhan memakai isi ini (unduhan
 * dibuatkan berkas .docx dari isinya); berkas unggahan lama tetap
 * tersimpan sebagai cadangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('templates', 'isi_html')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->longText('isi_html')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('templates', 'isi_html')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->dropColumn('isi_html');
            });
        }
    }
};
