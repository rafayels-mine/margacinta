<?php

namespace Database\Factories;

use App\Models\DetailPenjualan;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use Illuminate\Database\Eloquent\Factories\Factory;

class DetailPenjualanFactory extends Factory
{
    protected $model = DetailPenjualan::class;

    public function definition(): array
    {
        $kuantitas = fake()->randomFloat(2, 1, 20);
        $harga = fake()->randomFloat(2, 5000, 100000);

        return [
            'id_penjualan' => TransaksiPenjualan::factory(),
            'id_produk' => Produk::factory(),
            'kuantitas' => $kuantitas,
            'harga_satuan' => $harga,
            'subtotal' => round($kuantitas * $harga, 2),
        ];
    }
}
