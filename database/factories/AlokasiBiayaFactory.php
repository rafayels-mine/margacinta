<?php

namespace Database\Factories;

use App\Models\AlokasiBiaya;
use App\Models\BiayaOverhead;
use App\Models\BiayaTenagaKerja;
use App\Models\Hpp;
use Illuminate\Database\Eloquent\Factories\Factory;

class AlokasiBiayaFactory extends Factory
{
    protected $model = AlokasiBiaya::class;

    public function definition(): array
    {
        $dariTenagaKerja = fake()->boolean(50);

        return [
            'id_hpp' => Hpp::factory(),
            'id_tenaga_kerja' => $dariTenagaKerja ? BiayaTenagaKerja::factory() : null,
            'id_overhead' => $dariTenagaKerja ? null : BiayaOverhead::factory(),
            'nilai' => fake()->randomFloat(2, 5000, 500000),
            'dasar' => fake()->randomElement(['jam', 'unit', 'produk']),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
