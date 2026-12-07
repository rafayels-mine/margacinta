<?php

namespace Database\Seeders;

use App\Models\Hpp;
use App\Models\Produk;
use App\Models\RekomendasiHarga;
use Illuminate\Database\Seeder;

class RekomendasiSeeder extends Seeder
{
    /**
     * Jalankan seeder rekomendasi harga dari AI.
     */
    public function run(): void
    {
        $hpps = Hpp::all();
        $produks = Produk::all();

        RekomendasiHarga::factory()
            ->count(15)
            ->create([
                'id_hpp' => $hpps->random()->id_hpp,
                'id_produk' => $produks->random()->id_produk,
            ]);
    }
}
