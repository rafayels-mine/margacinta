<?php

namespace App\Tests\Feature;

use App\Livewire\KasirVisual;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

class MidtransTest extends TestCase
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

    public function test_order_snap_menunggu_pembayaran_dan_rincian_gross_amount_cocok(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-token-test'], 201),
        ]);
        $produk = Produk::create(['nama_produk' => 'Kue Kelapa', 'harga_jual' => 10000, 'stok' => 10]);

        $response = $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 2]],
            'metode' => 'qris',
            'diskon' => 1000,
            'biaya_tambahan' => 500,
        ])->assertCreated()
            ->assertJsonPath('data.snap_token', 'snap-token-test')
            ->assertJsonPath('data.transaksi.payment_status', 'pending');

        $transaksi = TransaksiPenjualan::firstOrFail();
        $this->assertSame('10.00', $produk->fresh()->stok);
        $this->assertNull($transaksi->paid_at);
        $this->assertDatabaseHas('pembayaran', ['id_penjualan' => $transaksi->id_penjualan, 'metode' => 'qris', 'jumlah' => 0, 'status' => 'belum_lunas']);

        Http::assertSent(function (Request $request) use ($transaksi) {
            $data = $request->data();

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $data['transaction_details']['order_id'] === $transaksi->midtrans_order_id
                && $data['transaction_details']['gross_amount'] === 19500
                && array_sum(array_map(fn ($item) => $item['price'] * $item['quantity'], $data['item_details'])) === 19500
                && $data['enabled_payments'] === ['gopay', 'other_qris'];
        });
    }

    public function test_notifikasi_lunas_mengurangi_stok_satu_kali_saja(): void
    {
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'token'], 201)]);
        $produk = Produk::create(['nama_produk' => 'Dodol Nanas', 'harga_jual' => 5000, 'stok' => 10]);
        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 2]],
            'metode' => 'qris',
        ])->assertCreated();

        $transaksi = TransaksiPenjualan::firstOrFail();
        $payload = $this->notifikasi($transaksi, 'settlement');
        $this->postJson('/midtrans/callback', $payload)->assertOk();
        $this->postJson('/midtrans/callback', $payload)->assertOk();

        $this->assertSame('8.00', $produk->fresh()->stok);
        $this->assertSame('lunas', $transaksi->fresh()->payment_status);
        $this->assertNotNull($transaksi->fresh()->paid_at);
        $this->assertDatabaseHas('pembayaran', ['id_penjualan' => $transaksi->id_penjualan, 'status' => 'lunas', 'jumlah' => 10000]);
    }

    public function test_metode_transfer_bank_ditolak(): void
    {
        Http::fake();
        $produk = Produk::create(['nama_produk' => 'Kue B', 'harga_jual' => 5000, 'stok' => 5]);
        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 1]],
            'metode' => 'transfer_bank',
        ])->assertUnprocessable()->assertJsonValidationErrors('metode');

        $this->assertDatabaseCount('transaksi_penjualan', 0);
        Http::assertNothingSent();
    }

    public function test_signature_tidak_valid_ditolak_tanpa_mengubah_order_atau_stok(): void
    {
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'token'], 201)]);
        $produk = Produk::create(['nama_produk' => 'Kue A', 'harga_jual' => 10000, 'stok' => 5]);
        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 1]],
            'metode' => 'qris',
        ])->assertCreated();
        $transaksi = TransaksiPenjualan::firstOrFail();
        $payload = $this->notifikasi($transaksi, 'settlement');
        $payload['signature_key'] = str_repeat('0', 128);

        $this->postJson('/midtrans/callback', $payload)->assertForbidden();
        $this->assertSame('pending', $transaksi->fresh()->payment_status);
        $this->assertSame('5.00', $produk->fresh()->stok);
    }

    public function test_nominal_notifikasi_tidak_cocok_ditolak(): void
    {
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'token'], 201)]);
        $produk = Produk::create(['nama_produk' => 'Kue A', 'harga_jual' => 10000, 'stok' => 5]);
        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 1]],
            'metode' => 'qris',
        ])->assertCreated();
        $transaksi = TransaksiPenjualan::firstOrFail();
        $payload = $this->notifikasi($transaksi, 'settlement');
        $payload['gross_amount'] = '9000.00';
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'SB-Mid-server-test');

        $this->postJson('/midtrans/callback', $payload)->assertStatus(409);
        $this->assertSame('pending', $transaksi->fresh()->payment_status);
        $this->assertSame('5.00', $produk->fresh()->stok);
    }

    public function test_gagal_membuat_snap_menandai_order_gagal_dan_mempertahankan_stok(): void
    {
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['message' => 'Unavailable'], 500)]);
        $produk = Produk::create(['nama_produk' => 'Kue A', 'harga_jual' => 10000, 'stok' => 5]);

        $this->actingAs($this->kasir())->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 1]],
            'metode' => 'qris',
        ])->assertStatus(502);

        $this->assertSame('gagal', TransaksiPenjualan::firstOrFail()->payment_status);
        $this->assertSame('5.00', $produk->fresh()->stok);
    }

    public function test_order_pending_menahan_stok_dan_status_kedaluwarsa_melepasnya(): void
    {
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'token'], 201)]);
        $produk = Produk::create(['nama_produk' => 'Kue A', 'harga_jual' => 10000, 'stok' => 5]);
        $kasir = $this->kasir();
        $this->actingAs($kasir)->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 4]],
            'metode' => 'qris',
        ])->assertCreated();
        $transaksi = TransaksiPenjualan::firstOrFail();

        $this->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 2]],
            'metode' => 'tunai',
        ])->assertStatus(422)->assertJsonValidationErrors('items');

        $this->postJson('/midtrans/callback', $this->notifikasi($transaksi, 'expire', '407'))->assertOk();
        $this->assertSame('kedaluwarsa', $transaksi->fresh()->payment_status);

        $this->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 5]],
            'metode' => 'tunai',
        ])->assertCreated();
        $this->assertSame('0.00', $produk->fresh()->stok);
    }

    public function test_kasir_mendapatkan_token_snap_dari_livewire(): void
    {
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'livewire-token'], 201)]);
        $produk = Produk::create(['nama_produk' => 'Kue A', 'harga_jual' => 10000, 'stok' => 5]);
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)
            ->call('tambah', $produk->id_produk)
            ->set('metode', 'qris')
            ->call('bayar')
            ->assertHasNoErrors()
            ->assertDispatched('midtrans-snap', token: 'livewire-token')
            ->assertSet('snapToken', 'livewire-token');
    }

    public function test_signature_tidak_cocok_tetap_lunas_jika_get_status_api_settlement(): void
    {
        $transaksi = $this->orderPending(2);
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*' => Http::response($this->statusApi($transaksi, 'settlement')),
        ]);
        $payload = $this->notifikasi($transaksi, 'settlement');
        $payload['signature_key'] = str_repeat('a', 128);

        $this->postJson('/midtrans/callback', $payload)->assertOk();

        $this->assertSame('lunas', $transaksi->fresh()->payment_status);
        $this->assertSame('8.00', $transaksi->detailPenjualan()->first()->produk->fresh()->stok);
    }

    public function test_status_api_nominal_berbeda_tidak_melunasi(): void
    {
        $transaksi = $this->orderPending(1);
        $respons = $this->statusApi($transaksi, 'settlement');
        $respons['gross_amount'] = '1.00';
        Http::fake(['https://api.sandbox.midtrans.com/v2/*' => Http::response($respons)]);

        $status = app(\App\Services\MidtransSnapService::class)->sinkronkanStatus($transaksi);

        $this->assertSame('pending', $status);
    }

    public function test_status_api_tanpa_izin_memberi_pesan_jelas(): void
    {
        $transaksi = $this->orderPending(1);
        Http::fake(['https://api.sandbox.midtrans.com/v2/*' => Http::response(['error' => 'Forbidden'], 403)]);

        $this->expectException(\App\Exceptions\MidtransGatewayException::class);
        $this->expectExceptionMessage('Core API: Read');
        app(\App\Services\MidtransSnapService::class)->sinkronkanStatus($transaksi);
    }

    public function test_kasir_langsung_lunas_setelah_snap_selesai(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'tok'], 201),
            'https://api.sandbox.midtrans.com/v2/*' => function (Request $request) {
                $transaksi = TransaksiPenjualan::firstOrFail();

                return Http::response($this->statusApi($transaksi, 'settlement'));
            },
        ]);
        $produk = Produk::create(['nama_produk' => 'Kue A', 'harga_jual' => 10000, 'stok' => 5]);
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)
            ->call('tambah', $produk->id_produk)
            ->set('metode', 'qris')
            ->call('bayar')
            ->call('pembayaranSnapSelesai')
            ->assertDispatched('toast', type: 'success', message: 'Pembayaran '.TransaksiPenjualan::firstOrFail()->nomor_nota.' lunas.');

        $this->assertSame('lunas', TransaksiPenjualan::firstOrFail()->payment_status);
        $this->assertSame('4.00', $produk->fresh()->stok);
    }

    public function test_riwayat_cek_status_melunasi_order_pending(): void
    {
        $transaksi = $this->orderPending(1);
        Http::fake(['https://api.sandbox.midtrans.com/v2/*' => Http::response($this->statusApi($transaksi, 'settlement'))]);
        $this->actingAs($this->pemilik());

        Livewire::test(\App\Livewire\RiwayatTransaksi::class)
            ->call('cekStatus', $transaksi->id_penjualan)
            ->assertDispatched('toast', type: 'success');

        $this->assertSame('lunas', $transaksi->fresh()->payment_status);
    }

    public function test_kasir_membatalkan_order_pending_melepas_stok_dan_mempertahankan_keranjang(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'tok'], 201),
            'https://api.sandbox.midtrans.com/v2/*' => Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."]),
        ]);
        $produk = Produk::create(['nama_produk' => 'Kue A', 'harga_jual' => 10000, 'stok' => 5]);
        $this->actingAs($this->kasir());

        Livewire::test(KasirVisual::class)
            ->call('tambah', $produk->id_produk)
            ->set('metode', 'qris')
            ->call('bayar')
            ->call('batalkanPending')
            ->assertSet('snapToken', null)
            ->assertSet('keranjang', [$produk->id_produk => 1]);

        $this->assertSame('dibatalkan', TransaksiPenjualan::firstOrFail()->payment_status);

        // Stok yang tadinya dicadangkan kini bisa dijual penuh.
        $this->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 5]],
            'metode' => 'tunai',
        ])->assertCreated();
    }

    public function test_batalkan_order_yang_ternyata_sudah_dibayar_menjadi_lunas(): void
    {
        $transaksi = $this->orderPending(1);
        Http::fake(['https://api.sandbox.midtrans.com/v2/*' => Http::response($this->statusApi($transaksi, 'settlement'))]);
        $this->actingAs($this->pemilik());

        Livewire::test(\App\Livewire\RiwayatTransaksi::class)
            ->call('batalkan', $transaksi->id_penjualan)
            ->assertDispatched('toast', type: 'success');

        $this->assertSame('lunas', $transaksi->fresh()->payment_status);
    }

    public function test_order_dibatalkan_yang_dibayar_belakangan_tetap_tercatat_lunas(): void
    {
        $transaksi = $this->orderPending(1);
        Http::fake(['https://api.sandbox.midtrans.com/v2/*' => Http::response(['status_code' => '404'])]);
        app(\App\Services\MidtransSnapService::class)->batalkanPending($transaksi);
        $this->assertSame('dibatalkan', $transaksi->fresh()->payment_status);

        $this->postJson('/midtrans/callback', $this->notifikasi($transaksi->fresh(), 'settlement'))->assertOk();

        $this->assertSame('lunas', $transaksi->fresh()->payment_status);
    }

    public function test_total_riwayat_hanya_menghitung_transaksi_lunas(): void
    {
        $this->orderPending(1);   // Rp 10.000, pending
        $produk = Produk::create(['nama_produk' => 'Kue Tunai', 'harga_jual' => 7000, 'stok' => 5]);
        $this->actingAs($this->pemilik())->postJson('/penjualan', [
            'items' => [['id_produk' => $produk->id_produk, 'kuantitas' => 1]],
            'metode' => 'tunai',
        ])->assertCreated();

        Livewire::test(\App\Livewire\RiwayatTransaksi::class)
            ->assertViewHas('jumlah', 2)
            ->assertViewHas('menunggu', 1)
            ->assertViewHas('total', 7000.0)
            ->assertSee('Menunggu');
    }

    private function orderPending(int $qty): TransaksiPenjualan
    {
        $produk = Produk::create(['nama_produk' => 'Kue Uji', 'harga_jual' => 10000, 'stok' => 10]);

        return app(\App\Services\PenjualanService::class)->buatPending(
            $this->kasir(), [['id_produk' => $produk->id_produk, 'kuantitas' => $qty]], 'qris'
        );
    }

    /**
     * @return array<string,string>
     */
    private function statusApi(TransaksiPenjualan $transaksi, string $status): array
    {
        return [
            'status_code' => '200',
            'order_id' => (string) $transaksi->midtrans_order_id,
            'gross_amount' => number_format((float) $transaksi->total, 2, '.', ''),
            'transaction_status' => $status,
            'fraud_status' => 'accept',
        ];
    }

    /**
     * @return array<string,string>
     */
    private function notifikasi(TransaksiPenjualan $transaksi, string $status, string $statusCode = '200'): array
    {
        $orderId = (string) $transaksi->midtrans_order_id;
        $grossAmount = number_format((float) $transaksi->total, 2, '.', '');

        return [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $orderId.$statusCode.$grossAmount.'SB-Mid-server-test'),
            'transaction_status' => $status,
        ];
    }
}
