<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BomDetail extends Model
{
    use HasFactory;

    protected $table = 'bom_detail';

    protected $primaryKey = 'id_bom_detail';

    protected $fillable = [
        'id_bom',
        'id_bahan',
        'jumlah',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
        ];
    }

    /**
     * Komponen BOM milik satu BOM.
     */
    public function bom(): BelongsTo
    {
        return $this->belongsTo(Bom::class, 'id_bom', 'id_bom');
    }

    /**
     * Komponen BOM merujuk satu bahan baku.
     */
    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'id_bahan', 'id_bahan');
    }
}
