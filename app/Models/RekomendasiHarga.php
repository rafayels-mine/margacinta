<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekomendasiHarga extends Model
{
    use HasFactory;

    protected $table = 'rekomendasi_harga';

    protected $primaryKey = 'id_rekomendasi';

    protected $fillable = [
        'id_hpp',
        'id_produk',
        'harga_rekomendasi',
        'margin_target',
        'dasar_perhitungan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga_rekomendasi' => 'decimal:2',
            'margin_target' => 'decimal:2',
        ];
    }

    /**
     * Rekomendasi harga berdasarkan satu perhitungan HPP.
     */
    public function hpp(): BelongsTo
    {
        return $this->belongsTo(Hpp::class, 'id_hpp', 'id_hpp');
    }

    /**
     * Rekomendasi harga untuk satu produk.
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }

    /**
     * Scope: rekomendasi yang masih menunggu keputusan pengguna.
     */
    public function scopeMenunggu($query)
    {
        return $query->where('status', 'menunggu');
    }

    /**
     * Scope: rekomendasi yang diterima pengguna.
     */
    public function scopeDiterima($query)
    {
        return $query->where('status', 'diterima');
    }

    /**
     * Scope: rekomendasi yang ditolak pengguna.
     */
    public function scopeDitolak($query)
    {
        return $query->where('status', 'ditolak');
    }
}
