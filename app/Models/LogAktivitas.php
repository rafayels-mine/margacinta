<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAktivitas extends Model
{
    use HasFactory;

    protected $table = 'log_aktivitas';

    protected $primaryKey = 'id_log';

    protected $fillable = [
        'id_user',
        'aktivitas',
        'model',
        'model_id',
        'perubahan',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'perubahan' => 'array',
        ];
    }

    /**
     * Log aktivitas dilakukan oleh satu pengguna.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Scope: aktivitas pada tanggal tertentu.
     */
    public function scopeHariIni($query)
    {
        return $query->whereDate('created_at', today());
    }

    /**
     * Scope: aktivitas berdasarkan nama model.
     */
    public function scopeUntukModel($query, string $model)
    {
        return $query->where('model', $model);
    }
}
