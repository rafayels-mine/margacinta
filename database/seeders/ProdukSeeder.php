<?php

namespace Database\Seeders;

use App\Models\Hpp;
use App\Models\Produk;
use App\Models\RekomendasiHarga;
use App\Models\TransaksiPenjualan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Daftar produk resmi. Aman dijalankan berulang di server:
 *   php artisan db:seed --class=ProdukSeeder --force
 *
 * Produk dicocokkan berdasarkan nama (tanpa membedakan huruf besar-kecil): yang
 * sudah ada dirapikan namanya, diperbarui kategorinya, dan diaktifkan (harga,
 * stok, gambar, BOM, HPP tidak diubah); yang belum ada dibuat.
 *
 * PERHATIAN: produk lain DIHAPUS PERMANEN beserta BOM, HPP, alokasi biaya,
 * rekomendasi harga, gambar, dan SELURUH transaksi penjualan yang memuatnya
 * (termasuk item produk resmi di transaksi yang sama). Laporan periode lalu
 * ikut berubah. Cadangkan database sebelum menjalankan di server.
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

    /** @var list<string> */
    private array $gambarDihapus = [];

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

            $lama = Produk::whereNotIn('id_produk', $dipakai)->get(['id_produk', 'gambar']);
            $idLama = $lama->pluck('id_produk');

            // Urutan mengikuti foreign key: transaksi (item & pembayaran ikut terhapus),
            // rekomendasi harga, HPP (alokasi biaya ikut terhapus), lalu produk (BOM ikut terhapus).
            $transaksi = TransaksiPenjualan::whereHas('detailPenjualan', fn ($q) => $q->whereIn('id_produk', $idLama))->delete();
            RekomendasiHarga::whereIn('id_produk', $idLama)->delete();
            $hpp = Hpp::whereIn('id_produk', $idLama)->delete();
            Produk::whereIn('id_produk', $idLama)->delete();

            $this->gambarDihapus = $lama->pluck('gambar')
                ->filter(fn ($g) => $g && ! str_starts_with($g, 'http'))
                ->all();

            $this->command?->info(sprintf(
                'Produk resmi: %d. Dihapus: %d produk lama, %d HPP, %d transaksi penjualan.',
                count(self::DAFTAR), $idLama->count(), $hpp, $transaksi,
            ));
        });

        // Berkas gambar baru dihapus setelah transaksi database berhasil.
        Storage::disk('public')->delete($this->gambarDihapus);
    }
}
