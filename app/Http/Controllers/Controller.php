<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Storage;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    protected function pesanGangguan(\Throwable $exception, string $pesan): string
    {
        $kode = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(10));
        \Illuminate\Support\Facades\Log::error($pesan, [
            'referensi' => $kode,
            'jenis' => $exception::class,
            'rute' => request()->route()?->getName(),
            'user_id' => request()->user()?->id,
        ]);

        return $pesan.' Kode kejadian '.$kode;
    }

    /** Berkas sebelum pemisahan disk privat masih berada di disk lama. */
    protected function diskBerkas(string $path): \Illuminate\Filesystem\FilesystemAdapter
    {
        $privat = Storage::disk('hibah');

        return $privat->exists($path) ? $privat : Storage::disk('public');
    }

    /**
     * MIME type yang bisa di-preview inline di browser (PDF dan gambar).
     */
    protected const PREVIEWABLE_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    /**
     * Tampilkan file dari penyimpanan aplikasi di dalam browser bila tipenya
     * bisa di-preview (PDF / gambar); bila tidak, arahkan ke route
     * download yang diberikan.
     *
     * $path hanya berasal dari kolom database — tidak pernah dari
     * input user — sehingga tidak ada risiko path traversal.
     */
    protected function previewStoredFile(string $path, string $displayName, string $downloadRoute, array $downloadParams = []): \Symfony\Component\HttpFoundation\Response|\Illuminate\Http\RedirectResponse
    {
        if (! $this->diskBerkas($path)->exists($path)) {
            return back()->with('error', 'File tidak ditemukan di server.');
        }

        $mimeType = null;

        try {
            $mimeType = $this->diskBerkas($path)->mimeType($path) ?: null;
        } catch (\Throwable $e) {
            $mimeType = null;
        }

        if (! $mimeType) {
            $mimeType = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                'pdf' => 'application/pdf',
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                default => null,
            };
        }

        // DOCX ditampilkan sebagai dokumen asli (16 Des 2026):
        // dikonversi ke PDF lalu inline; bila LibreOffice tidak
        // ada di server, cadangan pratinjau teks HTML sederhana.
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'docx') {
            $pdfAsli = \App\Support\DocxPdfPreview::pdfPath($this->diskBerkas($path)->path($path));
            if ($pdfAsli !== null) {
                $safeName = str_replace(['"', "\r", "\n"], '', $displayName);

                return response()->file($pdfAsli, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$safeName.'.pdf"',
                ]);
            }

            $isiHtml = \App\Support\DocxPreview::keHtml($this->diskBerkas($path)->path($path));

            return response()
                ->view('admin.template.preview-docx', [
                    'template' => (object) ['nama_template' => $displayName],
                    'isiHtml' => $isiHtml ?? '<p>Isi dokumen ini belum bisa ditampilkan sebagai pratinjau. Silakan unduh berkas aslinya untuk membacanya.</p>',
                ])
                ->header('Content-Disposition', 'inline');
        }

        if ($mimeType && in_array($mimeType, self::PREVIEWABLE_MIME_TYPES, true)) {
            $safeName = str_replace(['"', "\r", "\n"], '', $displayName);

            return $this->diskBerkas($path)->response($path, $displayName, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            ]);
        }

        return redirect()->route($downloadRoute, $downloadParams)
            ->with('success', 'Preview tidak tersedia untuk tipe file ini. File diunduh sebagai gantinya.');
    }
}
