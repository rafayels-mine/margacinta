<?php

namespace Database\Factories;

use App\Models\TransaksiPenjualan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransaksiPenjualanFactory extends Factory
{
    protected $model = TransaksiPenjualan::class;

    public function definition(): array
    {
        return [
            'id_user' => User::factory(),
            'tanggal' => fake()->dateTimeBetween('-3 months', 'now'),
            'nomor_nota' => fake()->unique()->numerify('TRX-####'),
            'diskon' => fake()->randomFloat(2, 0, 50000),
            'biaya_tambahan' => fake()->randomFloat(2, 0, 20000),
            'total' => fake()->randomFloat(2, 10000, 1000000),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
