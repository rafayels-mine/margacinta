<?php

namespace App\Services;

use App\Exceptions\MidtransGatewayException;
use App\Models\TransaksiPenjualan;
use App\Support\Format;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

        $konteks = [
            'order_id' => $data['order_id'],
            'transaction_status' => $data['transaction_status'],
            'status_code' => $data['status_code'],
            'gross_amount' => $data['gross_amount'],
        ];
        Log::info('Notifikasi Midtrans diterima.', $konteks);

        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey);
        if (! hash_equals($expected, strtolower($data['signature_key']))) {
            Log::warning('Signature notifikasi Midtrans tidak cocok; verifikasi lewat Get Status API.', $konteks);
            $this->verifikasiLewatApi($data['order_id'], $konteks);

            return;
        }

        $transaksi = TransaksiPenjualan::where('midtrans_order_id', $data['order_id'])->first();
        if (! $transaksi) {
            Log::warning('Notifikasi Midtrans ditolak: order tidak ditemukan.', $konteks);
            abort(404, 'Order Midtrans tidak ditemukan.');
        }

        $grossAmount = number_format((float) $data['gross_amount'], 2, '.', '');
        $expectedAmount = number_format((float) $transaksi->total, 2, '.', '');
        if (! hash_equals($expectedAmount, $grossAmount)) {
            Log::warning('Notifikasi Midtrans ditolak: nominal berbeda.', $konteks + ['total_transaksi' => $expectedAmount]);
            abort(409, 'Nominal notifikasi Midtrans tidak sesuai dengan transaksi.');
        }

        $this->terapkanStatus($transaksi, $data['transaction_status'], $data['fraud_status'] ?? null, $konteks);
    }

    /**
     * Tanyakan status order langsung ke Midtrans (Get Status API) lalu terapkan.
     * Sumber kebenaran yang tidak bergantung pada webhook; butuh izin Core API: Read.
     *
     * @return string payment_status transaksi setelah sinkronisasi
     */
    public function sinkronkanStatus(TransaksiPenjualan $transaksi): string
    {
        // Order non-lunas (termasuk yang sudah dibatalkan) tetap dicek: bila pelanggan
        // ternyata sudah membayar, uangnya sudah masuk sehingga harus tercatat lunas.
        if ($transaksi->payment_status === 'lunas' || ! $transaksi->midtrans_order_id) {
            return $transaksi->payment_status;
        }

        $serverKey = config('services.midtrans.server_key');
        if (! $serverKey) {
            throw new MidtransGatewayException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $baseUrl = config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
        $orderId = $transaksi->midtrans_order_id;

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->get($baseUrl.'/v2/'.rawurlencode($orderId).'/status');
        } catch (ConnectionException $e) {
            throw new MidtransGatewayException('Midtrans tidak dapat dihubungi untuk cek status.', previous: $e);
        }

        $data = $response->json() ?? [];
        $kode = (string) ($data['status_code'] ?? $response->status());

        if (in_array($kode, ['401', '403'], true) || in_array($response->status(), [401, 403], true)) {
            throw new MidtransGatewayException('Server Key Midtrans tidak punya izin cek status (aktifkan Core API: Read).');
        }
        if ($kode === '404') {
            // Pelanggan belum memilih metode bayar: Midtrans belum punya transaksinya.
            return $transaksi->payment_status;
        }
        if (! $response->successful() || ($data['order_id'] ?? null) !== $orderId || ! isset($data['transaction_status'])) {
            throw new MidtransGatewayException('Respons cek status Midtrans tidak valid.');
        }

        $konteks = ['order_id' => $orderId, 'transaction_status' => $data['transaction_status'], 'sumber' => 'get_status_api'];
        $grossAmount = number_format((float) ($data['gross_amount'] ?? 0), 2, '.', '');
        $expectedAmount = number_format((float) $transaksi->total, 2, '.', '');
        if (! hash_equals($expectedAmount, $grossAmount)) {
            Log::warning('Status Midtrans diabaikan: nominal berbeda.', $konteks + ['gross_amount' => $grossAmount, 'total_transaksi' => $expectedAmount]);

            return $transaksi->payment_status;
        }

        $this->terapkanStatus($transaksi, $data['transaction_status'], $data['fraud_status'] ?? null, $konteks);

        return $transaksi->fresh()->payment_status;
    }

    /**
     * Batalkan order pending agar stok yang dicadangkan dilepas. Status dicek ke
     * Midtrans dulu: order yang ternyata sudah dibayar ditandai lunas, bukan dibatalkan.
     *
     * @return string payment_status akhir
     */
    public function batalkanPending(TransaksiPenjualan $transaksi): string
    {
        if ($transaksi->payment_status !== 'pending') {
            return $transaksi->payment_status;
        }

        try {
            $status = $this->sinkronkanStatus($transaksi);
        } catch (MidtransGatewayException $e) {
            report($e);
            $status = $transaksi->fresh()->payment_status;
        }

        if ($status !== 'pending') {
            return $status;
        }

        $this->penjualan->tandaiGagalMidtrans($transaksi->id_penjualan, 'dibatalkan');
        Log::info('Order Midtrans dibatalkan dari aplikasi.', ['order_id' => $transaksi->midtrans_order_id]);

        return 'dibatalkan';
    }

    private function verifikasiLewatApi(string $orderId, array $konteks): void
    {
        $transaksi = TransaksiPenjualan::where('midtrans_order_id', $orderId)->first();
        if (! $transaksi) {
            abort(403, 'Signature Midtrans tidak valid.');
        }

        try {
            $this->sinkronkanStatus($transaksi);
        } catch (MidtransGatewayException $e) {
            Log::warning('Notifikasi Midtrans ditolak: signature tidak cocok dan cek status gagal.', $konteks + ['alasan' => $e->getMessage()]);
            abort(403, 'Signature Midtrans tidak valid.');
        }
    }

    private function terapkanStatus(TransaksiPenjualan $transaksi, string $status, ?string $fraudStatus, array $konteks): void
    {
        if ($status === 'settlement' || ($status === 'capture' && $fraudStatus === 'accept')) {
            try {
                $this->penjualan->tandaiLunasMidtrans($transaksi->id_penjualan);
            } catch (ValidationException $e) {
                Log::error('Pembayaran Midtrans lunas gagal diproses.', $konteks + ['alasan' => $e->getMessage()]);
                throw $e;
            }
            Log::info('Transaksi Midtrans ditandai lunas.', $konteks);

            return;
        }

        if ($status === 'expire') {
            $this->penjualan->tandaiGagalMidtrans($transaksi->id_penjualan, 'kedaluwarsa');
        } elseif (in_array($status, ['deny', 'cancel'], true)) {
            $this->penjualan->tandaiGagalMidtrans($transaksi->id_penjualan, 'gagal');
        }
    }
}
