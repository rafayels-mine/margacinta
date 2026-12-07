<?php

namespace App\Support;

/** Pembuat path SVG untuk grafik garis (tanpa pustaka JS; berfungsi offline). */
class SvgPath
{
    /**
     * Kurva halus (Catmull-Rom → Bezier kubik) melalui titik-titik. Nilai y
     * control point dijepit ke [$yMin, $yMax] agar kurva tidak melampaui sumbu.
     *
     * @param  list<array{0: float, 1: float}>  $titik
     */
    public static function halus(array $titik, float $yMin, float $yMax): string
    {
        $n = count($titik);
        if ($n === 0) {
            return '';
        }

        $f = fn (float $v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
        $d = 'M'.$f($titik[0][0]).' '.$f($titik[0][1]);

        if ($n === 1) {
            return $d;
        }

        $jepit = fn (float $y) => max($yMin, min($yMax, $y));

        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $titik[max($i - 1, 0)];
            $p1 = $titik[$i];
            $p2 = $titik[$i + 1];
            $p3 = $titik[min($i + 2, $n - 1)];

            $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6;
            $c1y = $jepit($p1[1] + ($p2[1] - $p0[1]) / 6);
            $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6;
            $c2y = $jepit($p2[1] - ($p3[1] - $p1[1]) / 6);

            $d .= ' C'.$f($c1x).' '.$f($c1y).' '.$f($c2x).' '.$f($c2y).' '.$f($p2[0]).' '.$f($p2[1]);
        }

        return $d;
    }

    /** Menutup path garis menjadi area sampai garis dasar (untuk isi gradasi). */
    public static function area(string $garis, float $xAwal, float $xAkhir, float $yDasar): string
    {
        if ($garis === '') {
            return '';
        }

        $f = fn (float $v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');

        return $garis.' L'.$f($xAkhir).' '.$f($yDasar).' L'.$f($xAwal).' '.$f($yDasar).' Z';
    }

    /** Format sumbu rupiah singkat: 1.500.000 → "1,5jt", 15.000 → "15rb". */
    public static function singkat(float $nilai): string
    {
        $abs = abs($nilai);
        $tanda = $nilai < 0 ? '-' : '';

        $ringkas = function (float $v, string $sufiks) use ($tanda) {
            $teks = rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');

            return $tanda.$teks.$sufiks;
        };

        return match (true) {
            $abs >= 1_000_000_000 => $ringkas($abs / 1_000_000_000, 'M'),
            $abs >= 1_000_000 => $ringkas($abs / 1_000_000, 'jt'),
            $abs >= 1_000 => $ringkas($abs / 1_000, 'rb'),
            default => $tanda.number_format($abs, 0, ',', '.'),
        };
    }
}
