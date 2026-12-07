<?php

namespace Database\Factories;

use App\Models\BahanBaku;
use App\Models\Bom;
use App\Models\BomDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

class BomDetailFactory extends Factory
{
    protected $model = BomDetail::class;

    public function definition(): array
    {
        return [
            'id_bom' => Bom::factory(),
            'id_bahan' => BahanBaku::factory(),
            'jumlah' => fake()->randomFloat(2, 10, 500),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
