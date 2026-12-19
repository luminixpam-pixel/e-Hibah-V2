<?php

namespace App\Http\Controllers;

use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TemplateController extends Controller
{
    /**
     * Jenis template yang dikenal aplikasi (dipakai view laporan dan
     * AppServiceProvider). Jenis lain tidak boleh dibuat lewat unggahan.
     * Sejak revisi template proposal (8 Des 2026): tambah proposal
     * penelitian dan proposal PkM agar keduanya bisa diunggah admin
     * lewat /admin/template. Sejak pemisahan template laporan
     * kemajuan per kategori (8 Des 2026): tambah laporan kemajuan
     * penelitian dan laporan kemajuan PkM; jenis generik
     * 'laporan_kemajuan' TETAP dipertahankan sebagai fallback bila
     * template kategori belum diunggah (baris lama tetap valid).
     */
    private const JENIS_TEMPLATE = ['laporan_kemajuan', 'laporan_akhir', 'proposal_penelitian', 'proposal_pkm', 'laporan_kemajuan_penelitian', 'laporan_kemajuan_pkm', 'laporan_akhir_penelitian', 'laporan_akhir_pkm'];

    /**
     * Label tampil untuk tiap jenis template (dipakai blade kelola
     * template; kunci harus sama dengan JENIS_TEMPLATE).
     */
    public const LABEL_JENIS_TEMPLATE = [
        'laporan_kemajuan' => 'Laporan Kemajuan',
        'laporan_akhir' => 'Laporan Akhir',
        'proposal_penelitian' => 'Proposal Penelitian',
        'proposal_pkm' => 'Proposal PkM',
        'laporan_kemajuan_penelitian' => 'Laporan Kemajuan Penelitian',
        'laporan_kemajuan_pkm' => 'Laporan Kemajuan PkM',
        'laporan_akhir_penelitian' => 'Laporan Akhir Penelitian',
        'laporan_akhir_pkm' => 'Laporan Akhir PkM',
    ];

    /**
     * Kelola template hanya boleh dilakukan admin. Route sudah di dalam
     * grup middleware role:admin, tapi controller tetap memeriksa
     * sendiri (defense in depth).
     */
    private function ensureAdmin(): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Hanya admin yang boleh mengelola template.');
        }
    }

    /**
     * Halaman kelola template (temuan B3 uji manual #22 Fase B):
     * sebelumnya tidak ada route GET, method index, blade, maupun
     * entri sidebar untuk halaman ini — GET /admin/template/upload
     * 405 dan GET /admin/template 404 — padahal dokumen uji Bagian 3
     * mengasumsikan admin bisa membuka halaman template untuk
     * unggah/preview/unduh/hapus.
     */
    public function index()
    {
        $this->ensureAdmin();

        $templates = Template::orderBy('jenis')->get();

        return view('admin.template.index', compact('templates'));
    }

    /**
     * Menyimpan atau memperbarui template (Khusus Admin)
     */
    public function store(Request $request)
    {
        $this->ensureAdmin();

        // 1. Validasi Input
        $request->validate([
            'file_template' => 'required|mimes:docx,doc,pdf,xlsx|max:5120', // Maks 5MB
            'jenis' => 'required|string|in:'.implode(',', self::JENIS_TEMPLATE),
        ]);

        try {
            if ($request->hasFile('file_template')) {
                $file = $request->file('file_template');
                $jenis = $request->jenis;

                // 2. Cari data lama untuk dihapus filenya (agar tidak memenuhi storage)
                $oldTemplate = Template::where('jenis', $jenis)->first();
                if ($oldTemplate && Storage::disk('public')->exists($oldTemplate->file_path)) {
                    Storage::disk('public')->delete($oldTemplate->file_path);
                }

                // 3. Simpan file baru ke folder 'templates' di public storage.
                // Nama asli dari client dibersihkan dulu: basename()
                // membuang komponen direktori ('../') dan karakter
                // selain huruf/angka/titik/dash/underscore dihapus,
                // supaya nama file tidak bisa dipakai untuk traversal.
                $originalName = basename($file->getClientOriginalName());
                $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $originalName);
                $safeName = $safeName !== '' ? $safeName : 'template';
                $fileName = time().'_'.$safeName;
                $path = $file->storeAs('templates', $fileName, 'public');

                // 4. Update Database
                Template::updateOrCreate(
                    ['jenis' => $jenis],
                    [
                        'nama_template' => $safeName,
                        'file_path' => $path,
                    ]
                );

                return back()->with('success', 'Template '.str_replace('_', ' ', $jenis).' berhasil diperbarui!');
            }
        } catch (\Exception $e) {
            return back()->with('error', $this->pesanGangguan($e, 'Gagal mengunggah template.'));
        }
    }

    /**
     * Menghapus template (Opsional untuk Admin)
     */
    public function destroy($id)
    {
        $this->ensureAdmin();

        $template = Template::findOrFail($id);

        if (Storage::disk('public')->exists($template->file_path)) {
            Storage::disk('public')->delete($template->file_path);
        }

        $template->delete();

        return back()->with('success', 'Template berhasil dihapus.');
    }

    /**
     * Mengunduh template (menggantikan link asset('storage/...')
     * langsung di view — lewat controller agar file dicek dulu).
     */
    /**
     * Editor isi template (16 Des 2026): admin mengubah isi template
     * langsung di sistem. Isi awal diambil dari isi_html tersimpan,
     * atau dari berkas .docx yang ada bila belum pernah diedit.
     */
    public function editIsi($id)
    {
        $this->ensureAdmin();
        $template = Template::findOrFail($id);

        $isiHtml = $template->isi_html;
        if (! $isiHtml && $template->file_path
            && strtolower(pathinfo($template->file_path, PATHINFO_EXTENSION)) === 'docx'
            && Storage::disk('public')->exists($template->file_path)) {
            $isiHtml = \App\Support\DocxPreview::keHtml(
                Storage::disk('public')->path($template->file_path)
            );
        }

        return view('admin.template.edit', [
            'template' => $template,
            'labelJenis' => self::LABEL_JENIS_TEMPLATE[$template->jenis] ?? $template->jenis,
            'isiHtml' => $isiHtml ?: '<p>Tuliskan isi template di sini.</p>',
        ]);
    }

    public function updateIsi(Request $request, $id)
    {
        $this->ensureAdmin();
        $template = Template::findOrFail($id);

        $request->validate(['isi_html' => 'required|string']);

        $template->update(['isi_html' => $request->isi_html]);

        return redirect()->route('admin.template.index')
            ->with('success', 'Isi template berhasil diperbarui.');
    }

    public function download($id)
    {
        $template = Template::findOrFail($id);

        // Isi hasil edit admin di sistem didahulukan: unduhan
        // dibuatkan berkas .docx dari isinya.
        if ($template->isi_html) {
            $docx = \App\Support\HtmlKeDocx::buat($template->isi_html);
            if ($docx !== null) {
                $nama = pathinfo($template->nama_template, PATHINFO_FILENAME).'.docx';

                return response($docx, 200, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'Content-Disposition' => 'attachment; filename="'.$nama.'"',
                ]);
            }
        }

        if (! $template->file_path || ! Storage::disk('public')->exists($template->file_path)) {
            return back()->with('error', 'File tidak ditemukan di server.');
        }

        return Storage::disk('public')->download($template->file_path, $template->nama_template);
    }

    /**
     * Preview template: inline bila PDF/gambar; halaman pesan bila
     * tipenya tidak bisa di-preview browser (DOCX/DOC/XLSX, 8 Des
     * 2026) — sebelumnya previewStoredFile mengarahkan ke download
     * sehingga tab preview yang dibuka hanya tampil kosong dan
     * pesannya tidak pernah terlihat. Penentu memakai ekstensi,
     * sama seperti data-previewable di Blade.
     */
    public function preview($id)
    {
        $template = Template::findOrFail($id);

        if ($template->isi_html) {
            return response()
                ->view('admin.template.preview-docx', [
                    'template' => $template,
                    'isiHtml' => $template->isi_html,
                ])
                ->header('Content-Disposition', 'inline');
        }

        if (! $template->file_path || ! Storage::disk('public')->exists($template->file_path)) {
            return back()->with('error', 'File tidak ditemukan di server.');
        }

        $ekstensi = strtolower(pathinfo($template->file_path, PATHINFO_EXTENSION));

        // DOCX ditampilkan sebagai dokumen asli (16 Des 2026):
        // dikonversi ke PDF lalu inline; cadangan teks HTML bila
        // LibreOffice tidak terpasang di server.
        if ($ekstensi === 'docx') {
            $pdfAsli = \App\Support\DocxPdfPreview::pdfPath(
                Storage::disk('public')->path($template->file_path)
            );
            if ($pdfAsli !== null) {
                return response()->file($pdfAsli, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'
                        .str_replace(['"', "\r", "\n"], '', $template->nama_template).'.pdf"',
                ]);
            }

            $isiHtml = \App\Support\DocxPreview::keHtml(
                Storage::disk('public')->path($template->file_path)
            );
            if ($isiHtml !== null) {
                return response()
                    ->view('admin.template.preview-docx', [
                        'template' => $template,
                        'isiHtml' => $isiHtml,
                    ])
                    ->header('Content-Disposition', 'inline');
            }
        }

        if (! in_array($ekstensi, ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            return response()->view('admin.template.preview-tidak-tersedia', [
                'template' => $template,
                'ekstensi' => $ekstensi,
            ]);
        }

        return $this->previewStoredFile(
            $template->file_path,
            $template->nama_template,
            'template.download',
            ['id' => $id]
        );
    }
}
