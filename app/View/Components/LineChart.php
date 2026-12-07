<?php

namespace App\View\Components;

use App\Support\ChartScale;
use App\Support\SvgPath;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Grafik garis SVG dirender di server (tanpa JS/CDN).
 *
 * @phpstan-type Seri array{nama: string, warna: string, nilai: list<float|int>}
 */
class LineChart extends Component
{
    public const W = 800;

    public array $kisi = [];

    public array $garis = [];

    public array $labelX = [];

    public int $tinggiViewBox;

    public function __construct(
        public array $series,
        public array $labels,
        public string $id = 'grafik',
        public int $tinggi = 260,
        public string $ringkasan = 'Grafik garis',
    ) {
        $kiri = 52;
        $kanan = 16;
        $atas = 12;
        $bawah = 30;
        $this->tinggiViewBox = $tinggi;
        $h = $tinggi - $atas - $bawah;
        $w = self::W - $kiri - $kanan;

        $semua = array_merge(...array_map(fn ($s) => array_map('floatval', $s['nilai']), $this->series ?: [['nilai' => [0]]]));
        $skala = ChartScale::rapi($semua ? min($semua) : 0, $semua ? max($semua) : 0);
        $rentang = $skala['max'] - $skala['min'];

        $y = fn (float $v) => $atas + $h - (($v - $skala['min']) / $rentang) * $h;

        foreach ($skala['tanda'] as $t) {
            $this->kisi[] = ['y' => round($y($t), 2), 'label' => SvgPath::singkat($t), 'nol' => abs($t) < 1e-9];
        }

        $n = max(1, count($this->labels));
        $x = fn (int $i) => $n === 1 ? $kiri + $w / 2 : $kiri + $w * $i / ($n - 1);

        foreach ($this->series as $s) {
            $titik = [];
            foreach (array_values($s['nilai']) as $i => $v) {
                $titik[] = [$x($i), $y((float) $v)];
            }
            $d = SvgPath::halus($titik, $atas, $atas + $h);
            $this->garis[] = [
                'nama' => $s['nama'],
                'warna' => $s['warna'],
                'd' => $d,
                'area' => SvgPath::area($d, $x(0), $x($n - 1), $y(0)),
                'titik' => count($titik) <= 12 ? $titik : [],
            ];
        }

        // Label X: tampilkan paling banyak ±8 agar tidak bertumpuk.
        $selang = (int) ceil($n / 8);
        foreach ($this->labels as $i => $label) {
            if ($i % $selang === 0) {
                $this->labelX[] = ['x' => round($x($i), 2), 'label' => $label];
            }
        }
        $this->labelX = array_map(fn ($l) => $l + ['y' => $tinggi - 8], $this->labelX);
    }

    public function render(): View
    {
        return view('components.line-chart');
    }
}
