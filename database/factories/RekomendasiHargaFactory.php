<?php

namespace Database\Factories;

use App\Models\Hpp;
use App\Models\Produk;
use App\Models\RekomendasiHarga;
use Illuminate\Database\Eloquent\Factories\Factory;

class RekomendasiHargaFactory extends Factory
{
    protected $model = RekomendasiHarga::class;

    public function definition(): array
    {
        return [
            'id_hpp' => Hpp::factory(),
            'id_produk' => Produk::factory(),
            'harga_rekomendasi' => fake()->randomFloat(2, 10000, 200000),
            'margin_target' => fake()->randomFloat(2, 5, 50),
            'dasar_perhitungan' => fake()->optional()->paragraph(),
            'status' => fake()->randomElement(['menunggu', 'diterima', 'ditolak']),
        ];
    }
}
