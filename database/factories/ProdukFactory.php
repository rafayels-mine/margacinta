<?php

namespace Database\Factories;

use App\Models\Produk;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProdukFactory extends Factory
{
    protected $model = Produk::class;

    public function definition(): array
    {
        return [
            'nama_produk' => fake()->unique()->randomElement([
                'Kue Klepon',
                'Onde-Onde',
                'Serabi Panggang',
                'Kerupuk Udang',
                'Dodol Garut',
                'Jenang Pulut',
                'Kue Lapis',
                'Putu Ayu',
                'Lemper Ayam',
                'Dadar Gulung',
            ]),
            'gambar' => fake()->optional()->lexify('produk/??????????.jpg'),
            'harga_jual' => fake()->randomFloat(2, 5000, 100000),
            'deskripsi' => fake()->optional()->sentence(),
        ];
    }
}
