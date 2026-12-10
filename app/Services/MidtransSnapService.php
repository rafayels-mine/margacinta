<?php

namespace App\Services;

use App\Exceptions\MidtransGatewayException;
use App\Models\TransaksiPenjualan;
use App\Support\Format;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class MidtransSnapService
{
    public function __construct(private PenjualanService $penjualan)
    {
    }

    public function buatSnapToken(TransaksiPenjualan $transaksi): string
    {
        if ($transaksi->snap_token) {
            return $transaksi->snap_token;
        }

        $serverKey = config('services.midtrans.server_key');
        $clientKey = config('services.midtrans.client_key');
        if (! $serverKey || ! $clientKey) {
            $this->penjualan->tandaiGagalMidtrans($transaksi->id_penjualan, 'gagal');
            throw new MidtransGatewayException('Midtrans belum dikonfigurasi. Isi key Sandbox di environment server.');
        }

        $grossAmount = (int) round((float) $transaksi->total);
        if ($grossAmount <= 0 || abs((float) $transaksi->total - $grossAmount) > 0.00001) {
            throw ValidationException::withMessages(['items' => 'Total pembayaran Midtrans harus berupa Rupiah bulat dan lebih dari Rp 0.']);
        }

        $transaksi->loadMissing('detailPenjualan.produk');
        $itemDetails = [];
        foreach ($transaksi->detailPenjualan as $detail) {
            $itemDetails[] = [
                'id' => (string) $detail->id_produk,
                'price' => (int) round((float) $detail->subtotal),
                'quantity' => 1,
                'name' => mb_substr($detail->produk->nama_produk.' x'.Format::angka($detail->kuantitas, 2), 0, 50),
            ];
        }

        if ((float) $transaksi->diskon > 0) {
            $itemDetails[] = ['id' => 'diskon', 'price' => -(int) round((float) $transaksi->diskon), 'quantity' => 1, 'name' => 'Diskon'];
        }
        if ((float) $transaksi->biaya_tambahan > 0) {
            $itemDetails[] = ['id' => 'biaya-tambahan', 'price' => (int) round((float) $transaksi->biaya_tambahan), 'quantity' => 1, 'name' => 'Biaya tambahan'];
        }

        $jumlahRincian = array_sum(array_map(fn ($item) => $item['price'] * $item['quantity'], $itemDetails));
        $penyesuaian = $grossAmount - $jumlahRincian;
        if ($penyesuaian !== 0) {
            $itemDetails[] = ['id' => 'penyesuaian', 'price' => $penyesuaian, 'quantity' => 1, 'name' => 'Penyesuaian pembulatan'];
        }

        $baseUrl = config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->post($baseUrl.'/snap/v1/transactions', [
                    'transaction_details' => [
                        'order_id' => $transaksi->midtrans_order_id,
                        'gross_amount' => $grossAmount,
                    ],
                    'item_details' => $itemDetails,
                    'enabled_payments' => $transaksi->pembayaran->first()?->metode === 'qris'
                        ? ['gopay', 'other_qris']
                        : ['bank_transfer'],
                ])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            $this->penjualan->tandaiGagalMidtrans($transaksi->id_penjualan, 'gagal');
            throw new MidtransGatewayException('Midtrans tidak dapat membuat sesi pembayaran saat ini.', previous: $e);
        }

        $token = $response->json('token');
        if (! is_string($token) || $token === '') {
            $this->penjualan->tandaiGagalMidtrans($transaksi->id_penjualan, 'gagal');
            throw new MidtransGatewayException('Midtrans mengembalikan respons tanpa token pembayaran.');
        }

        $transaksi->update(['snap_token' => $token]);

        return $token;
    }

    /**
     * Validasi notifikasi sebelum menerapkan perubahan status yang idempoten.
     *
     * @param  array{order_id:string,status_code:string,gross_amount:string,signature_key:string,transaction_status:string,fraud_status?:string|null}  $data
     */
    public function tanganiNotifikasi(array $data): void
    {
        $serverKey = config('services.midtrans.server_key');
        if (! $serverKey) {
            throw new MidtransGatewayException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey);
        if (! hash_equals($expected, strtolower($data['signature_key']))) {
            abort(403, 'Signature Midtrans tidak valid.');
        }

        $transaksi = TransaksiPenjualan::where('midtrans_order_id', $data['order_id'])->firstOrFail();
        $grossAmount = number_format((float) $data['gross_amount'], 2, '.', '');
        $expectedAmount = number_format((float) $transaksi->total, 2, '.', '');
        if (! hash_equals($expectedAmount, $grossAmount)) {
            abort(409, 'Nominal notifikasi Midtrans tidak sesuai dengan transaksi.');
        }

        $status = $data['transaction_status'];
        if ($status === 'settlement' || ($status === 'capture' && ($data['fraud_status'] ?? null) === 'accept')) {
            $this->penjualan->tandaiLunasMidtrans($transaksi->id_penjualan);

            return;
        }

        if ($status === 'expire') {
            $this->penjualan->tandaiGagalMidtrans($transaksi->id_penjualan, 'kedaluwarsa');
        } elseif (in_array($status, ['deny', 'cancel'], true)) {
            $this->penjualan->tandaiGagalMidtrans($transaksi->id_penjualan, 'gagal');
        }
    }
}
