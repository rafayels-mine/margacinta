<?php

namespace App\Services;

use App\Models\Hpp;
use App\Models\Pembelian;
use App\Models\PencatatanBiaya;
use App\Models\Produk;
use App\Models\RekomendasiHarga;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Support\Format;
use Carbon\Carbon;

/** Data untuk dashboard pemilik (statistik, grafik, rekomendasi, aktivitas). */
class DashboardService
{
    public function __construct(private LaporanKeuanganService $laporan, private PricingService $pricing)
    {
    }

    /** @return array<string,mixed> */
    public function pemilik(?Carbon $sekarang = null): array
    {
        $sekarang ??= now();
        $awal = $sekarang->copy()->startOfMonth();
        $hariBerjalan = $sekarang->day;

        $ini = $this->laporan->ringkasan($awal->toDateString(), $sekarang->toDateString());

        // Pembanding: rentang hari yang sama pada bulan lalu (adil untuk bulan yang belum selesai).
        $awalLalu = $awal->copy()->subMonthNoOverflow();
        $akhirLalu = $awalLalu->copy()->addDays(min($hariBerjalan, $awalLalu->daysInMonth) - 1);
        $lalu = $this->laporan->ringkasan($awalLalu->toDateString(), $akhirLalu->toDateString());

        $tren30 = $this->laporan->tren($sekarang->copy()->subDays(29)->toDateString(), $sekarang->toDateString());

        return [
            'ringkasan' => $ini,
            'perubahan' => [
                'penjualan' => $this->persen($ini['penjualan'], $lalu['penjualan']),
                'pengeluaran' => $this->persen($ini['total_pengeluaran'], $lalu['total_pengeluaran']),
                'laba' => $this->persen($ini['laba_kotor'], $lalu['laba_kotor']),
                'transaksi' => $this->persen($ini['jumlah_transaksi'], $lalu['jumlah_transaksi']),
            ],
            'tren' => [
                '7' => $this->laporan->tren($sekarang->copy()->subDays(6)->toDateString(), $sekarang->toDateString()),
                '30' => $tren30,
                'bulan' => $this->laporan->tren($awal->toDateString(), $sekarang->toDateString()),
            ],
            'spark' => [
                'penjualan' => $tren30['penjualan'],
                'pengeluaran' => $tren30['pengeluaran'],
                'laba' => $tren30['laba'],
                'transaksi' => $tren30['transaksi'],
            ],
            'rekomendasi' => $this->rekomendasi(),
            'perhitungan' => $this->perhitungan(),
            'aktivitas' => $this->aktivitas(),
        ];
    }

    /** Persentase perubahan; null bila pembanding 0 (tidak bermakna). */
    public function persen(float|int $sekarang, float|int $sebelum): ?float
    {
        if ((float) $sebelum === 0.0) {
            return null;
        }

        return round(((float) $sekarang - (float) $sebelum) / abs((float) $sebelum) * 100, 1);
    }

    /** Rekomendasi harga terbaru (prioritas yang masih menunggu keputusan pemilik). */
    public function rekomendasi(): ?array
    {
        $rek = RekomendasiHarga::with('produk')->where('status', 'menunggu')->latest('id_rekomendasi')->first()
            ?? RekomendasiHarga::with('produk')->latest('id_rekomendasi')->first();

        if (! $rek || ! $rek->produk) {
            return null;
        }

        $sekarang = (float) $rek->produk->harga_jual;
        $usulan = (float) $rek->harga_rekomendasi;

        return [
            'id' => $rek->id_rekomendasi,
            'produk' => $rek->produk->nama_produk,
            'usulan' => $usulan,
            'harga_sekarang' => $sekarang ?: null,
            'persen' => $sekarang > 0 ? round(($usulan - $sekarang) / $sekarang * 100, 1) : null,
            'status' => $rek->status,
            'dasar' => $rek->dasar_perhitungan,
        ];
    }

    /** HPP, harga rekomendasi, dan margin dari data terbaru. */
    public function perhitungan(): array
    {
        $hpp = Hpp::with('produk')->latest('tanggal')->latest('id_hpp')->first();
        $rek = $this->rekomendasi();

        $harga = $hpp?->produk?->harga_jual ? (float) $hpp->produk->harga_jual : ($rek['usulan'] ?? null);
        $margin = ($hpp && $harga) ? $this->pricing->marginDariHarga((float) $hpp->hpp_per_unit, $harga) : null;

        return [
            'hpp' => $hpp ? ['nilai' => (float) $hpp->hpp_per_unit, 'produk' => $hpp->produk?->nama_produk] : null,
            'harga_rekomendasi' => $rek ? ['nilai' => $rek['usulan'], 'produk' => $rek['produk']] : null,
            'margin' => $margin,
        ];
    }

    /**
     * Aktivitas terbaru: penjualan, pengeluaran, dan pembelian digabung per waktu.
     *
     * @return list<array{judul:string,detail:string,waktu:Carbon,jenis:string}>
     */
    public function aktivitas(int $batas = 5): array
    {
        $item = collect();

        TransaksiPenjualan::with('detailPenjualan.produk:id_produk,nama_produk')->latest('tanggal')->limit($batas)->get()
            ->each(function ($t) use ($item) {
                $nama = $t->detailPenjualan->first()?->produk?->nama_produk ?? 'Penjualan';
                $lebih = $t->detailPenjualan->count() > 1 ? ' +'.($t->detailPenjualan->count() - 1).' lainnya' : '';
                $item->push(['judul' => 'Transaksi baru: '.$nama.$lebih, 'jumlah' => $t->total, 'waktu' => $t->tanggal, 'jenis' => 'penjualan']);
            });

        PencatatanBiaya::with('biayaOverhead:id_overhead,nama')->latest('tanggal')->limit($batas)->get()
            ->each(fn ($b) => $item->push(['judul' => 'Pengeluaran: '.($b->biayaOverhead?->nama ?? 'Biaya'), 'jumlah' => $b->jumlah, 'waktu' => $b->tanggal, 'jenis' => 'pengeluaran']));

        Pembelian::latest('tanggal')->limit($batas)->get()
            ->each(fn ($p) => $item->push(['judul' => 'Pembelian bahan'.($p->pemasok ? ': '.$p->pemasok : ''), 'jumlah' => $p->total, 'waktu' => $p->tanggal, 'jenis' => 'pembelian']));

        return $item->sortByDesc('waktu')->take($batas)->map(fn ($i) => [
            'judul' => $i['judul'],
            'detail' => Format::rupiah($i['jumlah']).' • '.$i['waktu']->copy()->locale('id')->diffForHumans(),
            'waktu' => $i['waktu'],
            'jenis' => $i['jenis'],
        ])->values()->all();
    }

    /**
     * Notifikasi untuk lonceng (hanya pemilik). Murah dihitung pada setiap halaman.
     *
     * @return list<array{pesan:string,tingkat:string}>
     */
    public function notifikasi(User $user): array
    {
        if (! $user->isPemilik()) {
            return [];
        }

        $notif = [];

        $menunggu = RekomendasiHarga::where('status', 'menunggu')->count();
        if ($menunggu > 0) {
            $notif[] = ['pesan' => "$menunggu rekomendasi harga menunggu keputusan Anda.", 'tingkat' => 'info'];
        }

        $tanpaHpp = Produk::whereNotNull('harga_jual')->whereDoesntHave('hpp')->count();
        if ($tanpaHpp > 0) {
            $notif[] = ['pesan' => "$tanpaHpp produk sudah berharga tetapi belum dihitung HPP-nya.", 'tingkat' => 'peringatan'];
        }

        return $notif;
    }
}
