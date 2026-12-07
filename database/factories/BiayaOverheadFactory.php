<?php

namespace Database\Factories;

use App\Models\BiayaOverhead;
use Illuminate\Database\Eloquent\Factories\Factory;

class BiayaOverheadFactory extends Factory
{
    protected $model = BiayaOverhead::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->unique()->randomElement([
                'Listrik',
                'Gas LPG',
                'Air',
                'Kayu Bakar',
                'Sewa Oven',
                'Kemasan',
                'Bahan Bakar Kompor',
            ]),
            'biaya' => fake()->randomFloat(2, 50000, 1500000),
            'dasar_pembagian' => fake()->randomElement(['jam', 'unit', 'produk']),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
