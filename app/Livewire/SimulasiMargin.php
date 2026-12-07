<?php

namespace App\Livewire;

use App\Enums\MetodeMargin;
use App\Livewire\Concerns\Beritahu;
use App\Models\Hpp;
use App\Models\Produk;
use App\Services\AIUsulanService;
use App\Services\AktivitasLogger;
use App\Services\PricingService;
use App\Services\RekomendasiHargaService;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app', ['subtitle' => 'Simulasikan harga jual dari HPP dan target keuntungan.'])]
#[Title('Simulasi Margin')]
class SimulasiMargin extends Component
{
    use Beritahu;

    #[Url(as: 'hpp')]
    public string $id_hpp = '';

    public string $hpp_manual = '';

    public string $metode = 'margin';

    public string $persen = '40';

    /** Harga yang akan ditetapkan pemilik (boleh berbeda dari hasil simulasi). */
    public string $harga_akhir = '';

    /** @var array|null Usulan margin dari AI (AI-01). null kalau AI belum dipakai/gagal. */
    public ?array $usulanMargin = null;

    public ?string $errorAI = null;

    public function mount(): void
    {
        $this->authorize('create', Hpp::class);
        $this->sinkronkanHarga();
    }

    public function updated(string $nama): void
    {
        if (in_array($nama, ['id_hpp', 'hpp_manual', 'metode', 'persen'], true)) {
            $this->sinkronkanHarga();
        }
    }

    /** Harga akhir mengikuti hasil simulasi sampai pemilik mengubahnya sendiri. */
    private function sinkronkanHarga(): void
    {
        $s = $this->simulasi();
        $this->harga_akhir = $s ? Format::mentah(round($s['harga_jual'])) : '';
    }

    #[Computed]
    public function hppTerpilih(): ?Hpp
    {
        return $this->id_hpp !== '' ? Hpp::with('produk')->find($this->id_hpp) : null;
    }

    private function nilaiHpp(): ?float
    {
        if ($this->hppTerpilih) {
            return (float) $this->hppTerpilih->hpp_per_unit;
        }

        return is_numeric($this->hpp_manual) && (float) $this->hpp_manual >= 0 && $this->hpp_manual !== '' ? (float) $this->hpp_manual : null;
    }

    /** @return array<string,mixed>|null */
    public function simulasi(?MetodeMargin $metode = null): ?array
    {
        $hpp = $this->nilaiHpp();
        $metode ??= MetodeMargin::tryFrom($this->metode) ?? MetodeMargin::Margin;

        if ($hpp === null || ! is_numeric($this->persen) || (float) $this->persen < 0) {
            return null;
        }

        try {
            return app(PricingService::class)->simulasi($hpp, (float) $this->persen, $metode);
        } catch (InvalidArgumentException) {
            return null;   // mis. margin ≥ 100%
        }
    }

    public function tetapkan(): void
    {
        $this->authorize('update', $produk = $this->produkTerpilih());
        $data = $this->validate(['harga_akhir' => ['required', 'numeric', 'gt:0', 'max:9999999999999']]);

        $lama = $produk->harga_jual;
        $produk->update(['harga_jual' => $data['harga_akhir']]);
        app(AktivitasLogger::class)->catat('tetapkan_harga', $produk, ['harga_jual' => ['dari' => $lama, 'ke' => $data['harga_akhir']]]);

        $this->sukses("Harga jual {$produk->nama_produk} ditetapkan: ".Format::rupiah($data['harga_akhir']).'.');
    }

    public function buatRekomendasi(): void
    {
        $this->produkTerpilih();
        $this->authorize('create', \App\Models\RekomendasiHarga::class);

        if (! is_numeric($this->persen) || (float) $this->persen < 0 || ($this->metode === 'margin' && (float) $this->persen >= 100)) {
            $this->addError('persen', 'Persentase tidak valid untuk metode yang dipilih.');

            return;
        }

        app(RekomendasiHargaService::class)->buat($this->hppTerpilih, (float) $this->persen, MetodeMargin::from($this->metode));
        $this->sukses('Rekomendasi dibuat dan menunggu keputusan di menu Rekomendasi Harga.');
    }

    /** Minta usulan target margin dari AI (AI-01). Hanya usulan, user tetap memutuskan. */
    public function usulkanMargin(): void
    {
        $hpp = $this->nilaiHpp();
        if ($hpp === null) {
            $this->errorAI = 'Pilih HPP terlebih dahulu.';
            $this->usulanMargin = null;

            return;
        }

        $ai = app(AIUsulanService::class);

        if (! $ai->aktif()) {
            $this->errorAI = 'AI belum diaktifkan. Isi GEMINI_API_KEY di .env (dapatkan dari https://aistudio.google.com/apikey).';
            $this->usulanMargin = null;

            return;
        }

        $produk = $this->hppTerpilih?->produk;
        $usulan = $ai->usulanMargin($hpp, (float) ($produk?->harga_jual ?? 0));

        if ($usulan === null) {
            $this->errorAI = 'AI tidak dapat memberikan usulan margin saat ini. Coba lagi nanti.';
            $this->usulanMargin = null;

            return;
        }

        $this->errorAI = null;
        $this->usulanMargin = $usulan;
        $this->metode = $usulan['metode'];
        $this->persen = (string) $usulan['persen'];
        $this->peringatan('Usulan target margin dari AI telah muncul. Periksa dan ubah bila perlu sebelum menetapkan harga.');
    }

    /** Terapkan usulan margin AI ke formulir simulasi. User masih boleh mengedit persen/metode. */
    public function terapkanMargin(): void
    {
        if ($this->usulanMargin === null) {
            return;
        }

        $this->metode = $this->usulanMargin['metode'];
        $this->persen = (string) $this->usulanMargin['persen'];
        $this->usulanMargin = null;
        $this->sukses('Usulan margin AI diterapkan ke simulasi. Harga akhir akan disesuaikan otomatis.');
    }

    private function produkTerpilih(): Produk
    {
        if (! $this->hppTerpilih?->produk) {
            throw ValidationException::withMessages(['id_hpp' => 'Pilih perhitungan HPP produk terlebih dahulu.']);
        }

        return $this->hppTerpilih->produk;
    }

    public function render(): View
    {
        $hpp = $this->nilaiHpp();
        $harga = is_numeric($this->harga_akhir) ? (float) $this->harga_akhir : null;
        $pricing = app(PricingService::class);

        return view('livewire.simulasi-margin', [
            'opsiHpp' => Hpp::with('produk')->latest('tanggal')->latest('id_hpp')->limit(40)->get()
                ->mapWithKeys(fn ($h) => [$h->id_hpp => ($h->produk?->nama_produk ?? 'Produk').' · '.$h->tanggal->format('d/m/Y').' · '.Format::rupiah($h->hpp_per_unit, 2)]),
            'hasil' => $this->simulasi(),
            'dua' => $hpp === null || ! is_numeric($this->persen) ? null : [
                'markup' => $this->simulasi(MetodeMargin::Markup),
                'margin' => $this->simulasi(MetodeMargin::Margin),
            ],
            'peringatan' => ($hpp !== null && $harga !== null && $harga > 0) ? $pricing->guardrail($hpp, $harga) : [],
            'marginAkhir' => ($hpp !== null && $harga) ? $pricing->marginDariHarga($hpp, $harga) : null,
            'tabel' => $hpp === null ? [] : collect([20, 30, 40, 50, 60])->map(fn ($m) => ['persen' => $m] + $pricing->simulasi($hpp, $m, MetodeMargin::from($this->metode)))->all(),
        ]);
    }
}
