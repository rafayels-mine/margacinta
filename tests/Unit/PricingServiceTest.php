<?php

namespace App\Tests\Unit;

use App\Enums\MetodeMargin;
use App\Services\PricingService;
use App\Tests\TestCase;
use InvalidArgumentException;

class PricingServiceTest extends TestCase
{
    private PricingService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new PricingService();
        config(['desamarga.guardrail.margin_minimum' => 10, 'desamarga.guardrail.margin_maksimum' => 70]);
        config(['desamarga.pembulatan_harga' => 0]);
    }

    public function test_markup_dihitung_dari_hpp(): void
    {
        $this->assertSame(9100.0, $this->svc->hitungHargaJual(6500, 40, MetodeMargin::Markup));
    }

    public function test_margin_dihitung_dari_harga_jual(): void
    {
        $this->assertSame(10833.33, $this->svc->hitungHargaJual(6500, 40, MetodeMargin::Margin));
    }

    public function test_markup_dan_margin_berbeda_untuk_persen_sama(): void
    {
        $this->assertNotSame(
            $this->svc->hitungHargaJual(1000, 25, MetodeMargin::Markup),
            $this->svc->hitungHargaJual(1000, 25, MetodeMargin::Margin),
        );
    }

    public function test_margin_100_persen_atau_lebih_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->svc->hitungHargaJual(1000, 100, MetodeMargin::Margin);
    }

    public function test_persen_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->svc->hitungHargaJual(1000, -5, MetodeMargin::Markup);
    }

    public function test_pembulatan_ke_atas(): void
    {
        config(['desamarga.pembulatan_harga' => 500]);

        $this->assertSame(11000.0, $this->svc->hitungHargaJual(6500, 40, MetodeMargin::Margin));
    }

    public function test_margin_dan_markup_dari_harga(): void
    {
        $this->assertSame(40.0, $this->svc->marginDariHarga(6000, 10000));
        $this->assertSame(66.67, $this->svc->markupDariHarga(6000, 10000));
        $this->assertSame(0.0, $this->svc->marginDariHarga(6000, 0));
    }

    public function test_guardrail_harga_di_bawah_hpp(): void
    {
        $w = $this->svc->guardrail(6500, 6000);

        $this->assertSame('DI_BAWAH_HPP', $w[0]['kode']);
        $this->assertSame('bahaya', $w[0]['level']);
    }

    public function test_guardrail_margin_rendah_dan_tinggi(): void
    {
        $this->assertSame('MARGIN_RENDAH', $this->svc->guardrail(1000, 1050)[0]['kode']);
        $this->assertSame('MARGIN_TERLALU_TINGGI', $this->svc->guardrail(1000, 10000)[0]['kode']);
    }

    public function test_guardrail_tanpa_peringatan_pada_harga_wajar(): void
    {
        $this->assertSame([], $this->svc->guardrail(6500, 10000));
    }

    public function test_simulasi_lengkap(): void
    {
        $s = $this->svc->simulasi(6500, 40, MetodeMargin::Margin);

        $this->assertSame(10833.33, $s['harga_jual']);
        $this->assertSame(4333.33, $s['keuntungan_per_unit']);
        $this->assertSame(40.0, $s['margin_persen']);
        $this->assertSame([], $s['peringatan']);
    }
}
