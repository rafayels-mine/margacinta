<?php

namespace App\Tests\Feature;

use App\Models\Pembayaran;
use App\Models\PencatatanBiaya;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TransaksiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function dua(): array
    {
        return [
            Produk::create(['nama_produk' => 'Kue A', 'harga_jual' => 10000, 'stok' => 100]),
            Produk::create(['nama_produk' => 'Kue B', 'harga_jual' => 7500, 'stok' => 100]),
        ];
    }

    // ---------------- Penjualan ----------------

    public function test_kasir_mencatat_penjualan_tunai_dengan_kembalian(): void
    {
        [$a, $b] = $this->dua();
        $kasir = $this->kasir();

        $r = $this->actingAs($kasir)->postJson('/penjualan', [
            'items' => [
                ['id_produk' => $a->id_produk, 'kuantitas' => 2],
                ['id_produk' => $b->id_produk, 'kuantitas' => 1],
            ],
            'metode' => 'tunai',
            'jumlah_bayar' => 50000,
        ])->assertCreated();

        $r->assertJsonPath('data.transaksi.total', '27500.00')
            ->assertJsonPath('data.kembalian', 22500)
            ->assertJsonPath('data.transaksi.pembayaran.0.status', 'lunas');

        $this->assertDatabaseCount('detail_penjualan', 2);
        $this->assertDatabaseHas('detail_penjualan', ['id_produk' => $a->id_produk, 'subtotal' => 20000]);
        $this->assertSame('98.00', $a->fresh()->stok);
        $this->assertSame('99.00', $b->fresh()->stok);
        $this->assertDatabaseHas('transaksi_penjualan', ['id_user' => $kasir->id_user]);
        $this->assertMatchesRegularExpression('/^NOTA-\d{8}-0001$/', $r->json('data.transaksi.nomor_nota'));
    }

    public function test_nomor_nota_berurutan(): void
    {
        [$a] = $this->dua();
        $this->actingAs($this->kasir());
        $body = ['items' => [['id_produk' => $a->id_produk, 'kuantitas' => 1]], 'metode' => 'tunai'];

        $n1 = $this->postJson('/penjualan', $body)->json('data.transaksi.nomor_nota');
        $n2 = $this->postJson('/penjualan', $body)->json('data.transaksi.nomor_nota');

        $this->assertStringEndsWith('0001', $n1);
        $this->assertStringEndsWith('0002', $n2);
    }

    public function test_produk_duplikat_digabung_dan_diskon_biaya_tambahan(): void
    {
        [$a] = $this->dua();
        $this->actingAs($this->kasir());

        $this->postJson('/penjualan', [
            'items' => [
                ['id_produk' => $a->id_produk, 'kuantitas' => 1],
                ['id_produk' => $a->id_produk, 'kuantitas' => 2],
            ],
            'metode' => 'tunai', 'jumlah_bayar' => 30000, 'diskon' => 3000, 'biaya_tambahan' => 1000,
        ])->assertCreated()->assertJsonPath('data.transaksi.total', '28000.00');

        $this->assertDatabaseCount('detail_penjualan', 1);
        $this->assertDatabaseHas('detail_penjualan', ['kuantitas' => 3]);
    }

    public function test_pembayaran_tunai_kurang_ditolak(): void
    {
        [$a] = $this->dua();
        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $a->id_produk, 'kuantitas' => 1]],
            'metode' => 'tunai', 'jumlah_bayar' => 4000,
        ])->assertStatus(422)->assertJsonValidationErrors('jumlah_bayar');

        $this->assertSame(0, TransaksiPenjualan::count());
        $this->assertSame('100.00', $a->fresh()->stok);
    }

    public function test_non_tunai_tidak_boleh_melebihi_total(): void
    {
        [$a] = $this->dua();
        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $a->id_produk, 'kuantitas' => 1]],
            'metode' => 'qris', 'jumlah_bayar' => 20000,
        ])->assertStatus(422)->assertJsonValidationErrors('jumlah_bayar');
    }

    public function test_penjualan_ditolak_untuk_produk_tanpa_harga_diskon_berlebih_dan_kuantitas_tidak_valid(): void
    {
        [$a] = $this->dua();
        $tanpa = Produk::create(['nama_produk' => 'Belum Berharga']);
        $this->actingAs($this->kasir());

        $this->postJson('/penjualan', ['items' => [['id_produk' => $tanpa->id_produk, 'kuantitas' => 1]], 'metode' => 'tunai'])
            ->assertStatus(422)->assertJsonValidationErrors('items');
        $this->postJson('/penjualan', ['items' => [['id_produk' => $a->id_produk, 'kuantitas' => 1]], 'metode' => 'tunai', 'diskon' => 99999])
            ->assertStatus(422)->assertJsonValidationErrors('diskon');
        $this->postJson('/penjualan', ['items' => [['id_produk' => $a->id_produk, 'kuantitas' => 0]], 'metode' => 'tunai'])
            ->assertStatus(422);
        $this->postJson('/penjualan', ['items' => [], 'metode' => 'tunai'])->assertStatus(422);

        $this->assertSame(0, TransaksiPenjualan::count());
        $this->assertSame(0, Pembayaran::count());
    }

    public function test_harga_transaksi_lama_tidak_berubah_saat_harga_produk_berubah(): void
    {
        [$a] = $this->dua();
        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $a->id_produk, 'kuantitas' => 1]], 'metode' => 'tunai',
        ]);

        $a->update(['harga_jual' => 99999]);

        $this->assertDatabaseHas('detail_penjualan', ['harga_satuan' => 10000]);
    }

    public function test_tidak_ada_retur_ubah_atau_hapus_transaksi_br10(): void
    {
        [$a] = $this->dua();
        $kasir = $this->kasir();
        $id = $this->actingAs($kasir)->postJson('/penjualan', [
            'items' => [['id_produk' => $a->id_produk, 'kuantitas' => 1]], 'metode' => 'tunai',
        ])->json('data.transaksi.id_penjualan');

        $this->putJson("/penjualan/$id")->assertStatus(405);
        $this->deleteJson("/penjualan/$id")->assertStatus(405);
        $this->postJson("/penjualan/$id/retur")->assertNotFound();
        $this->assertFalse($kasir->can('update', TransaksiPenjualan::find($id)));
        $this->assertFalse($this->pemilik()->can('delete', TransaksiPenjualan::find($id)));
    }

    public function test_kasir_hanya_melihat_transaksinya_sendiri_pemilik_melihat_semua(): void
    {
        [$a] = $this->dua();
        $k1 = $this->kasir();
        $k2 = $this->kasir();
        $body = ['items' => [['id_produk' => $a->id_produk, 'kuantitas' => 1]], 'metode' => 'tunai'];

        $id1 = $this->actingAs($k1)->postJson('/penjualan', $body)->json('data.transaksi.id_penjualan');
        $id2 = $this->actingAs($k2)->postJson('/penjualan', $body)->json('data.transaksi.id_penjualan');

        $this->actingAs($k1)->getJson('/penjualan')->assertJsonCount(1, 'data');
        $this->getJson("/penjualan/$id1")->assertOk();
        $this->getJson("/penjualan/$id2")->assertForbidden();
        $this->actingAs($this->pemilik())->getJson('/penjualan')->assertJsonCount(2, 'data');
    }

    public function test_daftar_produk_pos_hanya_yang_berharga(): void
    {
        $this->dua();
        Produk::create(['nama_produk' => 'Belum Berharga']);
        Produk::create(['nama_produk' => 'Nonaktif', 'harga_jual' => 2000, 'stok' => 5, 'is_active' => false]);

        $response = $this->actingAs($this->kasir())->getJson('/penjualan/produk')->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame('100.00', $response->json('data.0.stok'));
        $this->assertSame('100.00', $response->json('data.1.stok'));
    }

    // ---------------- Pembelian ----------------

    public function test_pembelian_menambah_stok_dan_memperbarui_harga_beli(): void
    {
        $d = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        $this->postJson('/pembelian', [
            'pemasok' => 'Toko Makmur',
            'items' => [
                ['id_bahan' => $d['tepung']->id_bahan, 'kuantitas' => 10, 'harga_satuan' => 12000],
                ['id_bahan' => $d['gula']->id_bahan, 'kuantitas' => 5, 'harga_satuan' => 5000],
            ],
        ])->assertCreated()->assertJsonPath('data.total', '145000.00');

        $this->assertSame('10.00', $d['tepung']->fresh()->stok);
        $this->assertSame('12000.00', $d['tepung']->fresh()->harga_beli);
        $this->assertSame('5.00', $d['gula']->fresh()->stok);
        $this->assertDatabaseCount('detail_pembelian', 2);

        // Pembelian kedua menambah stok, bukan menimpa.
        $this->postJson('/pembelian', ['items' => [['id_bahan' => $d['tepung']->id_bahan, 'kuantitas' => 2, 'harga_satuan' => 13000]]])->assertCreated();
        $this->assertSame('12.00', $d['tepung']->fresh()->stok);
    }

    public function test_pembelian_mengubah_hpp_berikutnya_bukan_yang_lama(): void
    {
        $d = $this->produkDenganBom();
        $tk = $this->tenagaKerja();
        $this->actingAs($this->pemilik());
        $payload = ['id_produk' => $d['produk']->id_produk, 'jumlah_hasil' => 10, 'alokasi' => [['id_tenaga_kerja' => $tk->id_tenaga_kerja]]];

        $lama = $this->postJson('/hpp', $payload)->json('data.id_hpp');
        $this->postJson('/pembelian', ['items' => [['id_bahan' => $d['tepung']->id_bahan, 'kuantitas' => 1, 'harga_satuan' => 20000]]]);

        $this->assertDatabaseHas('hpp', ['id_hpp' => $lama, 'total_bahan' => 25000]);
        $this->postJson('/hpp/hitung', $payload)->assertJsonPath('data.total_bahan', 45000);
    }

    public function test_pembelian_invalid_tidak_mengubah_apa_pun(): void
    {
        $d = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        $this->postJson('/pembelian', ['items' => [['id_bahan' => $d['tepung']->id_bahan, 'kuantitas' => 0, 'harga_satuan' => 1]]])
            ->assertStatus(422);
        $this->postJson('/pembelian', ['items' => [['id_bahan' => 9999, 'kuantitas' => 1, 'harga_satuan' => 1]]])
            ->assertStatus(422);

        $this->assertDatabaseCount('pembelian', 0);
        $this->assertSame('0.00', $d['tepung']->fresh()->stok);
    }

    // ---------------- Pengeluaran ----------------

    public function test_catat_pengeluaran_lewat_ikon(): void
    {
        $oh = $this->overhead();
        $this->actingAs($this->pemilik())->postJson('/pengeluaran', [
            'id_overhead' => $oh->id_overhead, 'jumlah' => 20000, 'sumber' => 'ikon',
        ])->assertCreated()->assertJsonPath('data.sumber', 'ikon');

        $this->assertDatabaseHas('pencatatan_biaya', ['id_overhead' => $oh->id_overhead, 'jumlah' => 20000]);
    }

    public function test_input_suara_wajib_dikonfirmasi_br08(): void
    {
        $oh = $this->overhead();
        $this->actingAs($this->pemilik());
        $body = ['id_overhead' => $oh->id_overhead, 'jumlah' => 20000, 'sumber' => 'suara'];

        $this->postJson('/pengeluaran', $body)->assertStatus(422)->assertJsonValidationErrors('dikonfirmasi');
        $this->postJson('/pengeluaran', $body + ['dikonfirmasi' => false])->assertStatus(422);
        $this->assertSame(0, PencatatanBiaya::count());

        $this->postJson('/pengeluaran', $body + ['dikonfirmasi' => true])->assertCreated();
        $this->assertSame(1, PencatatanBiaya::count());
    }

    public function test_urai_suara_tidak_menyimpan_dan_meminta_konfirmasi(): void
    {
        $gas = $this->overhead('Gas LPG');
        $this->overhead('Listrik');

        $this->actingAs($this->pemilik())->postJson('/pengeluaran/urai-suara', ['teks' => 'Beli gas 20 ribu'])
            ->assertOk()
            ->assertJsonPath('data.nominal', 20000)
            ->assertJsonPath('data.id_overhead', $gas->id_overhead)
            ->assertJsonPath('data.perlu_konfirmasi', true);

        $this->assertSame(0, PencatatanBiaya::count());
    }

    public function test_pengeluaran_nominal_tidak_valid_ditolak(): void
    {
        $oh = $this->overhead();
        $this->actingAs($this->pemilik())->postJson('/pengeluaran', [
            'id_overhead' => $oh->id_overhead, 'jumlah' => -5, 'sumber' => 'manual',
        ])->assertStatus(422)->assertJsonValidationErrors('jumlah');
    }

    // ---------------- Laporan ----------------

    public function test_ringkasan_keuangan_menggabungkan_pemasukan_pengeluaran_dan_hpp(): void
    {
        $d = $this->produkDenganBom(10000);
        $tk = $this->tenagaKerja();
        $oh = $this->overhead();
        $owner = $this->pemilik();

        // HPP 6.500/unit (25.000 + 30.000 + 10.000) / 10
        $this->actingAs($owner)->postJson('/hpp', [
            'id_produk' => $d['produk']->id_produk, 'jumlah_hasil' => 10,
            'alokasi' => [['id_tenaga_kerja' => $tk->id_tenaga_kerja], ['id_overhead' => $oh->id_overhead]],
        ])->assertCreated();

        // Penjualan 3 x 10.000 = 30.000 tunai lunas.
        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $d['produk']->id_produk, 'kuantitas' => 3]], 'metode' => 'tunai', 'jumlah_bayar' => 50000,
        ])->assertCreated();

        // Pengeluaran: biaya 20.000 + pembelian 12.000 x 2 = 24.000.
        $this->actingAs($owner);
        $this->postJson('/pengeluaran', ['id_overhead' => $oh->id_overhead, 'jumlah' => 20000, 'sumber' => 'manual']);
        $this->postJson('/pembelian', ['items' => [['id_bahan' => $d['tepung']->id_bahan, 'kuantitas' => 2, 'harga_satuan' => 12000]]]);

        $hari = now()->toDateString();
        $this->getJson("/laporan/ringkasan?mulai=$hari&sampai=$hari")
            ->assertOk()
            ->assertJsonPath('data.penjualan', 30000)
            ->assertJsonPath('data.pemasukan_kas', 30000)
            ->assertJsonPath('data.biaya_operasional', 20000)
            ->assertJsonPath('data.pembelian_bahan', 24000)
            ->assertJsonPath('data.total_pengeluaran', 44000)
            ->assertJsonPath('data.hpp_terjual', 19500)
            ->assertJsonPath('data.laba_kotor', -14000)
            ->assertJsonPath('data.arus_kas_bersih', -14000)
            ->assertJsonPath('data.produk_tanpa_hpp', []);
    }

    public function test_laporan_menandai_produk_terjual_tanpa_hpp(): void
    {
        [$a] = $this->dua();
        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $a->id_produk, 'kuantitas' => 1]], 'metode' => 'tunai',
        ]);

        $hari = now()->toDateString();
        $this->actingAs($this->pemilik())->getJson("/laporan/ringkasan?mulai=$hari&sampai=$hari")
            ->assertJsonPath('data.hpp_terjual', 0)
            ->assertJsonPath('data.produk_tanpa_hpp', [$a->id_produk]);
    }

    public function test_laporan_validasi_periode(): void
    {
        $this->actingAs($this->pemilik())
            ->getJson('/laporan/ringkasan?mulai=2025-02-01&sampai=2025-01-01')
            ->assertStatus(422)->assertJsonValidationErrors('sampai');
    }
}
