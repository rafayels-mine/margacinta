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
        if ($metode !== 'tunai') {
            throw ValidationException::withMessages(['metode' => 'Pembayaran non-tunai harus melalui Midtrans Snap.']);
        }

        return DB::transaction(function () use ($user, $items, $metode, $jumlahBayar, $diskon, $biayaTambahan, $catatan) {
            $baris = $this->susunBaris($items);
            $subtotal = round(array_sum(array_column($baris, 'subtotal')), 2);
            $total = round($subtotal - $diskon + $biayaTambahan, 2);

            if ($diskon > $subtotal) {
                throw ValidationException::withMessages(['diskon' => 'Diskon tidak boleh melebihi subtotal.']);
            }

            $jumlahBayar ??= $total;
            if ($jumlahBayar < $total) {
                throw ValidationException::withMessages(['jumlah_bayar' => 'Uang diterima belum mencukupi total transaksi.']);
            }

            $sekarang = now();
            $nota = $this->nomorNota($sekarang);

            $transaksi = TransaksiPenjualan::create([
                'id_user' => $user->id_user,
                'tanggal' => $sekarang,
                'nomor_nota' => $nota,
                'diskon' => $diskon,
                'biaya_tambahan' => $biayaTambahan,
                'total' => $total,
                'catatan' => $catatan,
                'payment_status' => 'lunas',
                'paid_at' => $sekarang,
            ]);

            foreach ($baris as $b) {
                DetailPenjualan::create($b + ['id_penjualan' => $transaksi->id_penjualan]);
            }

            $this->kurangiStok($baris);

            Pembayaran::create([
                'id_penjualan' => $transaksi->id_penjualan,
                'metode' => $metode,
                'jumlah' => $total,
                'tanggal' => $sekarang,
                'status' => 'lunas',
            ]);

            $this->logger->catat('transaksi_penjualan', $transaksi, ['total' => $total, 'metode' => $metode], null, $user);

            return [
                'transaksi' => $transaksi->load('detailPenjualan.produk', 'pembayaran'),
                'kembalian' => round(max(0, $jumlahBayar - $total), 2),
            ];
        });
    }

    /**
     * Simpan order non-tunai sebagai pending tanpa mengurangi stok fisik.
     */
    public function buatPending(User $user, array $items, string $metode, ?float $jumlahBayar = null, float $diskon = 0, float $biayaTambahan = 0, ?string $catatan = null): TransaksiPenjualan
    {
        if (! in_array($metode, ['transfer_bank', 'qris'], true)) {
            throw ValidationException::withMessages(['metode' => 'Metode pembayaran gateway tidak valid.']);
        }

        return DB::transaction(function () use ($user, $items, $metode, $jumlahBayar, $diskon, $biayaTambahan, $catatan) {
            $baris = $this->susunBaris($items);
            $subtotal = round(array_sum(array_column($baris, 'subtotal')), 2);

            if ($diskon > $subtotal) {
                throw ValidationException::withMessages(['diskon' => 'Diskon tidak boleh melebihi subtotal.']);
            }

            $total = round($subtotal - $diskon + $biayaTambahan, 2);
            if ($total <= 0) {
                throw ValidationException::withMessages(['items' => 'Total pembayaran harus lebih dari Rp 0.']);
            }
            if (abs($total - round($total)) > 0.00001) {
                throw ValidationException::withMessages(['items' => 'Pembayaran Midtrans harus menggunakan nominal Rupiah bulat.']);
            }
            if ($jumlahBayar !== null && $jumlahBayar > $total) {
                throw ValidationException::withMessages(['jumlah_bayar' => 'Pembayaran non-tunai tidak boleh melebihi total.']);
            }

            $sekarang = now();
            $nota = $this->nomorNota($sekarang);
            $transaksi = TransaksiPenjualan::create([
                'id_user' => $user->id_user,
                'tanggal' => $sekarang,
                'nomor_nota' => $nota,
                'diskon' => $diskon,
                'biaya_tambahan' => $biayaTambahan,
                'total' => $total,
                'catatan' => $catatan,
                'payment_status' => 'pending',
                'midtrans_order_id' => $nota,
            ]);

            foreach ($baris as $b) {
                DetailPenjualan::create($b + ['id_penjualan' => $transaksi->id_penjualan]);
            }

            Pembayaran::create([
                'id_penjualan' => $transaksi->id_penjualan,
                'metode' => $metode,
                'jumlah' => 0,
                'tanggal' => $sekarang,
                'status' => 'belum_lunas',
            ]);

            $this->logger->catat('transaksi_penjualan', $transaksi, ['total' => $total, 'metode' => $metode, 'payment_status' => 'pending'], null, $user);

            return $transaksi->load('detailPenjualan.produk', 'pembayaran');
        });
    }

    public function tandaiLunasMidtrans(int $idPenjualan): void
    {
        DB::transaction(function () use ($idPenjualan) {
            $transaksi = TransaksiPenjualan::whereKey($idPenjualan)->lockForUpdate()->firstOrFail();
            if ($transaksi->payment_status === 'lunas') {
                return;
            }

            $detail = $transaksi->detailPenjualan()->get();
            $ids = $detail->pluck('id_produk')->all();
            $produk = Produk::whereIn('id_produk', $ids)->orderBy('id_produk')->lockForUpdate()->get()->keyBy('id_produk');
            $dipesan = $this->stokDipesan($ids, $idPenjualan);

            foreach ($detail as $baris) {
                $p = $produk->get($baris->id_produk);
                $tersedia = (float) ($p?->stok ?? 0) - (float) ($dipesan[$baris->id_produk] ?? 0);
                if (! $p || $tersedia + 0.00001 < (float) $baris->kuantitas) {
                    throw ValidationException::withMessages(['items' => 'Stok tidak cukup untuk menyelesaikan pembayaran Midtrans.']);
                }
            }

            foreach ($detail as $baris) {
                $p = $produk->get($baris->id_produk);
                $p->stok = round((float) $p->stok - (float) $baris->kuantitas, 2);
                $p->save();
            }

            $transaksi->update(['payment_status' => 'lunas', 'paid_at' => now()]);
            $transaksi->pembayaran()->update([
                'jumlah' => $transaksi->total,
                'tanggal' => now(),
                'status' => 'lunas',
            ]);
            $this->logger->catat('pembayaran_midtrans', $transaksi, ['payment_status' => 'lunas'], null, $transaksi->user);
        });
    }

    public function tandaiGagalMidtrans(int $idPenjualan, string $status): void
    {
        if (! in_array($status, ['gagal', 'kedaluwarsa', 'dibatalkan'], true)) {
            throw new \InvalidArgumentException('Status pembayaran Midtrans tidak valid.');
        }

        DB::transaction(function () use ($idPenjualan, $status) {
            $transaksi = TransaksiPenjualan::whereKey($idPenjualan)->lockForUpdate()->firstOrFail();
            if ($transaksi->payment_status !== 'pending') {
                return;
            }

            $transaksi->update(['payment_status' => $status]);
            $transaksi->pembayaran()->update(['catatan' => 'Status Midtrans: '.$status]);
            $this->logger->catat('pembayaran_midtrans', $transaksi, ['payment_status' => $status], null, $transaksi->user);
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

        $produk = Produk::whereIn('id_produk', array_keys($kuantitas))
            ->orderBy('id_produk')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_produk');
        $dipesan = $this->stokDipesan(array_keys($kuantitas));
        $baris = [];

        foreach ($kuantitas as $id => $qty) {
            $p = $produk->get($id);

            if (! $p) {
                throw ValidationException::withMessages(['items' => "Produk #$id tidak ditemukan."]);
            }
            if (! $p->is_active) {
                throw ValidationException::withMessages(['items' => "Produk {$p->nama_produk} tidak aktif."]);
            }
            if ($p->harga_jual === null || (float) $p->harga_jual <= 0) {
                throw ValidationException::withMessages(['items' => "Produk {$p->nama_produk} belum memiliki harga jual."]);
            }
            if ($qty <= 0) {
                throw ValidationException::withMessages(['items' => 'Kuantitas harus lebih dari 0.']);
            }
            if (abs($qty - round($qty, 2)) > 0.00001) {
                throw ValidationException::withMessages(['items' => 'Kuantitas maksimal menggunakan dua angka desimal.']);
            }
            $tersedia = (float) $p->stok - (float) ($dipesan[$id] ?? 0);
            if ($tersedia + 0.00001 < $qty) {
                throw ValidationException::withMessages(['items' => "Stok {$p->nama_produk} tidak mencukupi."]);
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

    private function kurangiStok(array $baris): void
    {
        foreach ($baris as $item) {
            $produk = Produk::whereKey($item['id_produk'])->lockForUpdate()->firstOrFail();
            $produk->stok = round((float) $produk->stok - (float) $item['kuantitas'], 2);
            $produk->save();
        }
    }

    private function stokDipesan(array $idProduk, ?int $kecualiPenjualan = null)
    {
        if ($idProduk === []) {
            return collect();
        }

        return DB::table('detail_penjualan')
            ->join('transaksi_penjualan', 'transaksi_penjualan.id_penjualan', '=', 'detail_penjualan.id_penjualan')
            ->whereIn('detail_penjualan.id_produk', $idProduk)
            ->where('transaksi_penjualan.payment_status', 'pending')
            ->when($kecualiPenjualan, fn ($q) => $q->where('transaksi_penjualan.id_penjualan', '!=', $kecualiPenjualan))
            ->selectRaw('detail_penjualan.id_produk, SUM(detail_penjualan.kuantitas) as jumlah')
            ->groupBy('detail_penjualan.id_produk')
            ->pluck('jumlah', 'detail_penjualan.id_produk');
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
