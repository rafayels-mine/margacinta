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
     * Transaksi penjualan contoh yang konsisten: total = jumlah subtotal item,
     * satu pembayaran lunas (tunai/QRIS) sebesar total, sehingga tampil di laporan.
     */
    public function run(): void
    {
        $kasir = User::whereIn('role', ['kasir', 'pemilik'])->get();
        $kasir = $kasir->isNotEmpty() ? $kasir : User::all();
        $produks = Produk::whereNotNull('harga_jual')->get();

        if ($kasir->isEmpty() || $produks->isEmpty()) {
            $this->command?->warn('TransaksiSeeder dilewati: butuh minimal satu pengguna dan satu produk berharga.');

            return;
        }

        for ($i = 0; $i < 20; $i++) {
            $transaksi = TransaksiPenjualan::factory()->create([
                'id_user' => $kasir->random()->id_user,
                'diskon' => 0,
                'biaya_tambahan' => 0,
                'total' => 0,
            ]);

            // Produk unik per transaksi: unique index (id_penjualan, id_produk).
            $total = 0.0;
            foreach ($produks->random(rand(1, min(3, $produks->count()))) as $produk) {
                $kuantitas = rand(1, 5);
                $subtotal = round($kuantitas * (float) $produk->harga_jual, 2);
                $total += $subtotal;

                DetailPenjualan::factory()->create([
                    'id_penjualan' => $transaksi->id_penjualan,
                    'id_produk' => $produk->id_produk,
                    'kuantitas' => $kuantitas,
                    'harga_satuan' => $produk->harga_jual,
                    'subtotal' => $subtotal,
                ]);
            }

            $transaksi->forceFill([
                'total' => $total,
                'payment_status' => 'lunas',
                'paid_at' => $transaksi->tanggal,
            ])->save();

            Pembayaran::factory()->create([
                'id_penjualan' => $transaksi->id_penjualan,
                'metode' => fake()->randomElement(['tunai', 'qris']),
                'jumlah' => $total,
                'tanggal' => $transaksi->tanggal,
                'status' => 'lunas',
            ]);
        }
    }
}
