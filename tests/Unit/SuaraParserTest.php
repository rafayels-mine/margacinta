<?php

namespace App\Tests\Unit;

use App\Services\SuaraParser;
use App\Tests\TestCase;
use Illuminate\Support\Collection;

class SuaraParserTest extends TestCase
{
    private function kategori(): Collection
    {
        return collect([
            (object) ['id_overhead' => 1, 'nama' => 'Listrik'],
            (object) ['id_overhead' => 2, 'nama' => 'Gas LPG'],
            (object) ['id_overhead' => 3, 'nama' => 'Kemasan Plastik'],
        ]);
    }

    public function test_contoh_dari_prd_beli_gas_20_ribu(): void
    {
        $hasil = (new SuaraParser())->urai('Beli gas 20 ribu', $this->kategori());

        $this->assertSame(20000.0, $hasil['nominal']);
        $this->assertSame(2, $hasil['id_overhead']);
        $this->assertTrue($hasil['perlu_konfirmasi']);
    }

    public function test_variasi_penulisan_nominal(): void
    {
        $p = new SuaraParser();

        $this->assertSame(20000.0, $p->cariNominal('Rp 20.000'));
        $this->assertSame(1500000.0, $p->cariNominal('bayar listrik 1,5 juta'));
        $this->assertSame(15000.0, $p->cariNominal('plastik 15rb'));
        $this->assertSame(2500000.0, $p->cariNominal('2.500.000'));
        $this->assertSame(50000.0, $p->cariNominal('50k'));
    }

    public function test_tanpa_nominal_atau_kategori(): void
    {
        $hasil = (new SuaraParser())->urai('beli sesuatu', $this->kategori());

        $this->assertNull($hasil['nominal']);
        $this->assertNull($hasil['id_overhead']);
        $this->assertTrue($hasil['perlu_konfirmasi']);
    }

    public function test_kategori_dengan_kata_terbanyak_menang(): void
    {
        $hasil = (new SuaraParser())->urai('kemasan plastik 30 ribu', $this->kategori());

        $this->assertSame(3, $hasil['id_overhead']);
    }
}
