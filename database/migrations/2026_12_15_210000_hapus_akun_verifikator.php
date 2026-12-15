<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus akun tes lama 'verifikator' (peran verifikator sudah
     * dihapus di Batch 3, verifikasi dilakukan Dekan per fakultas).
     * Akunnya masih ada di database lama dan masih bisa login,
     * padahal seeder sudah tidak membuatnya lagi.
     *
     * Penghapusan TIDAK membabi buta: proposals.user_id,
     * reviews.reviewer_id, dan proposal_reviewers.reviewer_id
     * ber-cascade, jadi bila akun ini pernah membuat proposal /
     * menilai / di-plot sebagai reviewer, migration berhenti dan
     * melapor agar data asli tidak ikut terhapus. Relasi lain aman:
     * verifications.verifikator_id dan proposal_members.user_id
     * nullOnDelete, cascade sisanya hanya notifikasi/log akun itu
     * sendiri. dokumen_resmis.uploaded_by restrict, dialihkan ke
     * admin lebih dulu.
     */
    public function up(): void
    {
        $user = DB::table('users')->where('username', 'verifikator')->first();
        if (! $user) {
            return; // sudah tidak ada (mis. database fresh)
        }

        $terikat = [
            'proposals' => DB::table('proposals')->where('user_id', $user->id)->count(),
            'reviews' => DB::table('reviews')->where('reviewer_id', $user->id)->count(),
            'proposal_reviewers' => DB::table('proposal_reviewers')->where('reviewer_id', $user->id)->count(),
        ];
        if (array_sum($terikat) > 0) {
            throw new RuntimeException(
                'Akun verifikator masih terikat data: '.json_encode($terikat)
                .'. Penghapusan dibatalkan agar proposal/review tidak ikut terhapus cascade.'
            );
        }

        DB::transaction(function () use ($user) {
            if (Schema::hasTable('dokumen_resmis')) {
                $adminId = DB::table('users')->where('username', 'admin')->value('id');
                DB::table('dokumen_resmis')
                    ->where('uploaded_by', $user->id)
                    ->update(['uploaded_by' => $adminId]);
            }
            DB::table('sessions')->where('user_id', $user->id)->delete();
            if (Schema::hasTable('admin_documents')) {
                DB::table('admin_documents')->where('uploaded_by', $user->id)->delete();
            }
            DB::table('users')->where('id', $user->id)->delete();
        });
    }

    public function down(): void
    {
        // Tidak dapat dibalikkan: akun tes lama tidak dibuat ulang
        // (peran verifikator sudah dihapus di Batch 3).
    }
};
