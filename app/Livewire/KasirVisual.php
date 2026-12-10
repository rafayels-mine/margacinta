<?php

namespace App\Livewire;

use App\Exceptions\MidtransGatewayException;
use App\Livewire\Concerns\Beritahu;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use App\Services\MidtransSnapService;
use App\Services\PenjualanService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app', ['subtitle' => 'Pilih produk dari gambar, lalu terima pembayaran.'])]
#[Title('Kasir Visual')]
class KasirVisual extends Component
{
    use Beritahu;

    public string $cari = '';

    /** @var array<int,int|float> id_produk => kuantitas */
    public array $keranjang = [];

    public string $diskon = '';

    public string $biaya_tambahan = '';

    public string $metode = 'tunai';

    public string $jumlah_bayar = '';

    public ?string $snapToken = null;

    public ?string $pendingNota = null;

    public string $catatan = '';

    public bool $showKeranjang = false;

    public bool $showStruk = false;

    /** @var array<string,mixed>|null */
    public ?array $struk = null;

    public function mount(): void
    {
        $this->authorize('create', TransaksiPenjualan::class);
    }

    // ---- Keranjang ----

    public function tambah(int $id): void
    {
        $p = Produk::aktif()->punyaHarga()->find($id);
        if (! $p) {
            $this->galat('Produk tidak tersedia atau belum memiliki harga.');

            return;
        }

        if ((float) $p->stok <= 0) {
            $this->galat('Stok produk habis.');

            return;
        }

        if (($this->keranjang[$id] ?? 0) + 1 > (float) $p->stok) {
            $this->galat('Jumlah melebihi stok yang tersedia.');

            return;
        }

        $this->keranjang[$id] = ($this->keranjang[$id] ?? 0) + 1;
        $this->resetErrorBag();
    }

    public function kurang(int $id): void
    {
        if (! isset($this->keranjang[$id])) {
            return;
        }

        $this->keranjang[$id]--;
        if ($this->keranjang[$id] <= 0) {
            unset($this->keranjang[$id]);
        }
    }

    public function hapusItem(int $id): void
    {
        unset($this->keranjang[$id]);
    }

    public function ubahJumlah(int $id, string $nilai): void
    {
        if (is_numeric($nilai) && (float) $nilai > 0) {
            $p = Produk::aktif()->punyaHarga()->find($id);
            if (! $p) {
                unset($this->keranjang[$id]);
                $this->galat('Produk tidak tersedia atau belum memiliki harga.');

                return;
            }

            if ((float) $nilai > (float) $p->stok) {
                $this->galat('Jumlah melebihi stok yang tersedia.');

                return;
            }

            $this->keranjang[$id] = (float) $nilai == (int) $nilai ? (int) $nilai : (float) $nilai;
        } elseif ($nilai === '' || (is_numeric($nilai) && (float) $nilai <= 0)) {
            unset($this->keranjang[$id]);
        }
    }

    public function kosongkan(): void
    {
        $this->reset(['keranjang', 'diskon', 'biaya_tambahan', 'jumlah_bayar', 'catatan']);
        $this->resetErrorBag();
    }

    public function uangPas(): void
    {
        $this->jumlah_bayar = (string) round($this->total, 2);
    }

    public function updatedMetode(string $metode): void
    {
        if ($metode !== 'tunai') {
            $this->jumlah_bayar = '';
        }
    }

    // ---- Hitungan (selalu dari harga master saat ini) ----

    /** @return list<array{produk: Produk, qty: float|int, subtotal: float}> */
    #[Computed]
    public function baris(): array
    {
        $produk = Produk::whereIn('id_produk', array_keys($this->keranjang))->get()->keyBy('id_produk');

        return collect($this->keranjang)->map(fn ($qty, $id) => $produk->has($id)
            ? ['produk' => $produk[$id], 'qty' => $qty, 'subtotal' => round($qty * (float) $produk[$id]->harga_jual, 2)]
            : null)->filter()->values()->all();
    }

    #[Computed]
    public function subtotal(): float
    {
        return round(array_sum(array_column($this->baris, 'subtotal')), 2);
    }

    #[Computed]
    public function total(): float
    {
        $diskon = is_numeric($this->diskon) ? (float) $this->diskon : 0;
        $tambahan = is_numeric($this->biaya_tambahan) ? (float) $this->biaya_tambahan : 0;

        return round(max(0, $this->subtotal - $diskon + $tambahan), 2);
    }

    #[Computed]
    public function kembalian(): ?float
    {
        if ($this->metode !== 'tunai' || ! is_numeric($this->jumlah_bayar)) {
            return null;
        }

        return round((float) $this->jumlah_bayar - $this->total, 2);
    }

    // ---- Pembayaran ----

