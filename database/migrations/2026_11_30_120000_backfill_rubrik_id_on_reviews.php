<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Backfill reviews.rubrik_id yang masih NULL (T1 uji manual
     * regresi #12, 30 Nov 2026): review pra-rubrik (form lama 7
     * kriteria) dibuat sebelum kolom rubrik_id ada, jadi guard
     * RubrikController@destroy tidak melihat jejaknya dan rubrik
     * yang dirujuk review lama bisa terhapus (kasus: rubrik Khusus).
     *
     * Jejak dipakai berurutan: (1) rubrik_snapshot.rubrik_id bila
     * ada (review baru selalu menyimpannya); (2) track dari kategori
     * skema proposalnya (Khusus → khusus, PkM → pkm, lainnya →
     * penelitian), cari baris rubrik ber-track itu, utamakan yang
     * aktif. Bila tidak ketemu, biarkan NULL.
     *
     * Idempotent (hanya menyentuh rubrik_id NULL) dan no-op di DB
     * kosong — aman diulang dan aman untuk test suite (SQLite
     * in-memory, tabel kosong saat migrasi jalan).
     */
    public function up(): void
    {
        if (! Schema::hasTable('reviews') || ! Schema::hasColumn('reviews', 'rubrik_id')
            || ! Schema::hasTable('rubriks') || ! Schema::hasTable('proposals')
            || ! Schema::hasTable('skemas')) {
            return;
        }

        DB::table('reviews')->whereNull('rubrik_id')->chunkById(100, function ($reviews) {
            foreach ($reviews as $review) {
                $rubrikId = $this->rubrikIdUntukReview($review);

                if ($rubrikId !== null) {
                    DB::table('reviews')->where('id', $review->id)->update(['rubrik_id' => $rubrikId]);
                }
            }
        });
    }

    /**
     * Tentukan rubrik untuk satu review lama, atau null bila tidak
     * ada jejak yang bisa dipakai.
     */
    private function rubrikIdUntukReview(object $review): ?int
    {
        // (1) Snapshot review baru selalu menyimpan rubrik_id.
        $snapshot = is_string($review->rubrik_snapshot ?? null)
            ? json_decode($review->rubrik_snapshot, true)
            : null;

        if (is_array($snapshot) && ! empty($snapshot['rubrik_id'])) {
            $id = (int) $snapshot['rubrik_id'];

            if (DB::table('rubriks')->where('id', $id)->exists()) {
                return $id;
            }
        }

        // (2) Turunkan track dari kategori skema proposal.
        $kategori = DB::table('proposals')
            ->join('skemas', 'proposals.skema_id', '=', 'skemas.id')
            ->where('proposals.id', $review->proposal_id)
            ->value('skemas.kategori');

        if (! is_string($kategori) || $kategori === '') {
            return null;
        }

        $track = match ($kategori) {
            'Khusus' => 'khusus',
            'PkM' => 'pkm',
            default => 'penelitian',
        };

        // Utamakan rubrik aktif; bila tidak ada, biarkan NULL.
        $id = DB::table('rubriks')->where('track', $track)
            ->orderByDesc('aktif')->orderBy('id')->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * down() sengaja tidak mengembalikan NULL: backfill menutup
     * lubang jejak dan rubrik_id hasil backfill tidak bisa dibedakan
     * dari rubrik_id yang diisi saat submit review.
     */
    public function down(): void
    {
    }
};
