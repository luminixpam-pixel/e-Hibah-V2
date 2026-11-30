<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak rubrik pada review (Tier 2, 30 Nov 2026): rubrik_id +
     * snapshot JSON kriteria saat submit, dan rekomendasi kelayakan
     * untuk track PkM. Kolom `status` review SENGAJA dipertahankan
     * untuk data lama — tidak lagi diisi form baru.
     */
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('rubrik_id')->nullable()->after('reviewer_id')
                ->constrained('rubriks')->nullOnDelete();
            $table->json('rubrik_snapshot')->nullable()->after('rubrik_id');
            $table->string('rekomendasi')->nullable()->after('rubrik_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropForeign(['rubrik_id']);
            $table->dropColumn(['rubrik_id', 'rubrik_snapshot', 'rekomendasi']);
        });
    }
};
