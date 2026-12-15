<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Jadwal kegiatan hibah yang ditampilkan di kalender & timeline.
 * Diisi awal dari templat lama oleh migrasi, lalu diedit admin
 * lewat halaman Edit Jadwal Kegiatan. Penerimaan Proposal tidak
 * disimpan di sini (tanggalnya dari periode hibah).
 */
class JadwalKegiatan extends Model
{
    protected $fillable = [
        'judul',
        'tanggal_mulai',
        'tanggal_selesai',
        'warna',
        'urutan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'urutan' => 'integer',
    ];
}
