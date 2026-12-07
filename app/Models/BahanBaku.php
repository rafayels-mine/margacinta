<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BahanBaku extends Model
{
    use HasFactory;

    protected $table = 'bahan_baku';

    protected $primaryKey = 'id_bahan';

    protected $fillable = [
        'nama_bahan',
        'satuan',
        'harga_beli',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'decimal:2',
            'stok' => 'decimal:2',
        ];
    }

    /**
     * Satu bahan baku dipakai dalam banyak komponen BOM.
     */
    public function bomDetail(): HasMany
    {
        return $this->hasMany(BomDetail::class, 'id_bahan', 'id_bahan');
    }

    /**
     * Satu bahan baku dapat muncul dalam banyak detail pembelian.
     */
    public function detailPembelian(): HasMany
    {
        return $this->hasMany(DetailPembelian::class, 'id_bahan', 'id_bahan');
    }

    /**
     * Scope: bahan baku dengan satuan tertentu.
     */
    public function scopeSatuan($query, string $satuan)
    {
        return $query->where('satuan', $satuan);
    }

    /**
     * Scope: pencarian berdasarkan nama.
     */
    public function scopeCari($query, ?string $cari)
    {
        return $query->when($cari, fn ($q) => $q->where('nama_bahan', 'like', "%{$cari}%"));
    }
}
