<?php

namespace App\Livewire;

use App\Models\Hpp;
use App\Models\Produk;
use App\Services\LaporanKeuanganService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['subtitle' => 'Pemasukan, pengeluaran, laba kotor, dan arus kas per periode.'])]
#[Title('Laporan Keuangan')]
class LaporanKeuangan extends Component
{
    use WithPagination;

    public string $mulai = '';

    public string $sampai = '';

    public string $metodeBayar = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Hpp::class);
        $this->preset('bulan');
    }

    public function preset(string $nama): void
    {
        $hari = now();
        [$this->mulai, $this->sampai] = match ($nama) {
            '7' => [$hari->copy()->subDays(6)->toDateString(), $hari->toDateString()],
            '30' => [$hari->copy()->subDays(29)->toDateString(), $hari->toDateString()],
            'lalu' => [$hari->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $hari->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            default => [$hari->copy()->startOfMonth()->toDateString(), $hari->toDateString()],
        };
        $this->resetPage();
        $this->resetErrorBag();
    }

    public function updatedMulai(): void
    {
        $this->resetPage();
    }

    public function updatedSampai(): void
    {
        $this->resetPage();
    }

    public function updatedMetodeBayar(): void
    {
        $this->resetPage();
    }

    public function render(LaporanKeuanganService $laporan): View
    {
        $valid = Validator::make(
            ['mulai' => $this->mulai, 'sampai' => $this->sampai, 'metode' => $this->metodeBayar],
            ['mulai' => ['required', 'date'], 'sampai' => ['required', 'date', 'after_or_equal:mulai'], 'metode' => ['nullable', 'in:tunai,transfer_bank,qris']],
        )->passes();

        if ($valid) {
            $valid = Carbon::parse($this->mulai)->diffInDays(Carbon::parse($this->sampai)) <= 92;
        }

        $metode = $this->metodeBayar !== '' ? $this->metodeBayar : null;
        $ringkasan = $valid ? $laporan->ringkasan($this->mulai, $this->sampai, $metode, true) : null;
        $urlCetak = route('laporan.cetak', array_filter([
            'mulai' => $this->mulai,
            'sampai' => $this->sampai,
            'metode' => $metode,
        ], fn ($value) => $value !== null && $value !== ''));

        return view('livewire.laporan-keuangan', [
            'valid' => $valid,
            'r' => $ringkasan,
            'tren' => $valid ? $laporan->tren($this->mulai, $this->sampai, $metode, true) : null,
            'transaksi' => $valid ? $laporan->daftarTransaksi($this->mulai, $this->sampai, $metode) : null,
            'urlCetak' => $urlCetak,
            'tanpaHpp' => $ringkasan ? Produk::whereIn('id_produk', $ringkasan['produk_tanpa_hpp'])->pluck('nama_produk') : collect(),
        ]);
    }
}
