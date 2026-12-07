<?php

namespace App\Tests\Unit;

use App\Support\ChartScale;
use App\Support\SvgPath;
use App\Tests\TestCase;

class GrafikTest extends TestCase
{
    public function test_skala_rapi_untuk_nilai_positif(): void
    {
        $s = ChartScale::rapi(0, 13_200_000);

        $this->assertSame(0.0, (float) $s['min']);
        $this->assertGreaterThanOrEqual(13_200_000, $s['max']);
        $this->assertSame(0.0, (float) $s['tanda'][0]);
        $this->assertEquals(5_000_000, $s['langkah']);
        $this->assertEquals([0, 5_000_000, 10_000_000, 15_000_000], $s['tanda']);
    }

    public function test_skala_memuat_nilai_negatif_dan_selalu_menyertakan_nol(): void
    {
        $s = ChartScale::rapi(-300_000, 410_000);

        $this->assertLessThanOrEqual(-300_000, $s['min']);
        $this->assertGreaterThanOrEqual(410_000, $s['max']);
        $this->assertContains(0.0, array_map('floatval', $s['tanda']));
    }

    public function test_skala_data_kosong_tidak_membagi_nol(): void
    {
        $s = ChartScale::rapi(0, 0);

        $this->assertGreaterThan($s['min'], $s['max']);
        $this->assertNotEmpty($s['tanda']);
    }

    public function test_format_sumbu_rupiah_singkat(): void
    {
        $this->assertSame('0', SvgPath::singkat(0));
        $this->assertSame('500', SvgPath::singkat(500));
        $this->assertSame('15rb', SvgPath::singkat(15_000));
        $this->assertSame('5jt', SvgPath::singkat(5_000_000));
        $this->assertSame('2,5jt', SvgPath::singkat(2_500_000));
        $this->assertSame('-300rb', SvgPath::singkat(-300_000));
        $this->assertSame('1,2M', SvgPath::singkat(1_200_000_000));
    }

    public function test_path_halus(): void
    {
        $this->assertSame('', SvgPath::halus([], 0, 100));
        $this->assertSame('M10 20', SvgPath::halus([[10.0, 20.0]], 0, 100));

        $d = SvgPath::halus([[0.0, 50.0], [50.0, 10.0], [100.0, 60.0]], 0, 100);
        $this->assertStringStartsWith('M0 50 C', $d);
        $this->assertSame(2, substr_count($d, 'C'));
        $this->assertStringEndsWith('100 60', $d);
    }

    public function test_control_point_dijepit_agar_kurva_tidak_keluar_sumbu(): void
    {
        // Lonjakan tajam akan membuat control point melampaui batas tanpa penjepitan.
        $d = SvgPath::halus([[0.0, 90.0], [10.0, 0.0], [20.0, 90.0]], 0, 100);
        preg_match_all('/C(\S+) (\S+) (\S+) (\S+)/', $d, $m);

        foreach (array_merge($m[2], $m[4]) as $y) {
            $this->assertGreaterThanOrEqual(0, (float) $y);
            $this->assertLessThanOrEqual(100, (float) $y);
        }
    }

    public function test_area_menutup_path(): void
    {
        $a = SvgPath::area('M0 10 C1 1 2 2 3 3', 0, 3, 100);

        $this->assertStringEndsWith('Z', $a);
        $this->assertStringContainsString('L3 100 L0 100', $a);
        $this->assertSame('', SvgPath::area('', 0, 3, 100));
    }
}
