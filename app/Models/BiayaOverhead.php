<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BiayaOverhead extends Model
{
    use HasFactory;

    protected $table = 'biaya_overhead';

    protected $primaryKey = 'id_overhead';

    protected $fillable = [
        'nama',
        'biaya',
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
     * Satu overhead dialokasikan ke banyak HPP.
     */
    public function alokasiBiaya(): HasMany
    {
        return $this->hasMany(AlokasiBiaya::class, 'id_overhead', 'id_overhead');
    }

    /**
     * Satu overhead dicatat dalam banyak pencatatan biaya.
     */
    public function pencatatanBiaya(): HasMany
    {
        return $this->hasMany(PencatatanBiaya::class, 'id_overhead', 'id_overhead');
    }

    /**
     * Scope: overhead berdasarkan dasar pembagian.
     */
    public function scopeDasarPembagian($query, string $dasar)
    {
        return $query->where('dasar_pembagian', $dasar);
    }
}
