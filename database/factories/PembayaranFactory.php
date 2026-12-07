<?php

namespace Database\Factories;

use App\Models\Pembayaran;
use App\Models\TransaksiPenjualan;
use Illuminate\Database\Eloquent\Factories\Factory;

class PembayaranFactory extends Factory
{
    protected $model = Pembayaran::class;

    public function definition(): array
    {
        return [
            'id_penjualan' => TransaksiPenjualan::factory(),
            'metode' => fake()->randomElement(['tunai', 'transfer_bank', 'qris']),
            'jumlah' => fake()->randomFloat(2, 10000, 1000000),
            'tanggal' => fake()->dateTimeBetween('-3 months', 'now'),
            'status' => fake()->randomElement(['lunas', 'belum_lunas']),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
