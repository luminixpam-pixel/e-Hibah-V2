<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kategori 'PkM' ke enum skemas.kategori + kolom jalur
     * (Tier 2, Tugas C; DRAF Panduan Hibah Internal PkM UY 2027).
     *
     * Doctrine/DBAL tidak terpasang di proyek ini, jadi enum diubah
     * dengan raw statement (MySQL) / bangun ulang tabel (SQLite):
     * Laravel memetakan enum SQLite menjadi kolom varchar dengan
     * CHECK ("kategori" in (...)), sehingga menambah nilai enum di
     * SQLite berarti membangun ulang tabel — tanpa itu, insert
     * 'PkM' gagal di CHECK constraint saat test (RefreshDatabase
     * memakai SQLite :memory:).
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $this->bangunUlangTabelSqlite(['Pembinaan', 'Kompetisi', 'Khusus', 'PkM']);

            // Unique (kategori, bidang) ikut hilang saat tabel
            // dibangun ulang — pasang lagi di sini.
            Schema::table('skemas', function (Blueprint $table) {
                $table->unique(['kategori', 'bidang']);
            });
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE `skemas` MODIFY `kategori` ENUM('Pembinaan', 'Kompetisi', 'Khusus', 'PkM') NOT NULL");

            if (! Schema::hasColumn('skemas', 'jalur')) {
                Schema::table('skemas', function (Blueprint $table) {
                    $table->string('jalur')->nullable()->after('bidang');
                });
            }
        } else {
            // Driver lain: enum tidak diubah (tidak dikenal di sini),
            // kolom jalur tetap ditambahkan.
            if (! Schema::hasColumn('skemas', 'jalur')) {
                Schema::table('skemas', function (Blueprint $table) {
                    $table->string('jalur')->nullable()->after('bidang');
                });
            }
        }

        // Kunci seeder PkM adalah (kategori, jalur): cegah dua baris
        // PkM berjalur sama. Baris non-PkM berjalur NULL tidak saling
        // bertabrakan karena NULL dianggap berbeda di unique index
        // (MySQL maupun SQLite).
        Schema::table('skemas', function (Blueprint $table) {
            $table->unique(['kategori', 'jalur']);
        });
    }

    /**
     * Bangun ulang tabel skemas dengan daftar enum kategori yang baru
     * (hanya SQLite). Kolom jalur ikut dibuat di tabel baru; baris
     * lama belum punya jalur (NULL). FK proposals.skema_id menunjuk
     * nama tabel, jadi setelah rename FK tetap mengarah ke tabel
     * yang benar — foreign key dimatikan selama pembangunan ulang
     * agar DROP TABLE lama tidak ditolak.
     */
    private function bangunUlangTabelSqlite(array $kategori): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::create('skemas_baru', function (Blueprint $table) use ($kategori) {
                $table->id();
                $table->enum('kategori', $kategori);
                $table->enum('bidang', ['Kesehatan', 'Humaniora'])->nullable();
                $table->string('jalur')->nullable();
                $table->decimal('plafon', 15, 2)->default(0);
                $table->unsignedInteger('kuota')->default(0);
                $table->text('deskripsi')->nullable();
                $table->text('syarat')->nullable();
                $table->timestamps();
            });

            $kolomJalur = Schema::hasColumn('skemas', 'jalur') ? 'jalur' : 'NULL';

            DB::statement(
                'INSERT INTO skemas_baru (id, kategori, bidang, jalur, plafon, kuota, deskripsi, syarat, created_at, updated_at) '.
                "SELECT id, kategori, bidang, {$kolomJalur}, plafon, kuota, deskripsi, syarat, created_at, updated_at FROM skemas"
            );

            Schema::drop('skemas');
            Schema::rename('skemas_baru', 'skemas');
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Reverse the migrations.
     *
     * Hanya bisa jalan bila sudah tidak ada baris PkM — mengecilkan
     * enum saat masih ada data PkM akan gagal (MySQL) / melanggar
     * CHECK (SQLite). Hapus dulu baris PkM-nya.
     */
    public function down(): void
    {
        if (DB::table('skemas')->where('kategori', 'PkM')->exists()) {
            throw new \RuntimeException('Rollback dibatalkan: masih ada skema PkM. Hapus dulu baris PkM sebelum rollback.');
        }

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            // Tabel dibangun ulang tanpa enum PkM; unique
            // (kategori, jalur) tidak pernah dibuat di tabel baru,
            // jadi tidak ada yang perlu dihapus — cukup buang kolom
            // jalur dan pasang lagi unique (kategori, bidang).
            $this->bangunUlangTabelSqlite(['Pembinaan', 'Kompetisi', 'Khusus']);

            Schema::table('skemas', function (Blueprint $table) {
                $table->unique(['kategori', 'bidang']);
                $table->dropColumn('jalur');
            });
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE `skemas` MODIFY `kategori` ENUM('Pembinaan', 'Kompetisi', 'Khusus') NOT NULL");

            Schema::table('skemas', function (Blueprint $table) {
                $table->dropUnique(['kategori', 'jalur']);
                $table->dropColumn('jalur');
            });
        } else {
            Schema::table('skemas', function (Blueprint $table) {
                $table->dropUnique(['kategori', 'jalur']);
                $table->dropColumn('jalur');
            });
        }
    }
};
