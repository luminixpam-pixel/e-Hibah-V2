<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Pratinjau DOCX sebagai dokumen asli (16 Des 2026): berkas
 * dikonversi ke PDF dengan LibreOffice lalu ditampilkan inline,
 * sehingga tata letak, tabel, dan kop tampil seperti aslinya —
 * bukan teks polos. Hasil konversi disimpan sebagai cache
 * berdasarkan hash isi berkas, jadi konversi hanya sekali per
 * berkas. Bila LibreOffice tidak terpasang di server,
 * mengembalikan null dan pemanggil memakai pratinjau teks lama.
 */
class DocxPdfPreview
{
    public static function pdfPath(string $docxFullPath): ?string
    {
        if (! is_file($docxFullPath)) {
            return null;
        }

        $hash = hash_file('sha256', $docxFullPath);
        if ($hash === false) {
            return null;
        }

        $cacheRel = 'preview-cache/'.$hash.'.pdf';
        if (Storage::disk('public')->exists($cacheRel)) {
            return Storage::disk('public')->path($cacheRel);
        }

        $soffice = self::cariSoffice();
        if ($soffice === null) {
            return null;
        }

        $dirCache = Storage::disk('public')->path('preview-cache');
        if (! is_dir($dirCache)) {
            mkdir($dirCache, 0775, true);
        }

        $dirSementara = $dirCache.DIRECTORY_SEPARATOR.'tmp-'.bin2hex(random_bytes(6));
        mkdir($dirSementara, 0775, true);

        try {
            $perintah = escapeshellarg($soffice)
                .' --headless --norestore --convert-to pdf --outdir '
                .escapeshellarg($dirSementara).' '
                .escapeshellarg($docxFullPath).' 2>&1';

            exec($perintah, $keluaran, $kode);

            $hasil = $dirSementara.DIRECTORY_SEPARATOR
                .pathinfo($docxFullPath, PATHINFO_FILENAME).'.pdf';

            if ($kode !== 0 || ! is_file($hasil)) {
                return null;
            }

            rename($hasil, Storage::disk('public')->path($cacheRel));

            return Storage::disk('public')->path($cacheRel);
        } catch (\Throwable $e) {
            return null;
        } finally {
            foreach (glob($dirSementara.DIRECTORY_SEPARATOR.'*') ?: [] as $sisa) {
                @unlink($sisa);
            }
            @rmdir($dirSementara);
        }
    }

    private static function cariSoffice(): ?string
    {
        $kandidat = [
            'soffice',
            'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
            'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
            '/usr/bin/soffice',
            '/usr/lib/libreoffice/program/soffice',
        ];

        foreach ($kandidat as $path) {
            if ($path === 'soffice') {
                $cek = stripos(PHP_OS, 'WIN') === 0 ? 'where soffice 2>NUL' : 'command -v soffice 2>/dev/null';
                exec($cek, $out, $kode);
                if ($kode === 0 && ! empty($out[0])) {
                    return trim($out[0]);
                }
                continue;
            }
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
