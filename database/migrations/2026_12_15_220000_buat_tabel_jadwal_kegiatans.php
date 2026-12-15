<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jadwal kegiatan hibah yang bisa diedit admin (15 Des 2026).
 *
 * Sebelumnya 9 kegiatan selain Penerimaan Proposal (Pengumpulan,
 * Review, Pengumuman Didanai, Kontrak, Pencairan, Pelaksanaan,
 * Monev, Laporan Akhir, Publikasi) adalah templat tetap di kode
 * halaman kalender. Kini tersimpan di tabel ini dan diedit lewat
 * halaman Edit Jadwal Kegiatan. Penerimaan Proposal TIDAK masuk
 * tabel ini: tanggalnya tetap diatur form periode hibah karena
 * tanggal yang sama menggerakkan buka/tutup pengajuan.
 *
 * Baris awal diisi templat lama, dijangkarkan ke tahun mulai
 * periode hibah terbaru (atau tahun berjalan bila belum ada
 * periode), supaya tampilan kalender tidak berubah setelah migrasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('warna', 7)->default('#2e7d32');
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        // Tahun diambil di PHP (bukan YEAR() SQL) supaya migrasi
        // jalan di MySQL maupun SQLite untuk pengujian.
        $mulaiPeriodeTerbaru = DB::table('hibah_periods')
            ->orderByDesc('start_date')
            ->value('start_date');
        $tahunUsulan = $mulaiPeriodeTerbaru
            ? (int) substr((string) $mulaiPeriodeTerbaru, 0, 4)
            : (int) date('Y');
        $tahunAjaran = $tahunUsulan + 1;
        $sekarang = now();

        $templat = [
            ['Pengumpulan Proposal ke Universitas', "$tahunUsulan-05-01", "$tahunUsulan-05-31", '#1565c0'],
            ['Review & Perbaikan', "$tahunUsulan-06-01", "$tahunUsulan-07-31", '#f9a825'],
            ['Pengumuman Proposal Didanai', "$tahunUsulan-07-15", null, '#8e24aa'],
            ['Tanda Tangan Kontrak', "$tahunUsulan-08-01", "$tahunUsulan-08-31", '#5d4037'],
            ['Pencairan Dana Penelitian', "$tahunUsulan-08-10", null, '#00897b'],
            ['Pelaksanaan Penelitian', "$tahunUsulan-08-15", "$tahunAjaran-07-31", '#546e7a'],
            ['Monitoring Evaluasi', "$tahunAjaran-03-10", "$tahunAjaran-03-20", '#ff9800'],
            ['Laporan Akhir', "$tahunAjaran-07-10", "$tahunAjaran-07-31", '#3f51b5'],
            ['Publikasi & Seminar', "$tahunAjaran-08-01", "$tahunAjaran-12-31", '#6d4c41'],
        ];

        foreach ($templat as $i => [$judul, $mulai, $selesai, $warna]) {
            DB::table('jadwal_kegiatans')->insert([
                'judul' => $judul,
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
                'warna' => $warna,
                'urutan' => $i + 1,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kegiatans');
    }
};
