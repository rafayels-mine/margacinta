<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiPenjualan extends Model
{
    use HasFactory;

    protected $table = 'transaksi_penjualan';

    protected $primaryKey = 'id_penjualan';

    protected $fillable = [
        'id_user',
        'tanggal',
        'nomor_nota',
        'diskon',
        'biaya_tambahan',
        'total',
        'catatan',
        'payment_status',
        'midtrans_order_id',
        'snap_token',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'diskon' => 'decimal:2',
            'biaya_tambahan' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Transaksi dicatat oleh satu pengguna.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Satu transaksi memiliki banyak detail produk.
     */
    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'id_penjualan', 'id_penjualan');
    }

    /**
     * Satu transaksi dapat memiliki satu atau lebih catatan pembayaran.
     */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_penjualan', 'id_penjualan');
    }

    /**
     * Label status pembayaran untuk tampilan.
     */
    public function labelStatusBayar(): string
    {
        return match ($this->payment_status) {
            'lunas' => 'Lunas',
            'pending' => 'Menunggu',
            'gagal' => 'Gagal',
            'kedaluwarsa' => 'Kedaluwarsa',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst((string) $this->payment_status),
        };
    }

    /**
     * Warna badge status pembayaran (success | warning | danger | neutral).
     */
    public function toneStatusBayar(): string
    {
        return match ($this->payment_status) {
            'lunas' => 'success',
            'pending' => 'warning',
            'gagal' => 'danger',
            default => 'neutral',
        };
    }

    /**
     * Scope: transaksi pada rentang tanggal tertentu.
     */
    public function scopePeriode($query, string $mulai, string $sampai)
    {
        return $query->whereBetween('tanggal', [$mulai, $sampai]);
    }

    /**
     * Scope: transaksi yang lunas.
     */
    public function scopeLunas($query)
    {
        return $query->whereHas('pembayaran', fn ($q) => $q->where('status', 'lunas'));
    }

    /**
     * Scope: transaksi yang belum lunas.
     */
    public function scopeBelumLunas($query)
    {
        return $query->whereDoesntHave('pembayaran', fn ($q) => $q->where('status', 'lunas'));
    }
}
