<?php

namespace Database\Seeders;

use App\Models\Produk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Daftar produk resmi. Aman dijalankan berulang di server:
 *   php artisan db:seed --class=ProdukSeeder --force
 *
 * Produk dicocokkan berdasarkan nama (tanpa membedakan huruf besar-kecil): yang
 * sudah ada dirapikan namanya, diperbarui kategorinya, dan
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
            // Kunci pencocokan: huruf kecil, spasi dirapikan ("Jus honje " == "Jus Honje").
            $kunci = fn (string $nama) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($nama)));
            $semua = Produk::orderBy('id_produk')->get();
            $dipakai = [];

            foreach (self::DAFTAR as $nama => $kategori) {
                $produk = $semua->first(fn (Produk $p) => $kunci($p->nama_produk) === $kunci($nama)) ?? new Produk;
                // Nama dirapikan ke ejaan resmi; harga, stok, gambar, dan BOM tidak diubah.
                $produk->fill(['nama_produk' => $nama, 'kategori' => $kategori, 'is_active' => true])->save();
                $dipakai[] = $produk->id_produk;
            }

            $nonaktif = Produk::whereNotIn('id_produk', $dipakai)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $this->command?->info('Produk diperbarui: '.count(self::DAFTAR).' aktif, '.$nonaktif.' lainnya dinonaktifkan.');
        });
    }
}
