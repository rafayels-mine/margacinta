<?php

namespace App\Tests\Feature;

use App\Livewire\KasirVisual;
use App\Livewire\LaporanKeuangan;
use App\Livewire\PembelianPage;
use App\Livewire\PencatatanBiaya;
use App\Livewire\RiwayatTransaksi;
use App\Models\Hpp;
use App\Models\Pembelian;
use App\Models\PencatatanBiaya as Biaya;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class ModulTransaksiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function produk(string $nama = 'Kue A', ?float $harga = 10000): Produk
    {
        return Produk::create(['nama_produk' => $nama, 'harga_jual' => $harga, 'stok' => 100]);
    }

    // ---------------- Kasir Visual ----------------

    public function test_kasir_hanya_melihat_produk_berharga_dan_bisa_mencari(): void
    {
        $this->produk('Kue Kelapa');
        $this->produk('Dodol Nanas', 22000);
        $this->produk('Belum Berharga', null);
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)->assertSee('Kue Kelapa')->assertSee('Dodol Nanas')->assertDontSee('Belum Berharga')
            ->set('cari', 'dodol')->assertSee('Dodol Nanas')->assertDontSee('Kue Kelapa');
    }

    public function test_alur_kasir_pilih_gambar_hitung_bayar_dan_struk(): void
    {
        $a = $this->produk('Kue A', 10000);
        $b = $this->produk('Kue B', 7500);
        $kasir = $this->kasir();
        $this->actingAs($kasir);

        $c = Livewire::test(KasirVisual::class)
            ->call('tambah', $a->id_produk)->call('tambah', $a->id_produk)->call('tambah', $b->id_produk)
            ->assertSet('keranjang', [$a->id_produk => 2, $b->id_produk => 1])
            ->assertSee('Rp 27.500')
            ->set('jumlah_bayar', '50000')->assertSee('Kembalian: Rp 22.500');

        $c->call('bayar')->assertHasNoErrors()->assertSet('keranjang', [])->assertSet('showStruk', true)
            ->assertSee('Transaksi berhasil')->assertSee('Rp 22.500');

        $t = TransaksiPenjualan::first();
        $this->assertSame($kasir->id_user, $t->id_user);
        $this->assertSame('27500.00', $t->total);
        $this->assertMatchesRegularExpression('/^NOTA-\d{8}-0001$/', $t->nomor_nota);
        $this->assertDatabaseHas('pembayaran', ['status' => 'lunas', 'metode' => 'tunai', 'jumlah' => 27500]);
        $this->assertDatabaseCount('detail_penjualan', 2);
    }

    public function test_ubah_jumlah_kurang_hapus_dan_kosongkan(): void
    {
        $a = $this->produk();
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)->call('tambah', $a->id_produk)
            ->call('ubahJumlah', $a->id_produk, '5')->assertSet('keranjang', [$a->id_produk => 5])
            ->call('kurang', $a->id_produk)->assertSet('keranjang', [$a->id_produk => 4])
            ->call('ubahJumlah', $a->id_produk, '0')->assertSet('keranjang', [])
            ->call('tambah', $a->id_produk)->call('hapusItem', $a->id_produk)->assertSet('keranjang', [])
            ->call('tambah', $a->id_produk)->call('kosongkan')->assertSet('keranjang', []);
    }

    public function test_diskon_biaya_tambahan_dan_uang_pas(): void
    {
        $a = $this->produk('Kue A', 10000);
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)->call('tambah', $a->id_produk)->call('tambah', $a->id_produk)
            ->set('diskon', '3000')->set('biaya_tambahan', '1000')->assertSee('Rp 18.000')
            ->call('uangPas')->assertSet('jumlah_bayar', '18000')->call('bayar')->assertHasNoErrors();

        $this->assertSame('18000.00', TransaksiPenjualan::first()->total);
    }

    public function test_uang_kurang_dicatat_belum_lunas_dan_diskon_berlebih_ditolak(): void
    {
        $a = $this->produk('Kue A', 10000);
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)->call('tambah', $a->id_produk)->set('jumlah_bayar', '4000')
            ->assertSee('Kurang: Rp 6.000')->call('bayar')->assertSee('Pembayaran belum lunas');
        $this->assertDatabaseHas('pembayaran', ['status' => 'belum_lunas', 'jumlah' => 4000]);

        Livewire::test(KasirVisual::class)->call('tambah', $a->id_produk)->set('diskon', '99999')->call('bayar')->assertHasErrors('diskon');
        $this->assertSame(1, TransaksiPenjualan::count());
    }

    public function test_pembayaran_nontunai_tidak_boleh_melebihi_total(): void
    {
        $a = $this->produk('Kue A', 10000);
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)->call('tambah', $a->id_produk)->set('metode', 'qris')->set('jumlah_bayar', '20000')
            ->call('bayar')->assertHasErrors('jumlah_bayar');
        $this->assertSame(0, TransaksiPenjualan::count());
    }

    public function test_keranjang_kosong_tidak_dapat_dibayar(): void
    {
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)->call('bayar')->assertHasErrors('items');
        $this->assertSame(0, TransaksiPenjualan::count());
    }

    public function test_produk_tanpa_harga_tidak_dapat_ditambahkan_via_manipulasi_klien(): void
    {
        $p = $this->produk('Gelap', null);
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)->call('tambah', $p->id_produk)->assertSet('keranjang', [])
            ->assertDispatched('toast', type: 'error', message: 'Produk tidak tersedia atau belum memiliki harga.');
    }

    public function test_kasir_menampilkan_stok_menyembunyikan_produk_nonaktif_dan_menolak_stok_habis(): void
    {
        $tersedia = Produk::create(['nama_produk' => 'Stok Ada', 'harga_jual' => 10000, 'stok' => 1]);
        $habis = Produk::create(['nama_produk' => 'Stok Habis', 'harga_jual' => 12000, 'stok' => 0]);
        Produk::create(['nama_produk' => 'Produk Nonaktif', 'harga_jual' => 15000, 'stok' => 5, 'is_active' => false]);
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)
            ->assertSee('Sisa stok: 1,00')->assertSee('Stok Habis')->assertSee('disabled', false)
            ->assertDontSee('Produk Nonaktif')
            ->call('tambah', $habis->id_produk)->assertSet('keranjang', [])
            ->assertDispatched('toast', type: 'error', message: 'Stok produk habis.')
            ->call('tambah', $tersedia->id_produk)->assertSet('keranjang', [$tersedia->id_produk => 1])
            ->call('tambah', $tersedia->id_produk)->assertSet('keranjang', [$tersedia->id_produk => 1])
            ->assertDispatched('toast', type: 'error', message: 'Jumlah melebihi stok yang tersedia.');
    }

    public function test_karyawan_produksi_tidak_dapat_membuka_kasir(): void
    {
        $this->actingAs($this->produksi())->get('/app/kasir')->assertForbidden();
        $this->actingAs($this->kasir())->get('/app/kasir')->assertOk()->assertSee('Keranjang');
        $this->actingAs($this->pemilik())->get('/app/kasir')->assertOk();
    }

    // ---------------- Riwayat transaksi ----------------

    public function test_riwayat_kasir_hanya_miliknya_pemilik_semua(): void
    {
        $a = $this->produk();
        $k1 = $this->kasir();
        $k2 = $this->kasir();
        $this->actingAs($k1);
        Livewire::test(KasirVisual::class)->call('tambah', $a->id_produk)->call('bayar');
        $this->actingAs($k2);
        Livewire::test(KasirVisual::class)->call('tambah', $a->id_produk)->call('bayar');

        $id1 = TransaksiPenjualan::where('id_user', $k1->id_user)->value('id_penjualan');
        $id2 = TransaksiPenjualan::where('id_user', $k2->id_user)->value('id_penjualan');

        $this->actingAs($k1);
        Livewire::test(RiwayatTransaksi::class)->assertSee('1 transaksi')
            ->call('lihat', $id1)->assertSet('showDetail', true)->assertSee('Detail transaksi')
            ->call('lihat', $id2)->assertForbidden();

        $this->actingAs($this->pemilik());
        Livewire::test(RiwayatTransaksi::class)->assertSee('2 transaksi')->call('lihat', $id2)->assertSet('detailId', $id2);
    }

    public function test_riwayat_filter_tanggal(): void
    {
        $a = $this->produk();
        $kasir = $this->kasir();
        $lama = TransaksiPenjualan::create(['id_user' => $kasir->id_user, 'tanggal' => now()->subDays(60), 'nomor_nota' => 'NOTA-LAMA', 'total' => 5000]);
        $baru = TransaksiPenjualan::create(['id_user' => $kasir->id_user, 'tanggal' => now(), 'nomor_nota' => 'NOTA-BARU', 'total' => 7000]);
        $this->actingAs($this->pemilik());

        Livewire::test(RiwayatTransaksi::class)->assertSee('NOTA-BARU')->assertDontSee('NOTA-LAMA')
            ->set('mulai', now()->subDays(90)->toDateString())->assertSee('NOTA-LAMA')->assertSee('NOTA-BARU');
    }

    // ---------------- Pembelian ----------------

    public function test_pembelian_menambah_stok_dan_memperbarui_harga(): void
    {
        ['tepung' => $t, 'gula' => $g] = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        $c = Livewire::test(PembelianPage::class)->call('tambah')->assertSet('showForm', true)
            ->set('baris.0.id_bahan', (string) $t->id_bahan)->assertSet('baris.0.harga_satuan', '10000')   // terisi dari harga terakhir
            ->set('baris.0.kuantitas', '10')->set('baris.0.harga_satuan', '12000')
            ->call('tambahBaris')->set('baris.1.id_bahan', (string) $g->id_bahan)->set('baris.1.kuantitas', '5')
            ->assertSee('Rp 145.000')->set('pemasok', 'Toko Makmur');

        $c->call('simpan')->assertHasNoErrors()->assertSet('showForm', false);

        $this->assertSame('10.00', $t->fresh()->stok);
        $this->assertSame('12000.00', $t->fresh()->harga_beli);
        $this->assertSame('5.00', $g->fresh()->stok);
        $this->assertSame('145000.00', Pembelian::first()->total);
    }

    public function test_pembelian_tidak_valid_tidak_mengubah_apa_pun(): void
    {
        ['tepung' => $t] = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        Livewire::test(PembelianPage::class)->call('tambah')->set('baris.0.id_bahan', (string) $t->id_bahan)->set('baris.0.kuantitas', '0')->set('baris.0.harga_satuan', '1')
            ->call('simpan')->assertHasErrors('baris.0.kuantitas');
        Livewire::test(PembelianPage::class)->call('tambah')->call('simpan')->assertHasErrors('baris.0.id_bahan');

        $this->assertSame(0, Pembelian::count());
        $this->assertSame('0.00', $t->fresh()->stok);
    }

    public function test_pembelian_hanya_pemilik_dan_detail_dapat_dilihat(): void
    {
        $this->actingAs($this->kasir())->get('/app/pembelian')->assertForbidden();
        $this->actingAs($this->produksi())->get('/app/pembelian')->assertForbidden();

        ['tepung' => $t] = $this->produkDenganBom();
        $this->actingAs($this->pemilik());
        Livewire::test(PembelianPage::class)->call('tambah')->set('baris.0.id_bahan', (string) $t->id_bahan)->set('baris.0.kuantitas', '2')->set('baris.0.harga_satuan', '11000')->call('simpan');

        Livewire::test(PembelianPage::class)->call('lihat', Pembelian::first()->id_pembelian)->assertSet('showDetail', true)->assertSee('Tepung')->assertSee('Rp 22.000');
    }

    // ---------------- Pencatatan biaya ----------------

    public function test_pencatatan_lewat_ikon_kategori(): void
    {
        $gas = $this->overhead('Gas LPG');
        $this->actingAs($this->pemilik());

        Livewire::test(PencatatanBiaya::class)->assertSee('Gas LPG')
            ->call('pilihKategori', $gas->id_overhead)->assertSet('sumber', 'ikon')
            ->call('nominalCepat', 20000)->assertSet('jumlah', '20000')
            ->call('simpan')->assertHasNoErrors()->assertSet('id_overhead', '')->assertSet('jumlah', '');

        $this->assertDatabaseHas('pencatatan_biaya', ['id_overhead' => $gas->id_overhead, 'jumlah' => 20000, 'sumber' => 'ikon']);
    }

    public function test_input_suara_harus_dikonfirmasi_pengguna_sebelum_tersimpan(): void
    {
        $gas = $this->overhead('Gas LPG');
        $this->overhead('Listrik');
        $this->actingAs($this->pemilik());

        $c = Livewire::test(PencatatanBiaya::class)->call('urai', 'Beli gas 20 ribu')
            ->assertSet('showKonfirmasi', true)->assertSet('jumlah', '20000')->assertSet('id_overhead', (string) $gas->id_overhead)->assertSet('sumber', 'suara');

        $this->assertSame(0, Biaya::count(), 'BR-08: belum tersimpan sebelum konfirmasi');

        // Pengguna mengoreksi nominal, lalu mengonfirmasi.
        $c->set('jumlah', '25000')->call('konfirmasiSuara')->assertHasNoErrors()->assertSet('showKonfirmasi', false);

        $b = Biaya::first();
        $this->assertSame('suara', $b->sumber);
        $this->assertSame('25000.00', $b->jumlah);
        $this->assertSame($gas->id_overhead, $b->id_overhead);
    }

    public function test_suara_tidak_dikenali_tetap_perlu_dilengkapi_pengguna(): void
    {
        $this->overhead('Gas LPG');
        $this->actingAs($this->pemilik());

        Livewire::test(PencatatanBiaya::class)->call('urai', 'beli sesuatu')
            ->assertSet('showKonfirmasi', true)->assertSet('jumlah', '')->assertSet('id_overhead', '')
            ->call('konfirmasiSuara')->assertHasErrors(['id_overhead', 'jumlah']);
        $this->assertSame(0, Biaya::count());
    }

    public function test_teks_kosong_dan_nominal_tidak_valid_ditolak(): void
    {
        $gas = $this->overhead('Gas LPG');
        $this->actingAs($this->pemilik());

        Livewire::test(PencatatanBiaya::class)->call('urai', '')->assertHasErrors('teks')->assertSet('showKonfirmasi', false);
        Livewire::test(PencatatanBiaya::class)->call('pilihKategori', $gas->id_overhead)->set('jumlah', '-5')->call('simpan')->assertHasErrors('jumlah');
        Livewire::test(PencatatanBiaya::class)->call('simpan')->assertHasErrors(['id_overhead', 'jumlah']);
        $this->assertSame(0, Biaya::count());
    }

    public function test_ikon_dipilih_menurut_nama_kategori(): void
    {
        $this->assertSame('flame', PencatatanBiaya::ikon('Gas LPG'));
        $this->assertSame('zap', PencatatanBiaya::ikon('Listrik'));
        $this->assertSame('package', PencatatanBiaya::ikon('Kemasan Plastik'));
        $this->assertSame('wallet', PencatatanBiaya::ikon('Lain-lain'));
    }

    public function test_pencatatan_biaya_hanya_pemilik(): void
    {
        $this->actingAs($this->kasir())->get('/app/biaya')->assertForbidden();
        $this->actingAs($this->pemilik())->get('/app/biaya')->assertOk()->assertSee('Ucapkan atau ketik');
    }

    // ---------------- Laporan keuangan ----------------

    public function test_laporan_menampilkan_ringkasan_periode(): void
    {
        $p = $this->produk('Kue', 10000);
        $kasir = $this->kasir();
        $oh = $this->overhead('Gas LPG');
        Hpp::create(['id_produk' => $p->id_produk, 'id_user' => $kasir->id_user, 'tanggal' => now()->subDay()->toDateString(), 'jumlah_hasil' => 10, 'hpp_per_unit' => 6500]);

        $this->actingAs($kasir);
        Livewire::test(KasirVisual::class)->call('tambah', $p->id_produk)->call('tambah', $p->id_produk)->call('tambah', $p->id_produk)->set('jumlah_bayar', '30000')->call('bayar');

        $this->actingAs($this->pemilik());
        Livewire::test(\App\Livewire\PencatatanBiaya::class)->call('pilihKategori', $oh->id_overhead)->set('jumlah', '4000')->call('simpan');

        Livewire::test(LaporanKeuangan::class)->call('preset', '7')
            ->assertSee('Rp 30.000')       // penjualan
            ->assertSee('Rp 4.000')        // biaya
            ->assertSee('Rp 10.500')       // laba kotor 30.000 - 19.500
            ->assertSee('1 transaksi');
    }

    public function test_laporan_periode_tidak_valid_menampilkan_peringatan(): void
    {
        $this->actingAs($this->pemilik());

        Livewire::test(LaporanKeuangan::class)->set('mulai', '2026-02-01')->set('sampai', '2026-01-01')->assertSee('Periode belum valid')
            ->set('mulai', '2026-01-01')->set('sampai', '2026-09-01')->assertSee('maksimal 93 hari');
    }

    public function test_laporan_menandai_produk_terjual_tanpa_hpp(): void
    {
        $p = $this->produk('Kue Tanpa HPP', 10000);
        $this->actingAs($this->kasir());
        Livewire::test(KasirVisual::class)->call('tambah', $p->id_produk)->call('bayar');

        $this->actingAs($this->pemilik());
        Livewire::test(LaporanKeuangan::class)->assertSee('Laba kotor belum akurat')->assertSee('Kue Tanpa HPP');
    }

    public function test_laporan_hanya_pemilik(): void
    {
        $this->actingAs($this->kasir())->get('/app/laporan')->assertForbidden();
        $this->actingAs($this->pemilik())->get('/app/laporan')->assertOk()->assertSee('Arus kas');
    }
}
