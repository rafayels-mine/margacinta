<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlokasiBiaya extends Model
{
    use HasFactory;

    protected $table = 'alokasi_biaya';

    protected $primaryKey = 'id_alokasi';

    protected $fillable = [
        'id_hpp',
        'id_tenaga_kerja',
        'id_overhead',
        'nilai',
        'dasar',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
        ];
    }

    /**
     * Alokasi biaya milik satu perhitungan HPP.
     */
    public function hpp(): BelongsTo
    {
        return $this->belongsTo(Hpp::class, 'id_hpp', 'id_hpp');
    }

    /**
     * Alokasi biaya dapat berasal dari biaya tenaga kerja.
     */
    public function tenagaKerja(): BelongsTo
    {
        return $this->belongsTo(BiayaTenagaKerja::class, 'id_tenaga_kerja', 'id_tenaga_kerja');
    }

    /**
     * Alokasi biaya dapat berasal dari biaya overhead.
     */
    public function overhead(): BelongsTo
    {
        return $this->belongsTo(BiayaOverhead::class, 'id_overhead', 'id_overhead');
    }

    /**
     * Scope: alokasi dari tenaga kerja.
     */
    public function scopeDariTenagaKerja($query)
    {
        return $query->whereNotNull('id_tenaga_kerja');
    }

    /**
     * Scope: alokasi dari overhead.
     */
    public function scopeDariOverhead($query)
    {
        return $query->whereNotNull('id_overhead');
    }
}
