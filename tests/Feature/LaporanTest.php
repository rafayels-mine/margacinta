<?php

namespace App\Tests\Feature;

use App\Models\Pembelian;
use App\Models\PencatatanBiaya;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use App\Services\LaporanKeuanganService;
use App\Services\PenjualanService;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

class LaporanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test',
            'services.midtrans.client_key' => 'SB-Mid-client-test',
            'services.midtrans.is_production' => false,
        ]);
    }

    public function test_laporan_hanya_menghitung_pembayaran_lunas_dan_mendukung_filter_metode(): void
    {
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'token'], 201)]);
        $produk = Produk::create(['nama_produk' => 'Kue Pisang', 'harga_jual' => 10000, 'stok' => 20]);
        $kasir = $this->kasir();

        $qrisPaid = $this->actingAs($kasir)->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 1]],
            'metode' => 'qris',
        ])->assertCreated();
        $qrisOrder = TransaksiPenjualan::findOrFail($qrisPaid->json('data.transaksi.id_penjualan'));
        $this->postJson('/midtrans/callback', $this->notifikasiLunas($qrisOrder))->assertOk();

        $pending = $this->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 2]],
            'metode' => 'qris',
        ])->assertCreated();
        $pendingNota = $pending->json('data.transaksi.nomor_nota');

        $tunai = $this->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 1]],
            'metode' => 'tunai',
        ])->assertCreated();

        $hari = now()->toDateString();
        $this->actingAs($this->pemilik())
            ->getJson("/laporan/ringkasan?mulai=$hari&sampai=$hari")
            ->assertOk()
            ->assertJsonPath('data.penjualan', 20000)
            ->assertJsonPath('data.jumlah_transaksi', 2)
            ->assertJsonPath('data.rata_rata_transaksi', 10000)
            ->assertJsonPath('data.rincian_metode.tunai.jumlah_transaksi', 1)
            ->assertJsonPath('data.rincian_metode.qris.jumlah_transaksi', 1)
            ->assertJsonPath('data.produk_terlaris.0.nama_produk', 'Kue Pisang')
            ->assertJsonPath('data.produk_terlaris.0.kuantitas', 2)
            ->assertJsonPath('data.produk_terlaris.0.omzet', 20000);

        $this->getJson("/laporan/ringkasan?mulai=$hari&sampai=$hari&metode=qris")
            ->assertOk()
            ->assertJsonPath('data.penjualan', 10000)
            ->assertJsonPath('data.jumlah_transaksi', 1)
            ->assertJsonPath('data.rincian_metode.qris.total', 10000)
            ->assertJsonPath('data.rincian_metode.tunai.total', 0);

        $this->get("/laporan/cetak?mulai=$hari&sampai=$hari&metode=qris")
            ->assertOk()
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee($qrisOrder->nomor_nota)
            ->assertDontSee($pendingNota)
            ->assertSee('window.print()');
        $this->assertNotSame($qrisOrder->nomor_nota, $tunai->json('data.transaksi.nomor_nota'));
    }

    public function test_daftar_transaksi_menggunakan_paginasi_sepuluh_baris(): void
    {
        $produk = Produk::create(['nama_produk' => 'Kue Pisang', 'harga_jual' => 10000, 'stok' => 20]);
        $kasir = $this->kasir();
        $penjualan = app(PenjualanService::class);

        for ($i = 0; $i < 11; $i++) {
            $penjualan->catat($kasir, [['id_produk' => $produk->id_produk, 'kuantitas' => 1]], 'tunai');
        }

        $hari = now()->toDateString();
        $transaksi = app(LaporanKeuanganService::class)->daftarTransaksi($hari, $hari);

        $this->assertSame(11, $transaksi->total());
        $this->assertCount(10, $transaksi->items());
    }

    public function test_arus_kas_menghitung_saldo_awal_dan_arus_operasional(): void
    {
        $pemilik = $this->pemilik();
        $kasir = $this->kasir();
        $produk = Produk::create(['nama_produk' => 'Kue Pisang', 'harga_jual' => 10000, 'stok' => 20]);
        $gas = $this->overhead('Gas LPG');
        $penjualan = app(PenjualanService::class);

        // Sebelum periode: masuk 10.000, keluar 1.000 + 500 => saldo awal 8.500.
        $this->travelTo(now()->subDays(3));
        $penjualan->catat($kasir, [['id_produk' => $produk->id_produk, 'kuantitas' => 1]], 'tunai');
        Pembelian::create(['id_user' => $pemilik->id_user, 'tanggal' => now(), 'total' => 1000]);
        PencatatanBiaya::create(['id_user' => $pemilik->id_user, 'id_overhead' => $gas->id_overhead, 'tanggal' => now(), 'jumlah' => 500]);
        $this->travelBack();

        // Dalam periode: masuk 20.000, keluar 3.000 + 2.000 => operasional 15.000.
        $penjualan->catat($kasir, [['id_produk' => $produk->id_produk, 'kuantitas' => 2]], 'tunai');
        Pembelian::create(['id_user' => $pemilik->id_user, 'tanggal' => now(), 'total' => 3000]);
        PencatatanBiaya::create(['id_user' => $pemilik->id_user, 'id_overhead' => $gas->id_overhead, 'tanggal' => now(), 'jumlah' => 2000]);

        $hari = now()->toDateString();
        $r = app(LaporanKeuanganService::class)->arusKas($hari, $hari);

        $this->assertEquals(8500, $r['saldo_awal']);
        $this->assertEquals(15000, $r['total_operasional']);
        $this->assertEquals(15000, $r['pergerakan_bersih']);
        $this->assertEquals(23500, $r['saldo_akhir']);
        $this->assertContains(['akun' => 'Biaya Gas LPG', 'jumlah' => -2000.0], $r['operasional']);

        $this->actingAs($pemilik)->get("/laporan/arus-kas?mulai=$hari&sampai=$hari")
            ->assertOk()
            ->assertSee('Arus Kas')
            ->assertSee('(3.000)')
            ->assertSee('23.500');
        $this->actingAs($kasir)->get("/laporan/arus-kas?mulai=$hari&sampai=$hari")->assertForbidden();
    }

    /**
     * @return array<string,string>
     */
    private function notifikasiLunas(TransaksiPenjualan $transaksi): array
    {
        $orderId = (string) $transaksi->midtrans_order_id;
        $statusCode = '200';
        $grossAmount = number_format((float) $transaksi->total, 2, '.', '');

        return [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $orderId.$statusCode.$grossAmount.'SB-Mid-server-test'),
            'transaction_status' => 'settlement',
        ];
    }
}
