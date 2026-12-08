<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Hapus angka batas RAB yang di-hardcode di teks syarat skema
     * (temuan kecil uji manual menyeluruh 8 Des 2026, butir 18):
     * sejak Batch 2 admin bisa mengubah batas persentase RAB di
     * Setelan, sehingga angka di syarat ("Honor maks 20%" dst.)
     * menjadi basi saat cap diubah — teks di form pengajuan tetap
     * menampilkan 20% walau cap sudah diubah ke 25%. Teks syarat
     * kini merujuk ke ketentuan LPPM yang berlaku; angka yang
     * berlaku tampil di Setelan ("Batas Persentase RAB") dan
     * ditegakkan saat submit. Seeder diperbarui sejalan
     * (SkemaSeeder) agar seed berikutnya memakai teks baru.
     */
    public function up(): void
    {
        $penelitianLama = "RAB:\n- Honor maks 20%.\n- Penelitian/pengumpulan data/pengadaan barang maks 55%.\n- Perjalanan maks 15%.\n- Luaran maks 10%.";
        $pkmLama = "RAB:\n- Honorarium/upah/jasa maks 25% (honor tim maks 20%).\n- Teknologi/inovasi/intervensi min 35%.\n- Pelatihan & pemberdayaan maks 20%.\n- Perjalanan maks 15%.\n- Biaya lainnya maks 5%.";
        $baru = "RAB:\n- Batas persentase tiap komponen mengikuti ketentuan LPPM yang berlaku.";

        foreach (DB::table('skemas')->where('syarat', 'like', '%- Honor maks 20%.%')->get(['id', 'syarat']) as $row) {
            DB::table('skemas')->where('id', $row->id)->update([
                'syarat' => str_replace($penelitianLama, $baru, (string) $row->syarat),
            ]);
        }

        foreach (DB::table('skemas')->where('syarat', 'like', '%- Honorarium/upah/jasa maks 25%')->get(['id', 'syarat']) as $row) {
            DB::table('skemas')->where('id', $row->id)->update([
                'syarat' => str_replace($pkmLama, $baru, (string) $row->syarat),
            ]);
        }
    }

    public function down(): void
    {
        $penelitianBaru = "RAB:\n- Batas persentase tiap komponen mengikuti ketentuan LPPM yang berlaku.";
        $penelitianLama = "RAB:\n- Honor maks 20%.\n- Penelitian/pengumpulan data/pengadaan barang maks 55%.\n- Perjalanan maks 15%.\n- Luaran maks 10%.";
        $pkmLama = "RAB:\n- Honorarium/upah/jasa maks 25% (honor tim maks 20%).\n- Teknologi/inovasi/intervensi min 35%.\n- Pelatihan & pemberdayaan maks 20%.\n- Perjalanan maks 15%.\n- Biaya lainnya maks 5%.";

        foreach (DB::table('skemas')->where('syarat', 'like', '%- Batas persentase tiap komponen mengikuti ketentuan LPPM yang berlaku.%')->get(['id', 'syarat']) as $row) {
            $syarat = (string) $row->syarat;

            // Blok PkM dibedakan dari baris "Luaran wajib" di syaratnya.
            $lama = str_contains($syarat, 'Luaran wajib:') ? $pkmLama : $penelitianLama;

            DB::table('skemas')->where('id', $row->id)->update([
                'syarat' => str_replace($penelitianBaru, $lama, $syarat),
            ]);
        }
    }
};
