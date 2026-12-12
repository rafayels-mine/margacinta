<?php

namespace Database\Factories;

use App\Models\Produk;
use Database\Seeders\ProdukSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProdukFactory extends Factory
{
    protected $model = Produk::class;

    public function definition(): array
    {
        return [
            'nama_produk' => $nama = fake()->unique()->randomElement(array_keys(ProdukSeeder::DAFTAR)),
            'kategori' => ProdukSeeder::DAFTAR[$nama],
            'gambar' => fake()->optional()->lexify('produk/??????????.jpg'),
            'harga_jual' => fake()->randomFloat(2, 5000, 100000),
            'deskripsi' => fake()->optional()->sentence(),
        ];
    }
}
