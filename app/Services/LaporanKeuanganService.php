<?php

namespace App\Services;

use App\Models\DetailPenjualan;
use App\Models\Hpp;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PencatatanBiaya;
use App\Models\TransaksiPenjualan;
use Carbon\Carbon;

/**
 * Ringkasan keuangan: pemasukan, pengeluaran, laba kotor, arus kas, dan tren harian.
 */
class LaporanKeuanganService
{
    /** @return array<string,mixed> */
    public function ringkasan(string $mulai, string $sampai): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($sampai)->endOfDay();

        $penjualan = (float) TransaksiPenjualan::whereBetween('tanggal', [$awal, $akhir])->sum('total');
        $transaksi = TransaksiPenjualan::whereBetween('tanggal', [$awal, $akhir])->count();
        $pemasukan = (float) Pembayaran::whereBetween('tanggal', [$awal, $akhir])->sum('jumlah');
        $biaya = (float) PencatatanBiaya::whereBetween('tanggal', [$awal, $akhir])->sum('jumlah');
        $pembelian = (float) Pembelian::whereBetween('tanggal', [$awal, $akhir])->sum('total');
        [$hppPerHari, $tanpaHpp] = $this->hppTerjual($awal, $akhir);
        $hppTerjual = round(array_sum($hppPerHari), 2);

        $pengeluaran = round($biaya + $pembelian, 2);

        return [
            'periode' => ['mulai' => $awal->toDateString(), 'sampai' => $akhir->toDateString()],
            'penjualan' => round($penjualan, 2),
            'jumlah_transaksi' => $transaksi,
            'pemasukan_kas' => round($pemasukan, 2),
            'biaya_operasional' => round($biaya, 2),
            'pembelian_bahan' => round($pembelian, 2),
            'total_pengeluaran' => $pengeluaran,
            'hpp_terjual' => $hppTerjual,
            'laba_kotor' => round($penjualan - $hppTerjual, 2),
            'arus_kas_bersih' => round($pemasukan - $pengeluaran, 2),
            'produk_tanpa_hpp' => $tanpaHpp,
        ];
    }

    /**
     * Tren harian untuk grafik. Per hari:
     *  - penjualan   : total transaksi
     *  - pengeluaran : biaya operasional + pembelian bahan
     *  - laba        : penjualan - HPP barang terjual - biaya operasional
     *                  (pembelian bahan tidak dikurangkan lagi karena sudah tercermin di HPP)
     *  - transaksi   : jumlah transaksi
     *
     * @return array{labels: list<string>, tanggal: list<string>, penjualan: list<float>, pengeluaran: list<float>, laba: list<float>, transaksi: list<int>}
     */
    public function tren(string $mulai, string $sampai): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($sampai)->endOfDay();

        $jual = TransaksiPenjualan::whereBetween('tanggal', [$awal, $akhir])->get(['tanggal', 'total'])
            ->groupBy(fn ($t) => $t->tanggal->toDateString());
        $biaya = PencatatanBiaya::whereBetween('tanggal', [$awal, $akhir])->get(['tanggal', 'jumlah'])
            ->groupBy(fn ($t) => $t->tanggal->toDateString());
        $beli = Pembelian::whereBetween('tanggal', [$awal, $akhir])->get(['tanggal', 'total'])
            ->groupBy(fn ($t) => $t->tanggal->toDateString());
        [$hppPerHari] = $this->hppTerjual($awal, $akhir);

        $hasil = ['labels' => [], 'tanggal' => [], 'penjualan' => [], 'pengeluaran' => [], 'laba' => [], 'transaksi' => []];
        $pendek = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $hari = max(1, $awal->diffInDays($akhir->copy()->startOfDay()) + 1);

        for ($d = $awal->copy(); $d->lte($akhir); $d->addDay()) {
            $k = $d->toDateString();
            $p = (float) ($jual[$k] ?? collect())->sum('total');
            $b = (float) ($biaya[$k] ?? collect())->sum('jumlah');
            $m = (float) ($beli[$k] ?? collect())->sum('total');

            $hasil['labels'][] = $hari <= 7 ? $pendek[$d->dayOfWeek] : $d->format('d/m');
            $hasil['tanggal'][] = $k;
            $hasil['penjualan'][] = round($p, 2);
            $hasil['pengeluaran'][] = round($b + $m, 2);
            $hasil['laba'][] = round($p - ($hppPerHari[$k] ?? 0) - $b, 2);
            $hasil['transaksi'][] = ($jual[$k] ?? collect())->count();
        }

        return $hasil;
    }

    /**
     * HPP barang terjual = kuantitas x HPP per unit terbaru pada/ sebelum
     * tanggal transaksi. Produk tanpa catatan HPP dilaporkan terpisah.
     *
     * @return array{0: array<string,float>, 1: list<int>}  [total per tanggal, produk tanpa HPP]
     */
    private function hppTerjual(Carbon $awal, Carbon $akhir): array
    {
        $detail = DetailPenjualan::query()
            ->join('transaksi_penjualan as t', 't.id_penjualan', '=', 'detail_penjualan.id_penjualan')
            ->whereBetween('t.tanggal', [$awal, $akhir])
            ->get(['detail_penjualan.id_produk', 'detail_penjualan.kuantitas', 't.tanggal']);

        $perHari = [];
        $tanpa = [];

        foreach ($detail as $d) {
            $tgl = Carbon::parse($d->tanggal)->toDateString();
            $hpp = Hpp::where('id_produk', $d->id_produk)
                ->whereDate('tanggal', '<=', $tgl)
                ->latest('tanggal')->latest('id_hpp')
                ->value('hpp_per_unit');

            if ($hpp === null) {
                $tanpa[$d->id_produk] = $d->id_produk;

                continue;
            }

            $perHari[$tgl] = ($perHari[$tgl] ?? 0) + (float) $d->kuantitas * (float) $hpp;
        }

        return [array_map(fn ($v) => round($v, 2), $perHari), array_values($tanpa)];
    }
}
