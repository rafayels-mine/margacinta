<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BiayaTenagaKerja extends Model
{
    use HasFactory;

    protected $table = 'biaya_tenaga_kerja';

    protected $primaryKey = 'id_tenaga_kerja';

    protected $fillable = [
        'jenis',
        'biaya',
        'satuan_waktu',
        'dasar_pembagian',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'biaya' => 'decimal:2',
        ];
    }

    /**
     * Satu jenis tenaga kerja dialokasikan ke banyak HPP.
     */
    public function alokasiBiaya(): HasMany
    {
        return $this->hasMany(AlokasiBiaya::class, 'id_tenaga_kerja', 'id_tenaga_kerja');
    }

    /**
     * Scope: biaya berdasarkan satuan waktu.
     */
    public function scopeSatuanWaktu($query, string $satuan)
    {
        return $query->where('satuan_waktu', $satuan);
    }
}
