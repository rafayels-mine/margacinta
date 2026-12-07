<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bom extends Model
{
    use HasFactory;

    protected $table = 'bom';

    protected $primaryKey = 'id_bom';

    protected $fillable = [
        'id_produk',
        'versi',
        'is_active',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * BOM milik satu produk.
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }

    /**
     * Satu BOM terdiri dari banyak komponen bahan.
     */
    public function bomDetail(): HasMany
    {
        return $this->hasMany(BomDetail::class, 'id_bom', 'id_bom');
    }

    /**
     * Scope: BOM yang sedang aktif.
     */
    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }
}
