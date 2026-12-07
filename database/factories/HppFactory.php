<?php

namespace Database\Factories;

use App\Models\Hpp;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class HppFactory extends Factory
{
    protected $model = Hpp::class;

    public function definition(): array
    {
        $jumlah = fake()->randomFloat(2, 50, 500);
        $bahan = fake()->randomFloat(2, 50000, 2000000);
        $tenaga = fake()->randomFloat(2, 20000, 1000000);
        $overhead = fake()->randomFloat(2, 10000, 500000);
        $total = $bahan + $tenaga + $overhead;

        return [
            'id_produk' => Produk::factory(),
            'id_user' => User::factory(),
            'tanggal' => fake()->dateTimeBetween('-6 months', 'now'),
            'jumlah_hasil' => $jumlah,
            'total_bahan' => $bahan,
            'total_tenaga_kerja' => $tenaga,
            'total_overhead' => $overhead,
            'total_biaya_produksi' => $total,
            'hpp_per_unit' => $jumlah > 0 ? round($total / $jumlah, 2) : 0,
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
