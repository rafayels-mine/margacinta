<?php

namespace App\Livewire;

use App\Models\Hpp;
use App\Models\Produk;
use App\Services\LaporanKeuanganService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app', ['subtitle' => 'Pemasukan, pengeluaran, laba kotor, dan arus kas per periode.'])]
#[Title('Laporan Keuangan')]
class LaporanKeuangan extends Component
{
    public string $mulai = '';

    public string $sampai = '';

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
        $this->resetErrorBag();
    }

    public function render(LaporanKeuanganService $laporan): View
    {
        $valid = $this->mulai !== '' && $this->sampai !== '' && $this->mulai <= $this->sampai
            && Carbon::parse($this->mulai)->diffInDays($this->sampai) <= 92;

        $ringkasan = $valid ? $laporan->ringkasan($this->mulai, $this->sampai) : null;

        return view('livewire.laporan-keuangan', [
            'valid' => $valid,
            'r' => $ringkasan,
            'tren' => $valid ? $laporan->tren($this->mulai, $this->sampai) : null,
            'tanpaHpp' => $ringkasan ? Produk::whereIn('id_produk', $ringkasan['produk_tanpa_hpp'])->pluck('nama_produk') : collect(),
        ]);
    }
}
