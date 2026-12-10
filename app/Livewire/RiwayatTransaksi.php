<?php

namespace App\Livewire;

use App\Exceptions\MidtransGatewayException;
use App\Livewire\Concerns\Beritahu;
use App\Models\TransaksiPenjualan;
use App\Services\MidtransSnapService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['subtitle' => 'Daftar transaksi penjualan yang tersimpan.'])]
#[Title('Riwayat Transaksi')]
class RiwayatTransaksi extends Component
{
    use Beritahu, WithPagination;

    public string $mulai = '';

    public string $sampai = '';

    public bool $showDetail = false;

    public ?int $detailId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', TransaksiPenjualan::class);
        $this->mulai = now()->subDays(29)->toDateString();
        $this->sampai = now()->toDateString();
    }

    public function updatingMulai(): void
    {
        $this->resetPage();
    }

    public function updatingSampai(): void
    {
        $this->resetPage();
    }

    public function lihat(int $id): void
    {
        $this->authorize('view', TransaksiPenjualan::findOrFail($id));   // kasir hanya miliknya sendiri
        $this->detailId = $id;
        $this->showDetail = true;
    }

    public function cekStatus(int $id): void
    {
        $transaksi = TransaksiPenjualan::findOrFail($id);
        $this->authorize('view', $transaksi);

        if ($transaksi->payment_status !== 'pending') {
            $this->peringatan('Transaksi ini tidak sedang menunggu pembayaran.');

            return;
        }

        try {
            $status = app(MidtransSnapService::class)->sinkronkanStatus($transaksi);
        } catch (MidtransGatewayException $e) {
            report($e);
            $this->galat($e->getMessage());

            return;
        }

        match ($status) {
            'lunas' => $this->sukses('Pembayaran '.$transaksi->nomor_nota.' lunas.'),
            'pending' => $this->peringatan('Pembayaran '.$transaksi->nomor_nota.' belum diterima Midtrans.'),
            default => $this->peringatan('Pembayaran '.$transaksi->nomor_nota.' '.$status.'.'),
        };
    }

    public function batalkan(int $id): void
    {
        $transaksi = TransaksiPenjualan::findOrFail($id);
        $this->authorize('view', $transaksi);

        if ($transaksi->payment_status !== 'pending') {
            $this->peringatan('Hanya order yang menunggu pembayaran yang dapat dibatalkan.');

            return;
        }

        $status = app(MidtransSnapService::class)->batalkanPending($transaksi);
        $status === 'dibatalkan'
            ? $this->peringatan('Order '.$transaksi->nomor_nota.' dibatalkan dan stoknya dilepas.')
            : $this->sukses('Order '.$transaksi->nomor_nota.' ternyata sudah '.($status === 'lunas' ? 'dibayar dan tercatat lunas.' : $status.'.'));
    }

    private function query()
    {
        $user = auth()->user();

        return TransaksiPenjualan::query()
            ->when(! $user->isPemilik(), fn ($q) => $q->where('id_user', $user->id_user))
            ->when($this->mulai && $this->sampai, fn ($q) => $q->whereBetween('tanggal', [$this->mulai.' 00:00:00', $this->sampai.' 23:59:59']));
    }

    public function render(): View
    {
        $ringkas = (clone $this->query());

        return view('livewire.riwayat-transaksi', [
            'items' => $this->query()->with(['user:id_user,name', 'pembayaran'])->latest('tanggal')->latest('id_penjualan')->paginate(12),
            'jumlah' => (clone $ringkas)->count(),
            'menunggu' => (clone $ringkas)->where('payment_status', 'pending')->count(),
            'total' => (float) (clone $ringkas)->where('payment_status', 'lunas')->sum('total'),
            'detail' => $this->detailId ? TransaksiPenjualan::with(['detailPenjualan.produk', 'pembayaran', 'user:id_user,name'])->find($this->detailId) : null,
        ]);
    }
}
