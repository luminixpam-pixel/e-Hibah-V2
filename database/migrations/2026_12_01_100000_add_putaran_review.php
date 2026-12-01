<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Putaran penilaian ulang (F2, 1 Des 2026): setelah pengaju
     * mengirim revisi atas keputusan Direvisi, proposal dikembalikan
     * ke reviewer yang sama untuk dinilai kembali. Review putaran
     * lama dipertahankan sebagai riwayat (bukan dihapus), jadi
     * penilaian dibedakan per putaran:
     * - proposals.putaran_review: putaran penilaian yang sedang
     *   berjalan (default 1 = penilaian pertama).
     * - reviews.putaran: putaran saat review itu dikirim.
     * Guard "satu reviewer menilai sekali" dan penghitung
     * "Review Selesai" memakai putaran berjalan, bukan semua review.
     */
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->unsignedSmallInteger('putaran_review')->default(1)->after('review_deadline');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->unsignedSmallInteger('putaran')->default(1)->after('reviewer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('putaran');
        });

        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn('putaran_review');
        });
    }
};
