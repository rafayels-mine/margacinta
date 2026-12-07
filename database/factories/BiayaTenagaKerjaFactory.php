<?php

namespace Database\Factories;

use App\Models\BiayaTenagaKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

class BiayaTenagaKerjaFactory extends Factory
{
    protected $model = BiayaTenagaKerja::class;

    public function definition(): array
    {
        return [
            'jenis' => fake()->unique()->randomElement([
                'Adonan',
                'Pemasakan',
                'Pengepakan',
                'Pelayanan',
                'Pencucian',
            ]),
            'biaya' => fake()->randomFloat(2, 20000, 200000),
            'satuan_waktu' => fake()->randomElement(['jam', 'hari', 'bulan']),
            'dasar_pembagian' => fake()->randomElement(['jam', 'hari', 'unit']),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
