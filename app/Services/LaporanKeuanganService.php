<?php

namespace App\Services;

use App\Models\DetailPenjualan;
use App\Models\Hpp;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PencatatanBiaya;
use App\Models\TransaksiPenjualan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan keuangan: pemasukan, pengeluaran, laba kotor, arus kas, dan tren harian.
 */
class LaporanKeuanganService
{
    /** @return array<string,mixed> */
    public function ringkasan(string $mulai, string $sampai, ?string $metode = null, bool $labaBerdasarkanPengeluaran = false): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($sampai)->endOfDay();

        $penjualanQuery = $this->transaksiLunas($awal, $akhir, $metode);
        $penjualan = (float) (clone $penjualanQuery)->sum('total');
        $transaksi = (clone $penjualanQuery)->count();
        $pembayaranQuery = Pembayaran::query()
            ->where('status', 'lunas')
            ->whereHas('transaksiPenjualan', fn (Builder $q) => $q
                ->where('payment_status', 'lunas')
                ->whereBetween('tanggal', [$awal, $akhir])
                ->when($metode, fn (Builder $query) => $query->whereHas('pembayaran', fn (Builder $payment) => $payment->where('metode', $metode))));
        $pemasukan = (float) (clone $pembayaranQuery)->sum('jumlah');
        $rincianMetode = collect(['tunai', 'qris'])
            ->mapWithKeys(fn (string $nama) => [$nama => ['jumlah_transaksi' => 0, 'total' => 0.0]]);
        foreach ((clone $pembayaranQuery)
            ->select('metode', DB::raw('COUNT(DISTINCT pembayaran.id_penjualan) as jumlah_transaksi'), DB::raw('SUM(jumlah) as total'))
            ->groupBy('metode')
            ->get() as $pembayaran) {
            if ($rincianMetode->has($pembayaran->metode)) {
                $rincianMetode[$pembayaran->metode] = [
                    'jumlah_transaksi' => (int) $pembayaran->getAttribute('jumlah_transaksi'),
                    'total' => round((float) $pembayaran->getAttribute('total'), 2),
                ];
            }
        }
        $biaya = (float) PencatatanBiaya::whereBetween('tanggal', [$awal, $akhir])->sum('jumlah');
        $pembelian = (float) Pembelian::whereBetween('tanggal', [$awal, $akhir])->sum('total');
        [$hppPerHari, $tanpaHpp] = $this->hppTerjual($awal, $akhir, $metode);
        $hppTerjual = round(array_sum($hppPerHari), 2);

        $pengeluaran = round($biaya + $pembelian, 2);
        $produkTerlaris = $this->produkTerlaris($awal, $akhir, $metode);

