<?php

namespace Database\Seeders;

use App\Models\DetailPenjualan;
use App\Models\Pembayaran;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use Illuminate\Database\Seeder;

class TransaksiSeeder extends Seeder
{
    /**
     * Jalankan seeder transaksi penjualan beserta detail dan pembayarannya.
     */
    public function run(): void
    {
        $users = User::all();
        $produks = Produk::all();

        TransaksiPenjualan::factory()
            ->count(20)
            ->create([
                'id_user' => $users->random()->id_user,
            ])
            ->each(function ($transaksi) use ($produks) {
                // Ambil produk yang unik agar tidak melanggar unique index
                // (id_penjualan, id_produk) pada tabel detail_penjualan.
                $jumlahDetail = rand(1, min(4, $produks->count()));
                $produkTerpilih = collect($produks->random($jumlahDetail));

                foreach ($produkTerpilih as $produk) {
                    DetailPenjualan::factory()->create([
                        'id_penjualan' => $transaksi->id_penjualan,
                        'id_produk' => $produk->id_produk,
                    ]);
                }

                Pembayaran::factory()
                    ->count(rand(1, 2))
                    ->create([
                        'id_penjualan' => $transaksi->id_penjualan,
                    ]);
            });
    }
}
