<?php

namespace Database\Factories;

use App\Models\BiayaOverhead;
use App\Models\PencatatanBiaya;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PencatatanBiayaFactory extends Factory
{
    protected $model = PencatatanBiaya::class;

    public function definition(): array
    {
        return [
            'id_user' => User::factory(),
            'id_overhead' => BiayaOverhead::factory(),
            'tanggal' => fake()->dateTimeBetween('-3 months', 'now'),
            'jumlah' => fake()->randomFloat(2, 5000, 500000),
            'sumber' => fake()->randomElement(['manual', 'ikon', 'suara']),
            'deskripsi' => fake()->optional()->sentence(),
        ];
    }
}
