<?php

namespace Database\Factories;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogAktivitasFactory extends Factory
{
    protected $model = LogAktivitas::class;

    public function definition(): array
    {
        return [
            'id_user' => User::factory(),
            'aktivitas' => fake()->randomElement(['create', 'update', 'delete', 'login']),
            'model' => fake()->randomElement([
                'BahanBaku',
                'Produk',
                'Bom',
                'Hpp',
                'TransaksiPenjualan',
                'PencatatanBiaya',
            ]),
            'model_id' => (string) fake()->randomNumber(4),
            'perubahan' => fake()->boolean(80) ? json_encode([
                'kolom' => fake()->word(),
                'sebelum' => fake()->word(),
                'baru' => fake()->word(),
            ]) : null,
            'keterangan' => fake()->optional()->sentence(),
        ];
    }
}
