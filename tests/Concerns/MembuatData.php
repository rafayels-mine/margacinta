<?php

namespace App\Tests\Concerns;

use App\Models\BahanBaku;
use App\Models\BiayaOverhead;
use App\Models\BiayaTenagaKerja;
use App\Models\Bom;
use App\Models\BomDetail;
use App\Models\Produk;
use App\Models\User;

trait MembuatData
{
    protected function pemilik(): User
    {
        return User::factory()->pemilik()->create();
    }

    protected function kasir(): User
    {
        return User::factory()->kasir()->create();
    }

    protected function produksi(): User
    {
        return User::factory()->karyawanProduksi()->create();
    }

    /**
     * Produk dengan BOM aktif: tepung 2 x 10.000 + gula 1 x 5.000 = 25.000 per batch.
     *
     * @return array{produk: Produk, tepung: BahanBaku, gula: BahanBaku}
     */
    protected function produkDenganBom(?float $hargaJual = null): array
    {
        $tepung = BahanBaku::create(['nama_bahan' => 'Tepung', 'satuan' => 'kg', 'harga_beli' => 10000]);
        $gula = BahanBaku::create(['nama_bahan' => 'Gula', 'satuan' => 'kg', 'harga_beli' => 5000]);
        $produk = Produk::create(['nama_produk' => 'Kue Kelapa', 'harga_jual' => $hargaJual, 'stok' => 100]);

        $bom = Bom::create(['id_produk' => $produk->id_produk, 'versi' => '1.0', 'is_active' => true]);
        BomDetail::create(['id_bom' => $bom->id_bom, 'id_bahan' => $tepung->id_bahan, 'jumlah' => 2]);
        BomDetail::create(['id_bom' => $bom->id_bom, 'id_bahan' => $gula->id_bahan, 'jumlah' => 1]);

        return compact('produk', 'tepung', 'gula');
    }

    protected function tenagaKerja(float $biaya = 30000, ?string $dasar = 'jam kerja'): BiayaTenagaKerja
    {
        return BiayaTenagaKerja::create([
            'jenis' => 'Pembuat Kue', 'biaya' => $biaya, 'satuan_waktu' => 'hari', 'dasar_pembagian' => $dasar,
        ]);
    }

    protected function overhead(string $nama = 'Gas LPG', float $biaya = 10000, ?string $dasar = 'unit produksi'): BiayaOverhead
    {
        return BiayaOverhead::create(['nama' => $nama, 'biaya' => $biaya, 'dasar_pembagian' => $dasar]);
    }
}
