<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\Skema;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Master data skema hibah (Fase 6, story 15).
 *
 * Pola mengikuti AdminDocumentController / LogbookController: controller
 * flat, validasi di trust boundary, redirect + flash message.
 *
 * Otorisasi ditangani route (middleware role:admin,lppm) — controller
 * ini tidak membandingkan role sendiri.
 *
 * Catatan: menghapus skema yang masih dipakai proposal DITOLAK
 * (lihat destroy()) — FK proposals.skema_id memang nullOnDelete,
 * tetapi membiarkan skema_id menjadi null diam-diam akan merusak
 * jejak audit proposal (skema, plafon, dan kuota yang dipakai saat
 * pengajuan jadi tidak terlacak).
 */
class SkemaController extends Controller
{
    /**
     * Daftar semua skema, urut kategori lalu bidang.
     */
    public function index()
    {
        $skemas = Skema::orderBy('kategori')->orderBy('bidang')->get();

        return view('admin.skema.index', compact('skemas'));
    }

    /**
     * Form tambah skema.
     */
    public function create()
    {
        return view('admin.skema.create');
    }

    /**
     * Aturan validasi simpan/ubah skema. Pasangan (kategori, bidang)
     * unik — satu kategori boleh punya dua bidang (Kesehatan/
     * Humaniora), tetapi pasangan yang sama tidak boleh duplikat.
     * Khusus tidak punya bidang. PkM (Tier 2, Tugas C) juga tidak
     * punya bidang; kuncinya (kategori, jalur) — jalur wajib untuk
     * PkM dan dilarang untuk kategori lain.
     *
     * @return array<string, mixed>
     */
    private function aturanValidasi(Request $request, ?Skema $skema = null): array
    {
        $kategori = $request->input('kategori');
        $isPkm = $kategori === 'PkM';

        $unik = Rule::unique('skemas', 'kategori');

        if ($isPkm) {
            $unik = $unik->where(fn ($q) => $q->where('jalur', $request->input('jalur'))->whereNull('bidang'));
        } else {
            $unik = $unik->where(fn ($q) => $request->filled('bidang') ? $q->where('bidang', $request->bidang) : $q->whereNull('bidang'));
        }

        if ($skema) {
            $unik = $unik->ignore($skema->id);
        }

        return [
            'kategori' => ['required', 'in:Pembinaan,Kompetisi,Khusus,PkM', $unik],
            'bidang' => ['nullable', 'in:Kesehatan,Humaniora', Rule::prohibitedIf(in_array($kategori, ['Khusus', 'PkM'], true))],
            'jalur' => ['nullable', 'string', Rule::in(Skema::JALURS), Rule::requiredIf($isPkm), Rule::prohibitedIf(! $isPkm)],
            'plafon' => 'required|numeric|min:0',
            'kuota' => 'required|integer|min:0',
            // Maks ukuran tim (Batch 2, C3): boleh dikosongkan (= null)
            // supaya pakai aturan baku kategori (Kompetisi 3, Khusus 1,
            // lainnya tanpa batas) via Skema::maksUkuranTim().
            'maks_tim' => 'nullable|integer|min:1',
            'komposisi_tim' => 'nullable|string|max:1000',
            'deskripsi' => 'nullable|string',
            // Persyaratan diedit per point di form admin (3 Des 2026):
            // form mengirim `syarat_blok` (array blok teks) yang
            // digabung menjadi `syarat` di store()/update(). `syarat`
            // tetap diterima sebagai fallback (mis. pengiriman langsung
            // tanpa blok) supaya perilaku lama tidak berubah.
            'syarat' => 'nullable|string',
            'syarat_blok' => 'nullable|array|max:20',
            'syarat_blok.*' => 'nullable|string|max:2000',
        ];
    }

    /**
     * Bangun nilai `syarat` dari data tervalidasi: bila form mengirim
     * blok per point, gabung blok-blok itu; bila tidak, pakai
     * `syarat` apa adanya. Kunci `syarat_blok` dibuang supaya tidak
     * ikut ke mass assignment.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function syaratDariValidated(Request $request, array $validated): array
    {
        if ($request->has('syarat_blok')) {
            $validated['syarat'] = Skema::gabungBlokSyarat($validated['syarat_blok'] ?? []);
        }

        unset($validated['syarat_blok']);

        return $validated;
    }

    /**
     * Simpan skema baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->aturanValidasi($request), PesanValidasi::pesan([
            'kategori' => 'Kategori',
            'bidang' => 'Bidang',
            'jalur' => 'Jalur',
            'plafon' => 'Plafon',
            'kuota' => 'Kuota',
            'maks_tim' => 'Maks Tim',
            'komposisi_tim' => 'Komposisi Tim',
            'deskripsi' => 'Deskripsi',
            'syarat' => 'Syarat',
            'syarat_blok' => 'Bagian persyaratan',
            'syarat_blok.*' => 'Bagian persyaratan',
        ]));

        Skema::create($this->syaratDariValidated($request, $validated));

        return redirect()->route('admin.skema.index')->with('success', 'Skema berhasil ditambahkan.');
    }

    /**
     * Form ubah skema.
     */
    public function edit(Skema $skema)
    {
        return view('admin.skema.edit', compact('skema'));
    }

    /**
     * Simpan perubahan skema. Unique pasangan (kategori, bidang) —
     * atau (kategori, jalur) untuk PkM — mengabaikan diri sendiri,
     * jadi menyimpan tanpa mengubah pasangan tidak kena error duplikat.
     */
    public function update(Request $request, Skema $skema)
    {
        $validated = $request->validate($this->aturanValidasi($request, $skema), PesanValidasi::pesan([
            'kategori' => 'Kategori',
            'bidang' => 'Bidang',
            'jalur' => 'Jalur',
            'plafon' => 'Plafon',
            'kuota' => 'Kuota',
            'maks_tim' => 'Maks Tim',
            'komposisi_tim' => 'Komposisi Tim',
            'deskripsi' => 'Deskripsi',
            'syarat' => 'Syarat',
            'syarat_blok' => 'Bagian persyaratan',
            'syarat_blok.*' => 'Bagian persyaratan',
        ]));

        $skema->update($this->syaratDariValidated($request, $validated));

        return redirect()->route('admin.skema.index')->with('success', 'Skema berhasil diperbarui.');
    }

    /**
     * Hapus skema. DITOLAK bila masih dipakai proposal — skema yang
     * dipakai tidak boleh hilang diam-diam (skema_id proposal terkait
     * akan menjadi null via FK nullOnDelete dan jejak skema/plafon
     * pengajuan rusak). Hapus atau pindahkan dulu proposal terkait,
     * baru hapus skemanya.
     */
    public function destroy(Skema $skema)
    {
        $jumlahProposal = $skema->proposals()->count();

        if ($jumlahProposal > 0) {
            return redirect()->route('admin.skema.index')
                ->with('error', "Skema {$skema->label()} tidak dapat dihapus karena masih dipakai oleh {$jumlahProposal} proposal.");
        }

        $skema->delete();

        return redirect()->route('admin.skema.index')->with('success', 'Skema berhasil dihapus.');
    }
}
