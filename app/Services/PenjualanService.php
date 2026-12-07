<?php

namespace App\Services;

use App\Models\DetailPenjualan;
use App\Models\Pembayaran;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transaksi penjualan kasir visual (PRD 6.3). Tidak ada retur (BR-10):
 * transaksi yang sudah tersimpan tidak dapat diubah atau dihapus.
 */
class PenjualanService
{
    public function __construct(private AktivitasLogger $logger)
    {
    }

    /**
     * @param  list<array{id_produk:int,kuantitas:float|int|string}>  $items
     * @return array{transaksi: TransaksiPenjualan, kembalian: float}
     */
    public function catat(User $user, array $items, string $metode, ?float $jumlahBayar = null, float $diskon = 0, float $biayaTambahan = 0, ?string $catatan = null): array
    {
        return DB::transaction(function () use ($user, $items, $metode, $jumlahBayar, $diskon, $biayaTambahan, $catatan) {
            $baris = $this->susunBaris($items);

            $subtotal = round(array_sum(array_column($baris, 'subtotal')), 2);
            $total = round($subtotal - $diskon + $biayaTambahan, 2);

            if ($diskon > $subtotal) {
                throw ValidationException::withMessages(['diskon' => 'Diskon tidak boleh melebihi subtotal.']);
            }

            $jumlahBayar ??= $total;

            if ($metode !== 'tunai' && $jumlahBayar > $total) {
                throw ValidationException::withMessages(['jumlah_bayar' => 'Pembayaran non-tunai tidak boleh melebihi total.']);
            }

            $sekarang = now();

            $transaksi = TransaksiPenjualan::create([
                'id_user' => $user->id_user,
                'tanggal' => $sekarang,
                'nomor_nota' => $this->nomorNota($sekarang),
                'diskon' => $diskon,
                'biaya_tambahan' => $biayaTambahan,
                'total' => $total,
                'catatan' => $catatan,
            ]);

            foreach ($baris as $b) {
                DetailPenjualan::create($b + ['id_penjualan' => $transaksi->id_penjualan]);
            }

            $diterima = min($jumlahBayar, $total);

            Pembayaran::create([
                'id_penjualan' => $transaksi->id_penjualan,
                'metode' => $metode,
                'jumlah' => $diterima,
                'tanggal' => $sekarang,
                'status' => $jumlahBayar >= $total ? 'lunas' : 'belum_lunas',
            ]);

            $this->logger->catat('transaksi_penjualan', $transaksi, ['total' => $total, 'metode' => $metode], null, $user);

            return [
                'transaksi' => $transaksi->load('detailPenjualan.produk', 'pembayaran'),
                'kembalian' => round(max(0, $jumlahBayar - $total), 2),
            ];
        });
    }

    /**
     * Gabungkan produk duplikat (satu produk satu baris), ambil harga dari
     * master produk saat ini, dan hitung subtotal.
     */
    private function susunBaris(array $items): array
    {
        $kuantitas = [];
        foreach ($items as $item) {
            $id = (int) $item['id_produk'];
            $kuantitas[$id] = ($kuantitas[$id] ?? 0) + (float) $item['kuantitas'];
        }

        if ($kuantitas === []) {
            throw ValidationException::withMessages(['items' => 'Transaksi harus memiliki minimal satu produk.']);
        }

        $produk = Produk::whereIn('id_produk', array_keys($kuantitas))->get()->keyBy('id_produk');
        $baris = [];

        foreach ($kuantitas as $id => $qty) {
            $p = $produk->get($id);

            if (! $p) {
                throw ValidationException::withMessages(['items' => "Produk #$id tidak ditemukan."]);
            }
            if ($p->harga_jual === null || (float) $p->harga_jual <= 0) {
                throw ValidationException::withMessages(['items' => "Produk {$p->nama_produk} belum memiliki harga jual."]);
            }
            if ($qty <= 0) {
                throw ValidationException::withMessages(['items' => 'Kuantitas harus lebih dari 0.']);
            }

            $harga = (float) $p->harga_jual;
            $baris[] = [
                'id_produk' => $id,
                'kuantitas' => $qty,
                'harga_satuan' => $harga,
                'subtotal' => round($qty * $harga, 2),
            ];
        }

        return $baris;
    }

    private function nomorNota(\DateTimeInterface $waktu): string
    {
        $prefix = 'NOTA-'.$waktu->format('Ymd').'-';
        $terakhir = TransaksiPenjualan::where('nomor_nota', 'like', $prefix.'%')
            ->lockForUpdate()
            ->max('nomor_nota');

        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
