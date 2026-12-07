<?php

namespace App\Livewire;

use App\Livewire\Concerns\Beritahu;
use App\Models\RekomendasiHarga;
use App\Services\PricingService;
use App\Services\RekomendasiHargaService;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['subtitle' => 'Saran harga jual dari perhitungan HPP. Keputusan akhir ada pada Anda.'])]
#[Title('Rekomendasi Harga')]
class RekomendasiHargaPage extends Component
{
    use Beritahu, WithPagination;

    public string $status = 'menunggu';

    public function mount(): void
    {
        $this->authorize('viewAny', RekomendasiHarga::class);
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function terima(int $id): void
    {
        $rek = RekomendasiHarga::with('produk')->findOrFail($id);
        $this->authorize('update', $rek);

        try {
            app(RekomendasiHargaService::class)->terima($rek, auth()->user());
        } catch (ValidationException $e) {
            $this->galat($e->validator->errors()->first());

            return;
        }

        $this->sukses('Harga jual '.$rek->produk->nama_produk.' diperbarui menjadi '.Format::rupiah($rek->harga_rekomendasi).'.');
    }

    public function tolak(int $id): void
    {
        $rek = RekomendasiHarga::findOrFail($id);
        $this->authorize('update', $rek);

        try {
            app(RekomendasiHargaService::class)->tolak($rek, auth()->user());
        } catch (ValidationException $e) {
            $this->galat($e->validator->errors()->first());

            return;
        }

        $this->sukses('Rekomendasi ditolak; harga jual tidak berubah.');
    }

    public function render(): View
    {
        $pricing = app(PricingService::class);

        $items = RekomendasiHarga::with(['produk', 'hpp'])
            ->where('status', $this->status)->latest('id_rekomendasi')->paginate(8);

        $items->getCollection()->transform(function ($r) use ($pricing) {
            $hpp = (float) ($r->hpp?->hpp_per_unit ?? 0);
            $r->peringatan = $pricing->guardrail($hpp, (float) $r->harga_rekomendasi);
            $r->margin_efektif = $pricing->marginDariHarga($hpp, (float) $r->harga_rekomendasi);

            return $r;
        });

        return view('livewire.rekomendasi-harga-page', [
            'items' => $items,
            'hitung' => RekomendasiHarga::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }
}
