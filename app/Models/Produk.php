<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    use HasFactory;

    protected $table = 'produk';

    protected $primaryKey = 'id_produk';

    /** Kategori produk yang tersedia. */
    public const KATEGORI = ['Makanan', 'Minuman'];

    protected $fillable = [
        'nama_produk',
        'kategori',
        'gambar',
        'harga_jual',
        'stok',
        'is_active',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'decimal:2',
            'stok' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * URL gambar produk: tautan penuh dipakai apa adanya, selain itu berkas di disk `public`.
     */
    protected function gambarUrl(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::get(function () {
            if (! $this->gambar) {
                return null;
            }

            return str_starts_with($this->gambar, 'http') ? $this->gambar : asset('storage/'.ltrim($this->gambar, '/'));
        });
    }

    /**
     * Satu produk dapat memiliki beberapa versi BOM.
     */
    public function bom(): HasMany
    {
        return $this->hasMany(Bom::class, 'id_produk', 'id_produk');
    }

    /**
     * Satu produk dapat memiliki banyak catatan HPP.
     */
    public function hpp(): HasMany
    {
        return $this->hasMany(Hpp::class, 'id_produk', 'id_produk');
    }

    /**
     * Satu produk dapat muncul dalam banyak detail penjualan.
     */
    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'id_produk', 'id_produk');
    }

    /**
     * Satu produk dapat memiliki banyak rekomendasi harga.
     */
    public function rekomendasiHarga(): HasMany
    {
        return $this->hasMany(RekomendasiHarga::class, 'id_produk', 'id_produk');
    }

    /**
     * Scope: produk dengan harga jual yang sudah ditetapkan.
     */
    public function scopePunyaHarga($query)
    {
        return $query->whereNotNull('harga_jual');
    }

    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: pencarian berdasarkan nama atau kategori produk.
     */
    public function scopeCari($query, ?string $cari)
    {
        return $query->when($cari, fn ($q) => $q->where(fn ($w) => $w
            ->where('nama_produk', 'like', "%{$cari}%")
            ->orWhere('kategori', 'like', "%{$cari}%")));
    }
}
