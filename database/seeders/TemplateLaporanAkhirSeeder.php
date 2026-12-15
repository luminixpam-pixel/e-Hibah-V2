<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Template laporan akhir penelitian dan PkM (16 Des 2026), disusun
 * dari dokumen contoh LPPM: laporan akhir penelitian (struktur poin
 * C–H) dan laporan akhir pengabdian masyarakat (struktur BAB 1–9).
 * Berkas .docx ikut di repo sebagai base64 (database/seeders/files/*.b64)
 * dan disalin ke
 * storage publik; aman dijalankan berulang (updateOrCreate per jenis).
 */
class TemplateLaporanAkhirSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            'laporan_akhir_penelitian' => 'Template_Laporan_Akhir_Penelitian_Universitas_YARSI.docx',
            'laporan_akhir_pkm' => 'Template_Laporan_Akhir_PkM_Universitas_YARSI.docx',
        ];

        foreach ($daftar as $jenis => $namaFile) {
            $sumber = database_path('seeders/files/'.$namaFile.'.b64');
            if (! is_file($sumber)) {
                continue;
            }

            $tujuan = 'templates/'.$namaFile;
            Storage::disk('public')->put($tujuan, base64_decode(file_get_contents($sumber)));

            Template::updateOrCreate(
                ['jenis' => $jenis],
                ['nama_template' => $namaFile, 'file_path' => $tujuan]
            );
        }
    }
}
