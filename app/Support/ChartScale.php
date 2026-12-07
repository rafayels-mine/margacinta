<?php

namespace App\Support;

/** Skala sumbu Y "rapi" (kelipatan 1, 2, 2,5, 5 × 10^n). */
class ChartScale
{
    /**
     * @return array{min: float, max: float, langkah: float, tanda: list<float>}
     */
    public static function rapi(float $min, float $max, int $jumlahTanda = 4): array
    {
        $min = min($min, 0);
        $max = max($max, 0);

        if ($max - $min <= 0) {
            $max = 1;
        }

        $langkah = self::langkah(($max - $min) / $jumlahTanda);
        $bawah = floor($min / $langkah) * $langkah;
        $atas = ceil($max / $langkah) * $langkah;

        $tanda = [];
        for ($v = $bawah; $v <= $atas + $langkah / 1000; $v += $langkah) {
            $tanda[] = round($v, 6);
        }

        return ['min' => $bawah, 'max' => $atas, 'langkah' => $langkah, 'tanda' => $tanda];
    }

    private static function langkah(float $kasar): float
    {
        $eksp = floor(log10($kasar));
        $pecahan = $kasar / (10 ** $eksp);

        $bagus = match (true) {
            $pecahan <= 1 => 1,
            $pecahan <= 2 => 2,
            $pecahan <= 2.5 => 2.5,
            $pecahan <= 5 => 5,
            default => 10,
        };

        return $bagus * (10 ** $eksp);
    }
}
