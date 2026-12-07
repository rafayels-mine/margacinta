<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PencatatanBiaya extends Model
{
    use HasFactory;

    protected $table = 'pencatatan_biaya';

    protected $primaryKey = 'id_pencatatan_biaya';

    protected $fillable = [
        'id_user',
        'id_overhead',
        'tanggal',
        'jumlah',
        'sumber',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'jumlah' => 'decimal:2',
        ];
    }

    /**
     * Pencatatan biaya dibuat oleh satu pengguna.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Pencatatan biaya merujuk satu jenis overhead.
     */
    public function biayaOverhead(): BelongsTo
    {
        return $this->belongsTo(BiayaOverhead::class, 'id_overhead', 'id_overhead');
    }

    /**
     * Scope: pencatatan pada rentang tanggal tertentu.
     */
    public function scopePeriode($query, string $mulai, string $sampai)
    {
        return $query->whereBetween('tanggal', [$mulai, $sampai]);
    }

    /**
     * Scope: pencatatan berdasarkan sumber input (ikon/suara/manual).
     */
    public function scopeSumber($query, string $sumber)
    {
        return $query->where('sumber', $sumber);
    }
}
