<?php

namespace Database\Factories;

use App\Models\BahanBaku;
use Illuminate\Database\Eloquent\Factories\Factory;

class BahanBakuFactory extends Factory
{
    protected $model = BahanBaku::class;

    public function definition(): array
    {
        return [
            'nama_bahan' => fake()->unique()->randomElement([
                'Tepung Terigu',
                'Gula Pasir',
                'Telur Ayam',
                'Susu UHT',
                'Mentega',
                'Kelapa Parut',
                'Cokelat Batangan',
                'Tepung Beras',
                'Garam',
                'Vanili Bubuk',
                'Santan Instan',
                'Gula Merah',
            ]),
            'satuan' => fake()->randomElement(['kg', 'gram', 'liter', 'butir', 'pack', 'kotak']),
            'harga_beli' => fake()->randomFloat(2, 5000, 150000),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
