<?php

namespace Database\Seeders;

use App\Models\AlokasiBiaya;
use App\Models\BiayaOverhead;
use App\Models\BiayaTenagaKerja;
use App\Models\Hpp;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Database\Seeder;

class HppSeeder extends Seeder
{
    /**
     * Jalankan seeder perhitungan HPP beserta alokasi biayanya.
     */
    public function run(): void
    {
        $user = User::first();
        $tenagaKerjas = BiayaTenagaKerja::all();
        $overheads = BiayaOverhead::all();

        $produks = Produk::all();

        foreach ($produks as $produk) {
            $hpp = Hpp::factory()->create([
                'id_produk' => $produk->id_produk,
                'id_user' => $user?->id_user,
            ]);

            AlokasiBiaya::factory()
                ->count(rand(1, 3))
                ->create([
                    'id_hpp' => $hpp->id_hpp,
                    'id_tenaga_kerja' => $tenagaKerjas->random()->id_tenaga_kerja,
                    'id_overhead' => null,
                ]);

            AlokasiBiaya::factory()
                ->count(rand(1, 3))
                ->create([
                    'id_hpp' => $hpp->id_hpp,
                    'id_tenaga_kerja' => null,
                    'id_overhead' => $overheads->random()->id_overhead,
                ]);
        }
    }
}
