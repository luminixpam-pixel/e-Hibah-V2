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
        $settings = Setting::orderBy('key')->get();
        $batasPenelitian = Setting::batasRabNilai('penelitian');
        $batasPkm = Setting::batasRabNilai('pkm');

        return view('admin.settings.index', compact('settings', 'batasPenelitian', 'batasPkm'));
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
