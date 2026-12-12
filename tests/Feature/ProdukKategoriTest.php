<?php

namespace App\Tests\Feature;

use App\Livewire\ProdukPage;
use App\Models\Produk;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Database\Seeders\ProdukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class ProdukKategoriTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_seeder_memperbarui_produk_resmi_dan_menonaktifkan_produk_lain(): void
    {
        $lama = Produk::create(['nama_produk' => 'Kue Klepon', 'harga_jual' => 5000, 'stok' => 3]);
        $ada = Produk::create(['nama_produk' => ' Jus  honje', 'harga_jual' => 12000, 'stok' => 4, 'is_active' => false]);

        $this->seed(ProdukSeeder::class);
        $this->seed(ProdukSeeder::class); // aman dijalankan ulang

        $this->assertSame(8, Produk::count());
        $this->assertSame(7, Produk::where('is_active', true)->count());
        $this->assertFalse($lama->fresh()->is_active);

        $ada->refresh();
        $this->assertTrue($ada->is_active);
        $this->assertSame('Jus Honje', $ada->nama_produk);
        $this->assertSame('Minuman', $ada->kategori);
        $this->assertSame('12000.00', $ada->harga_jual);
        $this->assertSame('4.00', $ada->stok);

        $this->assertSame('Kuliner Tradisional', Produk::firstWhere('nama_produk', 'Nasi Liwet Jolem')->kategori);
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
