<?php

namespace Database\Seeders;

use App\Models\BahanBaku;
use App\Models\BiayaOverhead;
use App\Models\BiayaTenagaKerja;
use App\Models\Bom;
use App\Models\BomDetail;
use App\Models\Produk;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Jalankan seeder data master: bahan baku, tenaga kerja, overhead,
     * produk, dan BOM.
     */
    public function run(): void
    {
        $bahans = BahanBaku::factory()->count(12)->create();
        $tenagaKerjas = BiayaTenagaKerja::factory()->count(5)->create();
        $overheads = BiayaOverhead::factory()->count(7)->create();

        $produks = Produk::factory()->count(count(ProdukSeeder::DAFTAR))->create();

        foreach ($produks as $produk) {
            $bom = Bom::factory()->create([
                'id_produk' => $produk->id_produk,
            ]);

            // Ambil bahan yang unik agar tidak melanggar unique index
            // (id_bom, id_bahan) pada tabel bom_detail.
            $bahanTerpilih = $bahans->random(rand(3, 5));

            foreach ($bahanTerpilih as $bahan) {
                BomDetail::factory()->create([
                    'id_bom' => $bom->id_bom,
                    'id_bahan' => $bahan->id_bahan,
                ]);
            }
        }
    }
}
