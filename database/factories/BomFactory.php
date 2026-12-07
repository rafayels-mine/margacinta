<?php

namespace Database\Factories;

use App\Models\Bom;
use App\Models\Produk;
use Illuminate\Database\Eloquent\Factories\Factory;

class BomFactory extends Factory
{
    protected $model = Bom::class;

    public function definition(): array
    {
        return [
            'id_produk' => Produk::factory(),
            'versi' => fake()->numerify('1.#'),
            'is_active' => fake()->boolean(80),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
