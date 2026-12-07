<?php

namespace App\Tests\Feature;

use App\Livewire\KalkulatorHpp;
use App\Livewire\ProdukPage;
use App\Livewire\RekomendasiHargaPage;
use App\Livewire\SimulasiMargin;
use App\Models\BahanBaku;
use App\Models\Bom;
use App\Models\Hpp;
use App\Models\Produk;
use App\Models\RekomendasiHarga;
use App\Services\UsulanAlokasiService;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/** Alur: Produk + BOM → Kalkulator HPP → Simulasi Margin → Rekomendasi Harga. */
class ModulBiayaTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    // ---------------- Produk & BOM ----------------

    public function test_produk_dibuat_dengan_gambar_dan_harga_kosong_diizinkan(): void
    {
        Storage::fake('public');
        $this->actingAs($this->pemilik());

        Livewire::test(ProdukPage::class)->call('tambah')
            ->set('nama_produk', 'Kue Kelapa')->set('foto', UploadedFile::fake()->image('kue.jpg', 400, 300))
            ->call('simpan')->assertHasNoErrors();

        $p = Produk::firstWhere('nama_produk', 'Kue Kelapa');
        $this->assertNull($p->harga_jual);
        $this->assertSame('0.00', $p->stok);
        $this->assertTrue($p->is_active);
        $this->assertNotNull($p->gambar);
        Storage::disk('public')->assertExists($p->gambar);
        $this->assertStringContainsString('/storage/produk/', $p->gambar_url);
    }

    public function test_stok_dan_status_produk_dapat_dikelola_dari_form_produk(): void
    {
        $p = Produk::create(['nama_produk' => 'Kue Kelapa', 'stok' => 2]);
        $this->actingAs($this->pemilik());

        Livewire::test(ProdukPage::class)
            ->call('ubah', $p->id_produk)->assertSet('stok', '2')->assertSet('is_active', true)
            ->set('stok', '4.5')->set('is_active', false)
            ->call('simpan')->assertHasNoErrors();

        $this->assertSame('4.50', $p->fresh()->stok);
        $this->assertFalse($p->fresh()->is_active);
    }

    public function test_gambar_bukan_gambar_ditolak(): void
    {
        Storage::fake('public');
        $this->actingAs($this->pemilik());

        Livewire::test(ProdukPage::class)->call('tambah')->set('nama_produk', 'X')
            ->set('foto', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
            ->call('simpan')->assertHasErrors('foto');
        $this->assertSame(0, Produk::count());
    }

    public function test_ganti_gambar_menghapus_berkas_lama(): void
    {
        Storage::fake('public');
        $this->actingAs($this->pemilik());
        $c = Livewire::test(ProdukPage::class)->call('tambah')->set('nama_produk', 'Kue')->set('foto', UploadedFile::fake()->image('a.jpg'))->call('simpan');
        $lama = Produk::first()->gambar;

        Livewire::test(ProdukPage::class)->call('ubah', Produk::first()->id_produk)->set('foto', UploadedFile::fake()->image('b.jpg'))->call('simpan');

        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists(Produk::first()->gambar);
    }

    public function test_editor_bom_membuat_bom_dan_menolak_bahan_ganda(): void
    {
        $tepung = BahanBaku::create(['nama_bahan' => 'Tepung', 'satuan' => 'kg', 'harga_beli' => 10000]);
        $gula = BahanBaku::create(['nama_bahan' => 'Gula', 'satuan' => 'kg', 'harga_beli' => 5000]);
        $p = Produk::create(['nama_produk' => 'Kue']);
        $this->actingAs($this->pemilik());

        Livewire::test(ProdukPage::class)->call('bukaBom', $p->id_produk)->assertSet('showBom', true)
            ->set('baris', [['id_bahan' => (string) $tepung->id_bahan, 'jumlah' => '2'], ['id_bahan' => (string) $tepung->id_bahan, 'jumlah' => '1']])
            ->call('simpanBom')->assertHasErrors();
        $this->assertSame(0, Bom::count());

        Livewire::test(ProdukPage::class)->call('bukaBom', $p->id_produk)
            ->set('baris', [['id_bahan' => (string) $tepung->id_bahan, 'jumlah' => '2'], ['id_bahan' => (string) $gula->id_bahan, 'jumlah' => '1']])
            ->call('simpanBom')->assertHasNoErrors()->assertSet('showBom', false);

        $bom = Bom::first();
        $this->assertSame('1.0', $bom->versi);
        $this->assertSame(2, $bom->bomDetail()->count());
    }

    public function test_bom_versi_baru_menonaktifkan_yang_lama(): void
    {
        ['produk' => $p, 'gula' => $gula] = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        Livewire::test(ProdukPage::class)->call('bukaBom', $p->id_produk)->assertSet('versi', '1.0')
            ->set('baris', [['id_bahan' => (string) $gula->id_bahan, 'jumlah' => '4']])
            ->call('simpanBom', true)->assertHasNoErrors();

        $this->assertSame(2, $p->bom()->count());
        $this->assertSame(1, $p->bom()->where('is_active', true)->count());
        $this->assertSame('2.0', $p->bom()->where('is_active', true)->first()->versi);
    }

    public function test_karyawan_produksi_melihat_bom_tetapi_tidak_boleh_mengubah(): void
    {
        ['produk' => $p] = $this->produkDenganBom();
        $this->actingAs($this->produksi());

        Livewire::test(ProdukPage::class)->call('bukaBom', $p->id_produk)->assertSet('showBom', true)->assertCount('baris', 2)
            ->call('simpanBom')->assertForbidden();
    }

    // ---------------- Kalkulator HPP ----------------

    public function test_kalkulator_menghitung_langsung_dan_menyimpan_hpp(): void
    {
        ['produk' => $p] = $this->produkDenganBom();
        $tk = $this->tenagaKerja(30000);
        $oh = $this->overhead('Gas LPG', 10000);
        $this->actingAs($this->pemilik());

        $c = Livewire::test(KalkulatorHpp::class)->set('id_produk', (string) $p->id_produk)->set('jumlah_hasil', '10')
            ->call('tambahAlokasi', 'tk')->set('alokasi.0.id', (string) $tk->id_tenaga_kerja)
            ->call('tambahAlokasi', 'oh')->set('alokasi.1.id', (string) $oh->id_overhead);

        $c->assertSet('alokasi.0.nilai', '30000')->assertSet('alokasi.0.dasar', 'jam kerja')   // diisi dari master
            ->assertSee('Rp 6.500,00')->assertSee('Rp 65.000');

        $c->call('simpan')->assertHasNoErrors()->assertDispatched('toast', type: 'success', message: 'HPP tersimpan: Rp 6.500 per unit.');

        $this->assertDatabaseHas('hpp', ['id_produk' => $p->id_produk, 'hpp_per_unit' => 6500, 'total_biaya_produksi' => 65000]);
        $this->assertDatabaseCount('alokasi_biaya', 2);
    }

    public function test_alokasi_dapat_dikoreksi_dan_dasar_wajib(): void
    {
        ['produk' => $p] = $this->produkDenganBom();
        $oh = $this->overhead('Air', 8000, null);   // tanpa dasar pembagian
        $this->actingAs($this->pemilik());

        $c = Livewire::test(KalkulatorHpp::class)->set('id_produk', (string) $p->id_produk)->set('jumlah_hasil', '10')
            ->call('tambahAlokasi', 'oh')->set('alokasi.0.id', (string) $oh->id_overhead);

        $c->assertSee('Dasar pembagian biaya wajib diisi');           // BR-04 tampil pada pratinjau
        $c->call('simpan')->assertHasErrors();
        $this->assertSame(0, Hpp::count());

        $c->set('alokasi.0.dasar', 'jam mesin')->set('alokasi.0.nilai', '5000')->assertSee('Rp 3.000,00')   // (25.000 + 5.000) / 10
            ->call('simpan')->assertHasNoErrors();
        $this->assertDatabaseHas('alokasi_biaya', ['nilai' => 5000, 'dasar' => 'jam mesin']);
    }

    public function test_produk_tanpa_bom_menampilkan_peringatan_bukan_error(): void
    {
        $p = Produk::create(['nama_produk' => 'Kosong']);
        $this->actingAs($this->pemilik());

        Livewire::test(KalkulatorHpp::class)->set('id_produk', (string) $p->id_produk)->set('jumlah_hasil', '5')
            ->assertSee('belum memiliki BOM aktif')->call('simpan')->assertHasErrors();
    }

    public function test_kurangi_stok_dan_gagal_utuh_bila_stok_kurang(): void
    {
        ['produk' => $p, 'tepung' => $t, 'gula' => $g] = $this->produkDenganBom();
        $t->forceFill(['stok' => 5])->save();
        $g->forceFill(['stok' => 0.5])->save();
        $this->actingAs($this->pemilik());

        Livewire::test(KalkulatorHpp::class)->set('id_produk', (string) $p->id_produk)->set('jumlah_hasil', '10')->set('kurangi_stok', true)
            ->call('simpan')->assertHasErrors('kurangi_stok');
        $this->assertSame('5.00', $t->fresh()->stok);
        $this->assertSame(0, Hpp::count());
    }

    public function test_usulan_alokasi_dibagi_menurut_proporsi_unit_dan_dapat_dikoreksi(): void
    {
        ['produk' => $p] = $this->produkDenganBom();
        $lain = Produk::create(['nama_produk' => 'Produk lain']);
        $this->tenagaKerja(30000);
        $this->overhead('Gas LPG', 10000);
        Hpp::create(['id_produk' => $lain->id_produk, 'id_user' => $this->pemilik()->id_user, 'tanggal' => now()->toDateString(), 'jumlah_hasil' => 30, 'hpp_per_unit' => 1000]);

        $u = app(UsulanAlokasiService::class)->usulkan($p, 10);
        $this->assertSame(0.25, $u['porsi'], '10 dari (10 + 30) unit hari ini');
        $this->assertEquals([7500.0, 2500.0], array_column($u['baris'], 'nilai'));
        $this->assertStringContainsString('proporsi unit produksi', $u['baris'][0]['dasar']);

        $this->actingAs($this->pemilik());
        Livewire::test(KalkulatorHpp::class)->set('id_produk', (string) $p->id_produk)->set('jumlah_hasil', '10')
            ->call('usulkan')->assertCount('alokasi', 2)->assertSet('alokasi.0.nilai', '7500')
            ->assertSee('Usulan sistem')->assertSee('Rp 3.500,00')                    // (25.000 + 7.500 + 2.500) / 10
            ->set('alokasi.0.nilai', '9000')->assertSee('Rp 3.650,00')                // pemilik mengoreksi
            ->call('simpan')->assertHasNoErrors();
        $this->assertSame(0.0, (float) Hpp::latest('id_hpp')->first()->total_overhead - 2500.0);
    }

    public function test_usulan_tanpa_produksi_lain_membebankan_penuh(): void
    {
        ['produk' => $p] = $this->produkDenganBom();
        $this->overhead('Gas LPG', 10000);

        $u = app(UsulanAlokasiService::class)->usulkan($p, 10);

        $this->assertSame(1.0, $u['porsi']);
        $this->assertEquals(10000.0, $u['baris'][0]['nilai']);
    }

    public function test_hanya_pemilik_mengakses_kalkulator(): void
    {
        $this->actingAs($this->produksi())->get('/app/hpp')->assertForbidden();
        $this->actingAs($this->kasir())->get('/app/margin')->assertForbidden();
        $this->actingAs($this->pemilik())->get('/app/hpp')->assertOk()->assertSee('HPP per unit');
    }

    // ---------------- Simulasi margin & rekomendasi ----------------

    private function hppProduk(float $perUnit = 6500, ?float $hargaJual = null): Hpp
    {
        $p = Produk::create(['nama_produk' => 'Kue Kelapa', 'harga_jual' => $hargaJual]);

        return Hpp::create(['id_produk' => $p->id_produk, 'id_user' => $this->pemilik()->id_user, 'tanggal' => now()->toDateString(), 'jumlah_hasil' => 10, 'hpp_per_unit' => $perUnit, 'total_biaya_produksi' => $perUnit * 10]);
    }

    public function test_simulasi_margin_dan_markup_berubah_menurut_target(): void
    {
        $this->actingAs($this->pemilik());

        $c = Livewire::test(SimulasiMargin::class)->set('hpp_manual', '6500')->set('persen', '40')
            ->assertSet('harga_akhir', '10833')->assertSee('Rp 10.833')->assertSee('Rp 9.100');   // margin vs markup

        $c->set('persen', '50')->assertSet('harga_akhir', '13000');
        $c->set('metode', 'markup')->assertSet('harga_akhir', '9750');
        $c->set('metode', 'margin')->set('persen', '100')->assertSet('harga_akhir', '')->assertSee('Tidak dapat dihitung');
    }

    public function test_guardrail_memberi_peringatan_di_bawah_hpp_tetapi_tidak_memblokir(): void
    {
        $h = $this->hppProduk(6500);
        $this->actingAs($this->pemilik());

        $c = Livewire::test(SimulasiMargin::class)->set('id_hpp', (string) $h->id_hpp)->set('harga_akhir', '5000')
            ->assertSee('Harga jual di bawah HPP');

        $c->call('tetapkan')->assertHasNoErrors();
        $this->assertSame('5000.00', $h->produk->fresh()->harga_jual, 'BR-09: hanya peringatan; keputusan pemilik');
    }

    public function test_tetapkan_dan_rekomendasi_memerlukan_hpp_terpilih(): void
    {
        $this->actingAs($this->pemilik());

        Livewire::test(SimulasiMargin::class)->set('hpp_manual', '6500')->call('tetapkan')->assertHasErrors('id_hpp');
        Livewire::test(SimulasiMargin::class)->set('hpp_manual', '6500')->call('buatRekomendasi')->assertHasErrors('id_hpp');
        $this->assertSame(0, RekomendasiHarga::count());
    }

    public function test_hpp_dari_url_terisi_otomatis(): void
    {
        $h = $this->hppProduk(6500);
        $this->actingAs($this->pemilik());

        $this->get('/app/margin?hpp='.$h->id_hpp)->assertOk()->assertSee('Kue Kelapa');
        Livewire::withQueryParams(['hpp' => (string) $h->id_hpp])->test(SimulasiMargin::class)->assertSet('id_hpp', (string) $h->id_hpp)->assertSet('harga_akhir', '10833');
    }

    public function test_rekomendasi_dibuat_dari_simulasi_lalu_diterima_pemilik(): void
    {
        $h = $this->hppProduk(6500, 7000);
        $this->actingAs($this->pemilik());

        Livewire::test(SimulasiMargin::class)->set('id_hpp', (string) $h->id_hpp)->set('metode', 'markup')->set('persen', '40')->call('buatRekomendasi');
        $rek = RekomendasiHarga::first();
        $this->assertSame('menunggu', $rek->status);
        $this->assertSame('9100.00', $rek->harga_rekomendasi);
        $this->assertSame('7000.00', $h->produk->fresh()->harga_jual, 'AI hanya menyarankan (BR-07)');

        Livewire::test(RekomendasiHargaPage::class)->assertSee('Kue Kelapa')->assertSee('Rp 9.100')->assertSee('+30% dari harga sekarang')
            ->call('terima', $rek->id_rekomendasi)->assertDispatched('toast', type: 'success');

        $this->assertSame('9100.00', $h->produk->fresh()->harga_jual);
        $this->assertSame('diterima', $rek->fresh()->status);
        Livewire::test(RekomendasiHargaPage::class)->call('terima', $rek->id_rekomendasi)->assertDispatched('toast', type: 'error', message: 'Rekomendasi sudah diproses.');
    }

    public function test_rekomendasi_ditolak_tidak_mengubah_harga_dan_pindah_tab(): void
    {
        $h = $this->hppProduk(6500, 7000);
        $this->actingAs($this->pemilik());
        Livewire::test(SimulasiMargin::class)->set('id_hpp', (string) $h->id_hpp)->call('buatRekomendasi');
        $rek = RekomendasiHarga::first();

        Livewire::test(RekomendasiHargaPage::class)->call('tolak', $rek->id_rekomendasi)
            ->set('status', 'ditolak')->assertSee('Kue Kelapa')->assertSee('Ditolak');
        $this->assertSame('7000.00', $h->produk->fresh()->harga_jual);
    }

    public function test_kasir_tidak_dapat_menerima_rekomendasi(): void
    {
        $h = $this->hppProduk();
        $rek = RekomendasiHarga::create(['id_hpp' => $h->id_hpp, 'id_produk' => $h->id_produk, 'harga_rekomendasi' => 9000, 'margin_target' => 30, 'status' => 'menunggu']);

        $this->actingAs($this->kasir());
        Livewire::test(RekomendasiHargaPage::class)->assertForbidden();
        $this->assertSame('menunggu', $rek->fresh()->status);
    }
}