        return [
            'periode' => ['mulai' => $awal->toDateString(), 'sampai' => $akhir->toDateString()],
            'metode' => $metode,
            'penjualan' => round($penjualan, 2),
            'jumlah_transaksi' => $transaksi,
            'rata_rata_transaksi' => $transaksi > 0 ? round($penjualan / $transaksi, 2) : 0,
            'pemasukan_kas' => round($pemasukan, 2),
            'rincian_metode' => $rincianMetode->all(),
            'biaya_operasional' => round($biaya, 2),
            'pembelian_bahan' => round($pembelian, 2),
            'total_pengeluaran' => $pengeluaran,
            'hpp_terjual' => $hppTerjual,
            'laba_kotor' => round($labaBerdasarkanPengeluaran ? $penjualan - $pengeluaran : $penjualan - $hppTerjual, 2),
            'arus_kas_bersih' => round($pemasukan - $pengeluaran, 2),
            'produk_tanpa_hpp' => $tanpaHpp,
            'produk_terlaris' => $produkTerlaris,
        ];
    }

    /**
     * Tren harian untuk grafik. Per hari:
     *  - penjualan   : total transaksi
     *  - pengeluaran : biaya operasional + pembelian bahan
     *  - laba        : penjualan - biaya operasional - pembelian bahan
     *  - transaksi   : jumlah transaksi
     *
     * @return array{labels: list<string>, tanggal: list<string>, penjualan: list<float>, pengeluaran: list<float>, laba: list<float>, transaksi: list<int>}
     */
    public function tren(string $mulai, string $sampai, ?string $metode = null, bool $labaBerdasarkanPengeluaran = false): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($sampai)->endOfDay();

        $jual = $this->transaksiLunas($awal, $akhir, $metode)->get(['tanggal', 'total'])
            ->groupBy(fn ($t) => $t->tanggal->toDateString());
        $biaya = PencatatanBiaya::whereBetween('tanggal', [$awal, $akhir])->get(['tanggal', 'jumlah'])
            ->groupBy(fn ($t) => $t->tanggal->toDateString());
        $beli = Pembelian::whereBetween('tanggal', [$awal, $akhir])->get(['tanggal', 'total'])
            ->groupBy(fn ($t) => $t->tanggal->toDateString());
        $hppPerHari = $labaBerdasarkanPengeluaran ? [] : $this->hppTerjual($awal, $akhir, $metode)[0];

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
            $hasil['laba'][] = round($labaBerdasarkanPengeluaran ? $p - $b - $m : $p - ($hppPerHari[$k] ?? 0) - $b, 2);
            $hasil['transaksi'][] = ($jual[$k] ?? collect())->count();
        }

        return $hasil;
    }

    /**
     * Laporan arus kas metode langsung. Saldo awal = akumulasi kas masuk
     * dikurangi kas keluar sebelum periode. Aplikasi belum mencatat aset
     * tetap maupun modal/pinjaman, sehingga investasi dan pendanaan bernilai 0.
     *
     * @return array<string,mixed>
     */
    public function arusKas(string $mulai, string $sampai): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($sampai)->endOfDay();

        $saldoAwal = (float) $this->kasMasuk(null, $awal->copy()->subSecond())->sum('jumlah')
            - (float) Pembelian::where('tanggal', '<', $awal)->sum('total')
            - (float) PencatatanBiaya::where('tanggal', '<', $awal)->sum('jumlah');

        $penerimaan = $this->kasMasuk($awal, $akhir)
            ->select('metode', DB::raw('SUM(jumlah) as total'))
            ->groupBy('metode')
            ->pluck('total', 'metode');

        $operasional = [];
        foreach (['tunai' => 'Penerimaan Penjualan Tunai', 'qris' => 'Penerimaan Penjualan QRIS'] as $metode => $label) {
            $operasional[] = ['akun' => $label, 'jumlah' => round((float) ($penerimaan[$metode] ?? 0), 2)];
        }
        $lainnya = $penerimaan->except(['tunai', 'qris'])->sum();
        if ($lainnya > 0) {
            $operasional[] = ['akun' => 'Penerimaan Penjualan Lainnya', 'jumlah' => round((float) $lainnya, 2)];
        }
        $operasional[] = ['akun' => 'Pembelian Bahan Baku', 'jumlah' => -round((float) Pembelian::whereBetween('tanggal', [$awal, $akhir])->sum('total'), 2)];

        $biaya = PencatatanBiaya::query()
            ->join('biaya_overhead as o', 'o.id_overhead', '=', 'pencatatan_biaya.id_overhead')
            ->whereBetween('pencatatan_biaya.tanggal', [$awal, $akhir])
            ->select('o.nama', DB::raw('SUM(pencatatan_biaya.jumlah) as total'))
            ->groupBy('o.nama')
            ->orderBy('o.nama')
            ->get();
        foreach ($biaya as $b) {
            $operasional[] = ['akun' => 'Biaya '.$b->nama, 'jumlah' => -round((float) $b->getAttribute('total'), 2)];
        }

        $totalOperasional = round(array_sum(array_column($operasional, 'jumlah')), 2);
        $totalInvestasi = 0.0;
        $totalPendanaan = 0.0;
        $pergerakan = round($totalOperasional + $totalInvestasi + $totalPendanaan, 2);

        return [
            'periode' => ['mulai' => $awal->toDateString(), 'sampai' => $akhir->toDateString()],
            'saldo_awal' => round($saldoAwal, 2),
            'operasional' => $operasional,
            'total_operasional' => $totalOperasional,
            'investasi' => [],
            'total_investasi' => $totalInvestasi,
            'pendanaan' => [],
            'total_pendanaan' => $totalPendanaan,
            'pergerakan_bersih' => $pergerakan,
            'saldo_akhir' => round($saldoAwal + $pergerakan, 2),
        ];
    }

    /** Pembayaran lunas dari transaksi lunas, berdasarkan tanggal transaksi. */
    private function kasMasuk(?Carbon $awal, Carbon $akhir): Builder
    {
        return Pembayaran::query()
            ->where('status', 'lunas')
            ->whereHas('transaksiPenjualan', fn (Builder $q) => $q
                ->where('payment_status', 'lunas')
                ->when($awal, fn (Builder $q) => $q->where('tanggal', '>=', $awal))
                ->where('tanggal', '<=', $akhir));
    }

    public function daftarTransaksi(string $mulai, string $sampai, ?string $metode = null, bool $paginate = true)
    {
        $query = $this->transaksiLunas(
            Carbon::parse($mulai)->startOfDay(),
            Carbon::parse($sampai)->endOfDay(),
            $metode,
        )->with(['pembayaran', 'detailPenjualan.produk'])
            ->latest('tanggal')
            ->latest('id_penjualan');

        return $paginate ? $query->paginate(10) : $query->get();
    }

    private function produkTerlaris(Carbon $awal, Carbon $akhir, ?string $metode): array
    {
        return DetailPenjualan::query()
            ->join('transaksi_penjualan as t', 't.id_penjualan', '=', 'detail_penjualan.id_penjualan')
            ->join('produk as p', 'p.id_produk', '=', 'detail_penjualan.id_produk')
            ->where('t.payment_status', 'lunas')
            ->whereBetween('t.tanggal', [$awal, $akhir])
            ->when($metode, fn (Builder $q) => $q->whereExists(fn ($payment) => $payment
                ->selectRaw('1')
                ->from('pembayaran as p_filter')
                ->whereColumn('p_filter.id_penjualan', 't.id_penjualan')
                ->where('p_filter.status', 'lunas')
                ->where('p_filter.metode', $metode)))
            ->select(
                'p.id_produk',
                'p.nama_produk',
                DB::raw('SUM(detail_penjualan.kuantitas) as kuantitas'),
                DB::raw('SUM(detail_penjualan.subtotal) as omzet'),
            )
            ->groupBy('p.id_produk', 'p.nama_produk')
            ->orderByDesc('kuantitas')
            ->orderBy('p.nama_produk')
            ->limit(10)
            ->get()
            ->map(fn ($produk) => [
                'id_produk' => (int) $produk->id_produk,
                'nama_produk' => $produk->nama_produk,
                'kuantitas' => (float) $produk->kuantitas,
                'omzet' => round((float) $produk->omzet, 2),
            ])
            ->all();
    }

    /**
     * HPP barang terjual = kuantitas x HPP per unit terbaru pada/ sebelum
     * tanggal transaksi. Produk tanpa catatan HPP dilaporkan terpisah.
     *
     * @return array{0: array<string,float>, 1: list<int>}  [total per tanggal, produk tanpa HPP]
     */
    private function hppTerjual(Carbon $awal, Carbon $akhir, ?string $metode = null): array
    {
        $detail = DetailPenjualan::query()
            ->join('transaksi_penjualan as t', 't.id_penjualan', '=', 'detail_penjualan.id_penjualan')
            ->where('t.payment_status', 'lunas')
            ->whereBetween('t.tanggal', [$awal, $akhir])
            ->when($metode, fn (Builder $q) => $q->whereExists(fn ($payment) => $payment
                ->selectRaw('1')
                ->from('pembayaran as p_filter')
                ->whereColumn('p_filter.id_penjualan', 't.id_penjualan')
                ->where('p_filter.status', 'lunas')
                ->where('p_filter.metode', $metode)))
            ->get(['detail_penjualan.id_produk', 'detail_penjualan.kuantitas', 't.tanggal']);

        $perHari = [];
        $tanpa = [];

        foreach ($detail as $d) {
            $tgl = Carbon::parse($d->getAttribute('tanggal'))->toDateString();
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

    private function transaksiLunas(Carbon $awal, Carbon $akhir, ?string $metode): Builder
    {
        return TransaksiPenjualan::query()
            ->where('payment_status', 'lunas')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->when($metode, fn (Builder $q) => $q->whereHas('pembayaran', fn (Builder $payment) => $payment
                ->where('status', 'lunas')
                ->where('metode', $metode)));
    }
}
