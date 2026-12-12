<?php

namespace App\Tests\Feature;

use App\Livewire\ProdukPage;
use App\Models\Produk;
use App\Services\HppService;
use App\Services\PenjualanService;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Database\Seeders\ProdukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class ProdukKategoriTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_seeder_memperbarui_produk_resmi_dan_menghapus_produk_lama_beserta_hpp_dan_transaksinya(): void
    {
        $pemilik = $this->pemilik();
        $ada = Produk::create(['nama_produk' => ' Jus  honje', 'harga_jual' => 12000, 'stok' => 4, 'is_active' => false]);

        // Produk lama dengan BOM, HPP (beserta alokasi biaya), dan satu transaksi
        // yang juga memuat produk resmi.
        ['produk' => $lama] = $this->produkDenganBom(15000);
        $lama->update(['nama_produk' => 'KUE JAHE', 'stok' => 10]);
        $ada->update(['stok' => 10, 'is_active' => true]);
        app(HppService::class)->simpan($pemilik, $lama, 10, [['id_overhead' => $this->overhead()->id_overhead]]);
        app(PenjualanService::class)->catat($this->kasir(), [
            ['id_produk' => $lama->id_produk, 'kuantitas' => 1],
            ['id_produk' => $ada->id_produk, 'kuantitas' => 1],
        ], 'tunai');
        $tanpaTransaksi = Produk::create(['nama_produk' => 'kue kelapa', 'harga_jual' => 8025]);
        $ada->update(['stok' => 4, 'is_active' => false]);

        $this->seed(ProdukSeeder::class);
        $this->seed(ProdukSeeder::class); // aman dijalankan ulang

        $this->assertSame(7, Produk::count());
        $this->assertSame(7, Produk::where('is_active', true)->count());
        $this->assertNull(Produk::find($lama->id_produk));
        $this->assertNull(Produk::find($tanpaTransaksi->id_produk));
        foreach (['hpp', 'alokasi_biaya', 'bom', 'transaksi_penjualan', 'detail_penjualan', 'pembayaran'] as $tabel) {
            $this->assertDatabaseCount($tabel, 0);
        }

        $ada->refresh();
        $this->assertTrue($ada->is_active);
        $this->assertSame('Jus Honje', $ada->nama_produk);
        $this->assertSame('Minuman', $ada->kategori);
        $this->assertSame('12000.00', $ada->harga_jual);
        $this->assertSame('4.00', $ada->stok);

        $this->assertSame('Kuliner Tradisional', Produk::firstWhere('nama_produk', 'Nasi Liwet Jolem')->kategori);
    }

    public function test_filter_kategori_menampilkan_produk_per_kategori_dan_semua(): void
    {
        $this->actingAs($this->pemilik());
        Produk::create(['nama_produk' => 'Jus Honje', 'kategori' => 'Minuman']);
        Produk::create(['nama_produk' => 'Bayam Krispi', 'kategori' => 'Camilan']);
        Produk::create(['nama_produk' => 'Produk Polos']);

        Livewire::test(ProdukPage::class)
            ->assertSeeInOrder(['Semua', '3', 'Tanpa kategori', 'Camilan', 'Minuman'])
            ->assertSee('Jus Honje')->assertSee('Bayam Krispi')->assertSee('Produk Polos')
            ->call('pilihKategori', 'Minuman')
            ->assertSet('filterKategori', 'Minuman')
            ->assertSee('Jus Honje')->assertDontSee('Bayam Krispi')->assertDontSee('Produk Polos')
            ->call('pilihKategori', '-')
            ->assertSee('Produk Polos')->assertDontSee('Jus Honje')
            ->call('pilihKategori', '')
            ->assertSee('Jus Honje')->assertSee('Bayam Krispi')->assertSee('Produk Polos');
    }

    public function test_kategori_bisa_diisi_lewat_form_dan_dicari(): void
    {
        $this->actingAs($this->pemilik());

        Livewire::test(ProdukPage::class)->call('tambah')
            ->set('nama_produk', 'Bayam Krispi')->set('kategori', '  Camilan ')
            ->call('simpan')->assertHasNoErrors();

        $p = Produk::firstWhere('nama_produk', 'Bayam Krispi');
        $this->assertSame('Camilan', $p->kategori);

        Livewire::test(ProdukPage::class)
            ->call('ubah', $p->id_produk)->assertSet('kategori', 'Camilan')
            ->set('kategori', '')->call('simpan')->assertHasNoErrors();
        $this->assertNull($p->fresh()->kategori);

        $p->fresh()->update(['kategori' => 'Camilan']);
        Produk::create(['nama_produk' => 'Jus Honje', 'kategori' => 'Minuman']);
        $this->assertSame(['Bayam Krispi'], Produk::cari('camil')->pluck('nama_produk')->all());
    }
}
