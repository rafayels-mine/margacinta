<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hpp extends Model
{
    use HasFactory;

    protected $table = 'hpp';

    protected $primaryKey = 'id_hpp';

    protected $fillable = [
        'id_produk',
        'id_user',
        'tanggal',
        'jumlah_hasil',
        'total_bahan',
        'total_tenaga_kerja',
        'total_overhead',
        'total_biaya_produksi',
        'hpp_per_unit',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_hasil' => 'decimal:2',
            'total_bahan' => 'decimal:2',
            'total_tenaga_kerja' => 'decimal:2',
            'total_overhead' => 'decimal:2',
            'total_biaya_produksi' => 'decimal:2',
            'hpp_per_unit' => 'decimal:2',
        ];
    }

    /**
     * HPP dihitung untuk satu produk.
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }

    /**
     * HPP dihitung oleh satu pengguna.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Satu perhitungan HPP memiliki banyak catatan alokasi biaya.
     */
    public function alokasiBiaya(): HasMany
    {
        return $this->hasMany(AlokasiBiaya::class, 'id_hpp', 'id_hpp');
    }

    /**
     * Satu HPP menjadi dasar banyak rekomendasi harga.
     */
    public function rekomendasiHarga(): HasMany
    {
        return $this->hasMany(RekomendasiHarga::class, 'id_hpp', 'id_hpp');
    }

    /**
     * Scope: HPP pada rentang tanggal tertentu.
     */
    public function scopePeriode($query, string $mulai, string $sampai)
    {
        return $query->whereBetween('tanggal', [$mulai, $sampai]);
    }

    /**
     * Scope: HPP terbaru untuk setiap produk.
     */
    public function scopeTerkini($query)
    {
        return $query->latest('tanggal');
    }
}
