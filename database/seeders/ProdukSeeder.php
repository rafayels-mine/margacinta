<?php

namespace Database\Seeders;

use App\Models\Produk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Daftar produk resmi. Aman dijalankan berulang di server:
 *   php artisan db:seed --class=ProdukSeeder --force
 *
 * Produk dicocokkan berdasarkan nama: yang sudah ada diperbarui kategorinya dan
 * diaktifkan (harga, stok, gambar tidak diubah), yang belum ada dibuat. Produk
 * lain dinonaktifkan, tidak dihapus, agar riwayat transaksi dan HPP tetap utuh.
 */
class ProdukSeeder extends Seeder
{
    /** @var array<string,string> nama produk => kategori */
    public const DAFTAR = [
        'Madu TAKA' => 'Makanan & Minuman / Hasil Alam',
        'Dodol Singkong' => 'Olahan Singkong / Camilan',
        'Nugget Jantung Pisang' => 'Olahan Pangan',
        'Bayam Krispi' => 'Camilan',
        'Virgin Coconut Oil (VCO)' => 'Produk Olahan Kelapa',
        'Jus Honje' => 'Minuman',
        'Nasi Liwet Jolem' => 'Kuliner Tradisional',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::DAFTAR as $nama => $kategori) {
                $produk = Produk::firstOrNew(['nama_produk' => $nama]);
                $produk->fill(['kategori' => $kategori, 'is_active' => true])->save();
            }

            $nonaktif = Produk::whereNotIn('nama_produk', array_keys(self::DAFTAR))
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $this->command?->info('Produk diperbarui: '.count(self::DAFTAR).' aktif, '.$nonaktif.' lainnya dinonaktifkan.');
        });
    }
}