    public function bayar(): void
    {
        $this->authorize('create', TransaksiPenjualan::class);
        if ($this->snapToken) {
            $this->dispatch('midtrans-snap', token: $this->snapToken);

            return;
        }

        $this->validate([
            'metode' => ['required', 'in:tunai,transfer_bank,qris'],
            'jumlah_bayar' => ['nullable', 'numeric', 'min:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'biaya_tambahan' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $items = collect($this->keranjang)->map(fn ($q, $id) => ['id_produk' => $id, 'kuantitas' => $q])->values()->all();

        if ($this->metode !== 'tunai') {
            $transaksi = app(PenjualanService::class)->buatPending(
                auth()->user(), $items, $this->metode,
                $this->jumlah_bayar === '' ? null : (float) $this->jumlah_bayar,
                $this->diskon === '' ? 0 : (float) $this->diskon,
                $this->biaya_tambahan === '' ? 0 : (float) $this->biaya_tambahan,
                $this->catatan ?: null,
            );

            try {
                $this->snapToken = app(MidtransSnapService::class)->buatSnapToken($transaksi);
            } catch (MidtransGatewayException $e) {
                report($e);
                $this->galat('Pembayaran tidak dapat dimulai. Periksa konfigurasi Midtrans Sandbox.');

                return;
            }

            $this->pendingNota = $transaksi->nomor_nota;
            $this->dispatch('midtrans-snap', token: $this->snapToken);
            return;
        }

        $hasil = app(PenjualanService::class)->catat(
            auth()->user(), $items, $this->metode,
            $this->jumlah_bayar === '' ? null : (float) $this->jumlah_bayar,
            $this->diskon === '' ? 0 : (float) $this->diskon,
            $this->biaya_tambahan === '' ? 0 : (float) $this->biaya_tambahan,
            $this->catatan ?: null,
        );

        $t = $hasil['transaksi'];
        $this->struk = [
            'nota' => $t->nomor_nota,
            'tanggal' => $t->tanggal->translatedFormat('d M Y H:i'),
            'kasir' => auth()->user()->name,
            'baris' => $t->detailPenjualan->map(fn ($d) => ['nama' => $d->produk->nama_produk, 'qty' => (float) $d->kuantitas, 'harga' => (float) $d->harga_satuan, 'subtotal' => (float) $d->subtotal])->all(),
            'diskon' => (float) $t->diskon,
            'biaya_tambahan' => (float) $t->biaya_tambahan,
            'total' => (float) $t->total,
            'metode' => $this->metode,
            'dibayar' => (float) $t->pembayaran->sum('jumlah'),
            'status' => $t->pembayaran->first()?->status,
            'kembalian' => $hasil['kembalian'],
        ];

        $this->kosongkan();
        unset($this->baris, $this->subtotal, $this->total, $this->kembalian);
        $this->showKeranjang = false;
        $this->showStruk = true;
        $this->sukses('Transaksi '.$t->nomor_nota.' tersimpan.');
    }

    public function batalkanPending(): void
    {
        if (! $this->snapToken) {
            return;
        }

        $nota = $this->pendingNota;
        $transaksi = $nota ? TransaksiPenjualan::where('nomor_nota', $nota)->first() : null;
        $status = 'dibatalkan';
        if ($transaksi) {
            $this->authorize('view', $transaksi);
            $status = app(MidtransSnapService::class)->batalkanPending($transaksi);
        }

        $this->snapToken = null;
        $this->pendingNota = null;

        if ($status === 'lunas') {
            $this->kosongkan();
            unset($this->baris, $this->subtotal, $this->total, $this->kembalian);
            $this->showKeranjang = false;
            $this->sukses('Order '.$nota.' ternyata sudah dibayar dan tercatat lunas.');

            return;
        }

        $this->peringatan('Order '.$nota.' dibatalkan. Stok dilepas; keranjang tetap tersedia untuk dibayar ulang.');
    }

    public function pembayaranSnapSelesai(): void
    {
        if (! $this->snapToken) {
            return;
        }

        $nota = $this->pendingNota;
        $status = 'pending';
        $transaksi = $nota ? TransaksiPenjualan::where('nomor_nota', $nota)->first() : null;
        if ($transaksi) {
            try {
                $status = app(MidtransSnapService::class)->sinkronkanStatus($transaksi);
            } catch (MidtransGatewayException $e) {
                report($e);
            }
        }

        $this->snapToken = null;
        $this->pendingNota = null;
        $this->kosongkan();
        unset($this->baris, $this->subtotal, $this->total, $this->kembalian);
        $this->showKeranjang = false;
        $this->sukses($status === 'lunas'
            ? 'Pembayaran '.$nota.' lunas.'
            : 'Order '.$nota.' menunggu konfirmasi pembayaran.');
    }

    public function transaksiBaru(): void
    {
        $this->showStruk = false;
        $this->struk = null;
    }

    public function render(): View
    {
        return view('livewire.kasir-visual', [
            'produkList' => Produk::aktif()->punyaHarga()->cari($this->cari ?: null)->orderBy('nama_produk')->limit(80)->get(),
            'jumlahItem' => array_sum($this->keranjang),
        ]);
    }
}
