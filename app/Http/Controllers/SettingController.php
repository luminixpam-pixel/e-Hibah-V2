<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    /**
     * Daftar semua setelan admin + form tambah + form batas RAB.
     */
    public function index()
    {
        // Setelan yang sudah punya form ramah di halaman ini
        // (batas RAB + komponen kustom) tidak ditampilkan lagi
        // sebagai baris key-value mentah — admin mengeditnya lewat
        // form berlabel, bukan JSON (15 Des 2026).
        $settings = Setting::orderBy('key')
            ->whereNotIn('key', [
                Setting::RAB_BATAS_PENELITIAN_KEY,
                Setting::RAB_BATAS_PKM_KEY,
                Setting::RAB_KOMPONEN_KUSTOM_KEY,
                Setting::RAB_KOMPONEN_DAFTAR_KEY,
                Setting::RAB_KELOMPOK_PENELITIAN_KEY,
                Setting::RAB_KELOMPOK_PKM_KEY,
            ])
            ->get();
        $batasPenelitian = Setting::batasRabNilai('penelitian');
        $batasPkm = Setting::batasRabNilai('pkm');
        $daftarKomponen = Setting::daftarKomponenRab();
        $kelompokPenelitian = Setting::kelompokRabNilai('penelitian');
        $kelompokPkm = Setting::kelompokRabNilai('pkm');
        $labelKelompokPenelitian = collect(Setting::batasRabDefault('penelitian')['aturan'])
            ->pluck('label', 'bucket')->all();
        $labelKelompokPkm = collect(Setting::batasRabDefault('pkm')['aturan'])
            ->pluck('label', 'bucket')->all();

        return view('admin.settings.index', compact(
            'settings', 'batasPenelitian', 'batasPkm', 'daftarKomponen',
            'kelompokPenelitian', 'kelompokPkm',
            'labelKelompokPenelitian', 'labelKelompokPkm'
        ));
    }

    /**
     * Kembalikan batas RAB ke nilai panduan: hapus kedua key
     * tersimpan; batasRab() otomatis memakai nilai bawaan.
     */
    public function resetBatasRab()
    {
        Setting::whereIn('key', [
            Setting::RAB_BATAS_PENELITIAN_KEY,
            Setting::RAB_BATAS_PKM_KEY,
        ])->delete();

        return back()->with('success', 'Batas persentase RAB dikembalikan ke nilai panduan.');
    }

    /**
     * Simpan pengelompokan komponen RAB per track: komponen mana
     * masuk kelompok mana, sepenuhnya pilihan admin (20 Des 2026).
     * Nama komponen dikirim sebagai field tersembunyi sejajar
     * pilihan kelompoknya supaya nama ber-spasi tetap utuh.
     */
    public function updateKelompokRab(Request $request)
    {
        $bucketPenelitian = array_column(Setting::batasRabDefault('penelitian')['aturan'], 'bucket');
        $bucketPkm = array_column(Setting::batasRabDefault('pkm')['aturan'], 'bucket');

        $validated = $request->validate([
            'penelitian_nama' => ['required', 'array', 'min:1'],
            'penelitian_nama.*' => ['required', 'string', 'max:100'],
            'penelitian_kelompok' => ['required', 'array'],
            'penelitian_kelompok.*' => ['required', Rule::in($bucketPenelitian)],
            'pkm_nama' => ['required', 'array', 'min:1'],
            'pkm_nama.*' => ['required', 'string', 'max:100'],
            'pkm_kelompok' => ['required', 'array'],
            'pkm_kelompok.*' => ['required', Rule::in($bucketPkm)],
        ], PesanValidasi::pesan([
            'penelitian_nama' => 'Komponen RAB Penelitian',
            'penelitian_kelompok' => 'Kelompok komponen Penelitian',
            'pkm_nama' => 'Komponen RAB PkM',
            'pkm_kelompok' => 'Kelompok komponen PkM',
        ]));

        foreach (['penelitian' => Setting::RAB_KELOMPOK_PENELITIAN_KEY, 'pkm' => Setting::RAB_KELOMPOK_PKM_KEY] as $track => $key) {
            $peta = [];
            foreach ($validated[$track.'_nama'] as $i => $nama) {
                $nama = trim($nama);
                if ($nama !== '' && isset($validated[$track.'_kelompok'][$i])) {
                    $peta[$nama] = $validated[$track.'_kelompok'][$i];
                }
            }
            Setting::updateOrCreate(['key' => $key], ['value' => json_encode($peta)]);
        }

        return back()->with('success', 'Pengelompokan komponen RAB berhasil diperbarui.');
    }

    /**
     * Kembalikan pengelompokan komponen ke pemetaan bawaan.
     */
    public function resetKelompokRab()
    {
        Setting::whereIn('key', [
            Setting::RAB_KELOMPOK_PENELITIAN_KEY,
            Setting::RAB_KELOMPOK_PKM_KEY,
        ])->delete();

        return back()->with('success', 'Pengelompokan komponen RAB dikembalikan ke bawaan.');
    }

    /**
     * Simpan komponen RAB kustom dari form ramah: satu nama per
     * baris. Disimpan tetap sebagai JSON array string pada key
     * rab_komponen_kustom — format penyimpanan tidak berubah,
     * hanya cara mengisinya yang tidak lagi JSON mentah.
     */
    public function updateKomponenKustom(Request $request)
    {
        $validated = $request->validate([
            'komponen' => ['nullable', 'string', 'max:2000'],
        ], PesanValidasi::pesan([
            'komponen' => 'Daftar komponen kustom',
        ]));

        $nama = collect(preg_split('/\r\n|\r|\n/', $validated['komponen'] ?? ''))
            ->map(fn ($baris) => trim($baris))
            ->filter(fn ($baris) => $baris !== '')
            ->unique()
            ->values();

        if ($nama->contains(fn ($n) => mb_strlen($n) > 100)) {
            return back()->withErrors([
                'komponen' => 'Nama komponen maksimal 100 karakter per baris.',
            ])->withInput();
        }

        Setting::updateOrCreate(
            ['key' => Setting::RAB_KOMPONEN_KUSTOM_KEY],
            ['value' => json_encode($nama->all())]
        );

        return back()->with('success', 'Komponen RAB kustom berhasil diperbarui.');
    }

    /**
     * Simpan batas persentase RAB per track (Batch 2, C2). Kedua
     * track wajib dikirim lengkap; tiap batas harus bilangan bulat
     * 0–100. Validasi gagal berarti tidak ada yang tersimpan.
     * Disimpan sebagai JSON per track (key rab_batas_penelitian /
     * rab_batas_pkm); pemetaan komponen ke bucket tidak berubah.
     */
    public function updateBatasRab(Request $request)
    {
        $labels = [
            'penelitian.honor' => 'Batas Honorarium (Penelitian)',
            'penelitian.penelitian' => 'Batas Penelitian',
            'penelitian.perjalanan' => 'Batas Perjalanan Dinas (Penelitian)',
            'penelitian.luaran' => 'Batas Luaran',
            'pkm.honor' => 'Batas Honorarium dan Upah/Jasa (PkM)',
            'pkm.honor_sub' => 'Batas Honorarium saja (PkM)',
            'pkm.teknologi' => 'Batas minimal Teknologi dan Intervensi (PkM)',
            'pkm.pelatihan' => 'Batas Pelatihan dan Pemberdayaan (PkM)',
            'pkm.perjalanan' => 'Batas Perjalanan Dinas (PkM)',
            'pkm.lainnya' => 'Batas Biaya Lainnya (PkM)',
        ];

        $rules = [];
        $messages = [];

        foreach ($labels as $field => $label) {
            $rules[$field] = ['required', 'integer', 'min:0', 'max:100'];
            $messages["{$field}.required"] = "{$label} wajib diisi.";
            $messages["{$field}.integer"] = "{$label} harus berupa bilangan bulat.";
            $messages["{$field}.min"] = "{$label} tidak boleh kurang dari 0.";
            $messages["{$field}.max"] = "{$label} tidak boleh lebih dari 100.";
        }

        $validated = $request->validate($rules, $messages);

        Setting::updateOrCreate(
            ['key' => Setting::RAB_BATAS_PENELITIAN_KEY],
            ['value' => json_encode($validated['penelitian'])]
        );
        Setting::updateOrCreate(
            ['key' => Setting::RAB_BATAS_PKM_KEY],
            ['value' => json_encode($validated['pkm'])]
        );

        return back()->with('success', 'Batas persentase RAB berhasil diperbarui.');
    }

    /**
     * Simpan DAFTAR LENGKAP komponen RAB dari form ramah: satu
     * nama per baris, semua nama bisa diubah/dihapus/ditambah
     * (permintaan LPPM, 15 Des 2026). Disimpan sebagai JSON
     * array string pada key rab_komponen_daftar.
     */
    public function updateKomponenDaftar(Request $request)
    {
        $validated = $request->validate([
            'komponen' => ['required', 'array', 'min:1'],
            'komponen.*' => ['nullable', 'string', 'max:100'],
        ], PesanValidasi::pesan([
            'komponen' => 'Daftar komponen RAB',
        ]));

        $nama = collect($validated['komponen'])
            ->map(fn ($baris) => trim((string) $baris))
            ->filter(fn ($baris) => $baris !== '')
            ->unique()
            ->values();

        if ($nama->isEmpty()) {
            return back()->withErrors([
                'komponen' => 'Daftar komponen tidak boleh kosong — minimal satu nama komponen.',
            ])->withInput();
        }

        if ($nama->contains(fn ($n) => mb_strlen($n) > 100)) {
            return back()->withErrors([
                'komponen' => 'Nama komponen maksimal 100 karakter per baris.',
            ])->withInput();
        }

        Setting::updateOrCreate(
            ['key' => Setting::RAB_KOMPONEN_DAFTAR_KEY],
            ['value' => json_encode($nama->all())]
        );

        return back()->with('success', 'Daftar komponen RAB berhasil diperbarui.');
    }

    /**
     * Kembalikan daftar komponen RAB ke daftar awal (bawaan +
     * kustom lama): hapus key daftar lengkap tersimpan.
     */
    public function resetKomponenDaftar()
    {
        Setting::where('key', Setting::RAB_KOMPONEN_DAFTAR_KEY)->delete();

        return back()->with('success', 'Daftar komponen RAB dikembalikan ke daftar awal.');
    }

    /**
     * Simpan setelan baru. Key wajib snake_case dan unik.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:settings,key'],
            'value' => ['nullable', 'string'],
        ], array_merge(PesanValidasi::pesan([
            'key' => 'Key setelan',
            'value' => 'Nilai setelan',
        ]), [
            'key.regex' => 'Key setelan harus snake_case (huruf kecil, diawali huruf, boleh angka dan underscore).',
        ]));

        Setting::create($validated);

        return back()->with('success', 'Setelan berhasil ditambahkan.');
    }

    /**
     * Ubah setelan yang sudah ada. Key tetap wajib snake_case;
     * keunikan dicek dengan mengabaikan baris ini sendiri.
     */
    public function update(Request $request, $id)
    {
        $setting = Setting::findOrFail($id);

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('settings', 'key')->ignore($setting->id)],
            'value' => ['nullable', 'string'],
        ], array_merge(PesanValidasi::pesan([
            'key' => 'Key setelan',
            'value' => 'Nilai setelan',
        ]), [
            'key.regex' => 'Key setelan harus snake_case (huruf kecil, diawali huruf, boleh angka dan underscore).',
        ]));

        $setting->update($validated);

        return back()->with('success', 'Setelan berhasil diperbarui.');
    }

    /**
     * Hapus setelan.
     */
    public function destroy($id)
    {
        Setting::findOrFail($id)->delete();

        return back()->with('success', 'Setelan berhasil dihapus.');
    }
}
