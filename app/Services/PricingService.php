<?php

namespace App\Services;

use App\Enums\MetodeMargin;
use InvalidArgumentException;

/**
 * Kalkulasi margin, harga jual, dan smart pricing guardrail (PRD 8.2, BR-09).
 * Kelas ini murni (tanpa database) agar mudah diuji.
 */
class PricingService
{
    public function hitungHargaJual(float $hpp, float $persen, MetodeMargin $metode): float
    {
        if ($hpp < 0 || $persen < 0) {
            throw new InvalidArgumentException('HPP dan persentase tidak boleh negatif.');
        }

        if ($metode === MetodeMargin::Margin && $persen >= 100) {
            throw new InvalidArgumentException('Margin dari harga jual harus kurang dari 100%.');
        }

        $harga = match ($metode) {
            MetodeMargin::Markup => $hpp * (1 + $persen / 100),
            MetodeMargin::Margin => $hpp / (1 - $persen / 100),
        };

        return $this->bulatkan($harga);
    }

    /** Margin dari harga jual, dalam persen. */
    public function marginDariHarga(float $hpp, float $harga): float
    {
        return $harga > 0 ? round(($harga - $hpp) / $harga * 100, 2) : 0.0;
    }

    /** Markup dari HPP, dalam persen. */
    public function markupDariHarga(float $hpp, float $harga): float
    {
        return $hpp > 0 ? round(($harga - $hpp) / $hpp * 100, 2) : 0.0;
    }

    /**
     * Periksa harga terhadap batas guardrail. Hanya memberi peringatan;
     * keputusan akhir tetap pada pengguna (BR-07, BR-09).
     *
     * @return list<array{kode:string,level:string,pesan:string}>
     */
    public function guardrail(float $hpp, float $harga): array
    {
        $min = (float) config('desamarga.guardrail.margin_minimum');
        $max = (float) config('desamarga.guardrail.margin_maksimum');

        if ($harga < $hpp) {
            return [[
                'kode' => 'DI_BAWAH_HPP',
                'level' => 'bahaya',
                'pesan' => 'Harga jual di bawah HPP; setiap penjualan akan merugi.',
            ]];
        }

        $margin = $this->marginDariHarga($hpp, $harga);

        if ($margin < $min) {
            return [[
                'kode' => 'MARGIN_RENDAH',
                'level' => 'peringatan',
                'pesan' => "Margin {$margin}% di bawah batas minimum {$min}%.",
            ]];
        }

        if ($margin > $max) {
            return [[
                'kode' => 'MARGIN_TERLALU_TINGGI',
                'level' => 'peringatan',
                'pesan' => "Margin {$margin}% melebihi batas maksimum {$max}%; harga mungkin sulit bersaing.",
            ]];
        }

        return [];
    }

    /** @return array<string,mixed> */
    public function simulasi(float $hpp, float $persen, MetodeMargin $metode): array
    {
        $harga = $this->hitungHargaJual($hpp, $persen, $metode);

        return [
            'hpp_per_unit' => round($hpp, 2),
            'metode' => $metode->value,
            'target_persen' => $persen,
            'harga_jual' => $harga,
            'keuntungan_per_unit' => round($harga - $hpp, 2),
            'margin_persen' => $this->marginDariHarga($hpp, $harga),
            'markup_persen' => $this->markupDariHarga($hpp, $harga),
            'peringatan' => $this->guardrail($hpp, $harga),
        ];
    }

    private function bulatkan(float $harga): float
    {
        $unit = (int) config('desamarga.pembulatan_harga');

        return $unit > 0 ? (float) (ceil($harga / $unit) * $unit) : round($harga, 2);
    }
}
