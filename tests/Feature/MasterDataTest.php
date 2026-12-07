<?php

namespace App\Tests\Feature;

use App\Models\BahanBaku;
use App\Models\LogAktivitas;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class MasterDataTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_crud_bahan_baku(): void
    {
        $this->actingAs($this->pemilik());

        $id = $this->postJson('/bahan-baku', ['nama_bahan' => 'Garam', 'satuan' => 'kg', 'harga_beli' => 8000])
            ->assertCreated()->json('data.id_bahan');

        $this->putJson("/bahan-baku/$id", ['nama_bahan' => 'Garam Halus', 'satuan' => 'kg', 'harga_beli' => 9000])
            ->assertOk()->assertJsonPath('data.nama_bahan', 'Garam Halus');

        $this->getJson('/bahan-baku?cari=halus')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/bahan-baku/$id")->assertOk();
        $this->assertDatabaseMissing('bahan_baku', ['id_bahan' => $id]);
    }

    public function test_validasi_bahan_baku_wajib_nama_satuan_dan_harga_tidak_negatif(): void
    {
        $this->actingAs($this->pemilik())
            ->postJson('/bahan-baku', ['harga_beli' => -1])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama_bahan', 'satuan', 'harga_beli']);
    }

    public function test_stok_tidak_bisa_diisi_lewat_form_master(): void
    {
        $this->actingAs($this->pemilik())
            ->postJson('/bahan-baku', ['nama_bahan' => 'Garam', 'satuan' => 'kg', 'harga_beli' => 1, 'stok' => 999])
            ->assertCreated()->assertJsonPath('data.stok', '0.00');
    }

    public function test_bahan_yang_dipakai_bom_tidak_bisa_dihapus(): void
    {
        ['tepung' => $tepung] = $this->produkDenganBom();

        $this->actingAs($this->pemilik())->deleteJson("/bahan-baku/{$tepung->id_bahan}")->assertStatus(409);
        $this->assertDatabaseHas('bahan_baku', ['id_bahan' => $tepung->id_bahan]);
    }

    public function test_produk_dengan_hpp_tidak_bisa_dihapus(): void
    {
        ['produk' => $produk] = $this->produkDenganBom();
        $owner = $this->pemilik();
        $this->actingAs($owner)->postJson('/hpp', ['id_produk' => $produk->id_produk, 'jumlah_hasil' => 5])->assertCreated();

        $this->deleteJson("/produk/{$produk->id_produk}")->assertStatus(409);
    }

    public function test_tenaga_kerja_dan_overhead_crud_dan_validasi(): void
    {
        $this->actingAs($this->pemilik());

        $this->postJson('/tenaga-kerja', ['jenis' => 'Penggoreng', 'biaya' => 50000, 'satuan_waktu' => 'hari'])->assertCreated();
        $this->postJson('/tenaga-kerja', ['jenis' => 'X', 'biaya' => 1, 'satuan_waktu' => 'minggu'])
            ->assertJsonValidationErrors('satuan_waktu');
        $this->postJson('/overhead', ['nama' => 'Listrik', 'biaya' => 100000, 'dasar_pembagian' => 'jam mesin'])->assertCreated();
        $this->getJson('/overhead')->assertJsonCount(1, 'data');
    }

    public function test_bom_dibuat_dan_hanya_satu_yang_aktif(): void
    {
        ['produk' => $produk, 'gula' => $gula] = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        $this->postJson("/produk/{$produk->id_produk}/bom", [
            'detail' => [['id_bahan' => $gula->id_bahan, 'jumlah' => 3]],
        ])->assertCreated()->assertJsonPath('data.versi', '2.0');

        $this->assertSame(1, $produk->bom()->where('is_active', true)->count());
    }

    public function test_bom_menolak_bahan_tidak_terdaftar_dan_bahan_duplikat(): void
    {
        ['produk' => $produk, 'gula' => $gula] = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        $this->postJson("/produk/{$produk->id_produk}/bom", ['detail' => [['id_bahan' => 9999, 'jumlah' => 1]]])
            ->assertJsonValidationErrors('detail.0.id_bahan');
        $this->postJson("/produk/{$produk->id_produk}/bom", ['detail' => [
            ['id_bahan' => $gula->id_bahan, 'jumlah' => 1],
            ['id_bahan' => $gula->id_bahan, 'jumlah' => 2],
        ]])->assertStatus(422);
    }

    public function test_bom_update_mengganti_komposisi(): void
    {
        ['produk' => $produk, 'gula' => $gula] = $this->produkDenganBom();
        $bom = $produk->bom()->first();
        $this->actingAs($this->pemilik());

        $this->putJson("/bom/{$bom->id_bom}", ['detail' => [['id_bahan' => $gula->id_bahan, 'jumlah' => 7]]])->assertOk();

        $this->assertSame(1, $bom->bomDetail()->count());
        $this->assertSame('7.00', $bom->bomDetail()->first()->jumlah);
    }

    public function test_perubahan_data_master_tercatat_di_log_aktivitas(): void
    {
        $owner = $this->pemilik();
        $this->actingAs($owner);

        $id = $this->postJson('/bahan-baku', ['nama_bahan' => 'Garam', 'satuan' => 'kg', 'harga_beli' => 8000])->json('data.id_bahan');
        $this->putJson("/bahan-baku/$id", ['nama_bahan' => 'Garam', 'satuan' => 'kg', 'harga_beli' => 9500]);

        $log = LogAktivitas::where('model', 'BahanBaku')->where('aktivitas', 'ubah')->first();

        $this->assertNotNull($log);
        $this->assertSame($owner->id_user, $log->id_user);
        $this->assertEquals(['dari' => '8000.00', 'ke' => '9500'], $log->perubahan['harga_beli']);
        $this->assertSame(1, BahanBaku::count());
    }
}
