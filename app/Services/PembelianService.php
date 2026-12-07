<?php

namespace App\Services;

use App\Models\BahanBaku;
use App\Models\DetailPembelian;
use App\Models\Pembelian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pembelian bahan baku. Setiap pembelian menambah stok dan memperbarui harga
 * beli terbaru bahan (BR-05) sehingga HPP berikutnya memakai harga baru;
 * catatan HPP lama tidak berubah (BR-06).
 */
class PembelianService
{
    public function __construct(private AktivitasLogger $logger)
    {
    }

    /**
     * @param  list<array{id_bahan:int,kuantitas:float|int|string,harga_satuan:float|int|string}>  $items
     */
    public function catat(User $user, array $items, ?string $pemasok = null, ?string $nomorReferensi = null, ?string $tanggal = null, ?string $catatan = null): Pembelian
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Pembelian harus memiliki minimal satu bahan.']);
        }

        return DB::transaction(function () use ($user, $items, $pemasok, $nomorReferensi, $tanggal, $catatan) {
            $pembelian = Pembelian::create([
                'id_user' => $user->id_user,
                'tanggal' => $tanggal ?? now(),
                'pemasok' => $pemasok,
                'nomor_referensi' => $nomorReferensi,
                'total' => 0,
                'catatan' => $catatan,
            ]);

            $total = 0.0;

            foreach ($items as $item) {
                $qty = (float) $item['kuantitas'];
                $harga = (float) $item['harga_satuan'];

                if ($qty <= 0 || $harga < 0) {
                    throw ValidationException::withMessages(['items' => 'Kuantitas harus > 0 dan harga tidak boleh negatif.']);
                }

                $bahan = BahanBaku::lockForUpdate()->find($item['id_bahan']);
                if (! $bahan) {
                    throw ValidationException::withMessages(['items' => "Bahan #{$item['id_bahan']} tidak ditemukan."]);
                }

                $subtotal = round($qty * $harga, 2);
                $total += $subtotal;

                DetailPembelian::create([
                    'id_pembelian' => $pembelian->id_pembelian,
                    'id_bahan' => $bahan->id_bahan,
                    'kuantitas' => $qty,
                    'harga_satuan' => $harga,
                    'subtotal' => $subtotal,
                ]);

                $lama = $bahan->harga_beli;
                $bahan->increment('stok', $qty);
                $bahan->update(['harga_beli' => $harga]);

                if ((float) $lama !== $harga) {
                    $this->logger->catat('perubahan_harga_bahan', $bahan, [
                        'harga_beli' => ['dari' => $lama, 'ke' => $harga],
                    ], 'Dari pembelian', $user);
                }
            }

            $pembelian->update(['total' => round($total, 2)]);
            $this->logger->catat('pembelian_bahan', $pembelian, ['total' => round($total, 2)], null, $user);

            return $pembelian->load('detail.bahanBaku');
        });
    }
}
