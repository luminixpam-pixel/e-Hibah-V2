<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    public static function keamanan(string $kejadian, ?User $pelaku = null): void
    {
        $request = request();
        $pelaku ??= $request->user();
        $data = [
            'user_id' => $pelaku?->id,
            'activity' => 'Keamanan - '.$kejadian,
            'ip_address' => $request->ip(),
        ];

        if (! $pelaku) {
            \Illuminate\Support\Facades\Log::notice('Keamanan', $data + ['username' => $request->input('username')]);

            return;
        }

        try {
            self::create($data);
        } catch (\Throwable) {
            \Illuminate\Support\Facades\Log::warning('Audit tidak tersimpan', $data);
        }
    }

    protected $fillable = [
        'user_id',
        'activity',
        'ip_address',
        'user_agent',
    ];

    /**
     * Relasi ke model User
     */
    public function user()
    {
        // Pastikan kolom di tabel activity_logs adalah user_id
        return $this->belongsTo(User::class, 'user_id');
    }
}
