<?php

namespace App\Tests\Feature;

use App\Models\Hpp;
use App\Models\Produk;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HppDanHargaTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function payload(array $d, array $extra = []): array
    {
        return array_merge([
            'id_produk' => $d['produk']->id_produk,
            'jumlah_hasil' => 10,
            'alokasi' => [
                ['id_tenaga_kerja' => $this->tenagaKerja()->id_tenaga_kerja],
                ['id_overhead' => $this->overhead()->id_overhead],
            ],
        ], $extra);
    }

    public function test_hitung_hpp_bahan_tenaga_kerja_dan_overhead(): void
    {
        $d = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        $this->postJson('/hpp/hitung', $this->payload($d))
            ->assertOk()
            ->assertJsonPath('data.total_bahan', 25000)
            ->assertJsonPath('data.total_tenaga_kerja', 30000)
            ->assertJsonPath('data.total_overhead', 10000)
            ->assertJsonPath('data.total_biaya_produksi', 65000)
            ->assertJsonPath('data.hpp_per_unit', 6500);

        $this->assertSame(0, Hpp::count(), 'pratinjau tidak boleh menyimpan');
    }

    public function test_alokasi_bisa_dikoreksi_pengguna(): void
    {
        $d = $this->produkDenganBom();
        $tk = $this->tenagaKerja();
        $this->actingAs($this->pemilik());

        $this->postJson('/hpp/hitung', [
            'id_produk' => $d['produk']->id_produk,
            'jumlah_hasil' => 10,
            'alokasi' => [['id_tenaga_kerja' => $tk->id_tenaga_kerja, 'nilai' => 12000, 'dasar' => 'porsi 40% hari']],
        ])->assertJsonPath('data.total_tenaga_kerja', 12000)
            ->assertJsonPath('data.hpp_per_unit', 3700);
    }

    public function test_simpan_hpp_beserta_alokasi(): void
    {
        $d = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        $id = $this->postJson('/hpp', $this->payload($d))->assertCreated()->json('data.id_hpp');

        $this->assertDatabaseHas('hpp', ['id_hpp' => $id, 'hpp_per_unit' => 6500, 'total_biaya_produksi' => 65000]);
        $this->assertDatabaseCount('alokasi_biaya', 2);
        $this->getJson("/hpp/$id")->assertOk()->assertJsonCount(2, 'data.alokasi_biaya');
    }

    public function test_alokasi_tanpa_dasar_pembagian_ditolak_br04(): void
    {
        $d = $this->produkDenganBom();
        $oh = $this->overhead('Air', 5000, null);
        $this->actingAs($this->pemilik());

        $this->postJson('/hpp', [
            'id_produk' => $d['produk']->id_produk, 'jumlah_hasil' => 10,
            'alokasi' => [['id_overhead' => $oh->id_overhead]],
        ])->assertStatus(422)->assertJsonValidationErrors('alokasi.0.dasar');

        $this->assertSame(0, Hpp::count());
    }

    public function test_alokasi_harus_tepat_satu_sumber(): void
    {
        $d = $this->produkDenganBom();
        $tk = $this->tenagaKerja();
        $oh = $this->overhead();
        $this->actingAs($this->pemilik());

        $this->postJson('/hpp/hitung', [
            'id_produk' => $d['produk']->id_produk, 'jumlah_hasil' => 10,
            'alokasi' => [['id_tenaga_kerja' => $tk->id_tenaga_kerja, 'id_overhead' => $oh->id_overhead]],
        ])->assertStatus(422);
        $this->postJson('/hpp/hitung', [
            'id_produk' => $d['produk']->id_produk, 'jumlah_hasil' => 10, 'alokasi' => [['nilai' => 5]],
        ])->assertStatus(422);
    }

    public function test_jumlah_hasil_nol_atau_produk_tanpa_bom_ditolak(): void
    {
        $d = $this->produkDenganBom();
        $kosong = Produk::create(['nama_produk' => 'Tanpa BOM']);
        $this->actingAs($this->pemilik());

        $this->postJson('/hpp/hitung', ['id_produk' => $d['produk']->id_produk, 'jumlah_hasil' => 0])
            ->assertJsonValidationErrors('jumlah_hasil');
        $this->postJson('/hpp/hitung', ['id_produk' => $kosong->id_produk, 'jumlah_hasil' => 5])
            ->assertStatus(422)->assertJsonValidationErrors('id_produk');
    }

    public function test_perubahan_harga_bahan_tidak_mengubah_hpp_lama_br06(): void
    {
        $d = $this->produkDenganBom();
        $this->actingAs($this->pemilik());
        $id = $this->postJson('/hpp', $this->payload($d))->json('data.id_hpp');

        $this->putJson("/bahan-baku/{$d['tepung']->id_bahan}", ['nama_bahan' => 'Tepung', 'satuan' => 'kg', 'harga_beli' => 20000])->assertOk();

        // HPP lama tetap; hitungan berikutnya memakai harga baru (BR-05).
        $this->assertDatabaseHas('hpp', ['id_hpp' => $id, 'hpp_per_unit' => 6500]);
        $this->postJson('/hpp/hitung', $this->payload($d))
            ->assertJsonPath('data.total_bahan', 45000)
            ->assertJsonPath('data.hpp_per_unit', 8500);
    }

    public function test_kurangi_stok_saat_produksi_dan_tolak_jika_kurang(): void
    {
        $d = $this->produkDenganBom();
        $d['tepung']->forceFill(['stok' => 5])->save();   // butuh 2
        $d['gula']->forceFill(['stok' => 0.5])->save();   // butuh 1 -> kurang
        $this->actingAs($this->pemilik());

        $this->postJson('/hpp', $this->payload($d, ['kurangi_stok' => true]))
            ->assertStatus(422)->assertJsonValidationErrors('kurangi_stok');

        // Gagal total: tidak ada stok berkurang, tidak ada HPP tersimpan.
        $this->assertSame('5.00', $d['tepung']->fresh()->stok);
        $this->assertSame(0, Hpp::count());

        $d['gula']->forceFill(['stok' => 4])->save();
        $this->postJson('/hpp', $this->payload($d, ['kurangi_stok' => true]))->assertCreated();
        $this->assertSame('3.00', $d['tepung']->fresh()->stok);
        $this->assertSame('3.00', $d['gula']->fresh()->stok);
    }

    public function test_simulasi_margin_vs_markup(): void
    {
        $this->actingAs($this->pemilik());

        $this->postJson('/harga/simulasi', ['hpp_per_unit' => 6500, 'persen' => 40, 'metode' => 'markup'])
            ->assertOk()->assertJsonPath('data.harga_jual', 9100);
        $this->postJson('/harga/simulasi', ['hpp_per_unit' => 6500, 'persen' => 40, 'metode' => 'margin'])
            ->assertOk()->assertJsonPath('data.harga_jual', 10833.33);
        $this->postJson('/harga/simulasi', ['hpp_per_unit' => 6500, 'persen' => 100, 'metode' => 'margin'])
            ->assertJsonValidationErrors('persen');
    }

    public function test_simulasi_dari_id_hpp(): void
    {
        $d = $this->produkDenganBom();
        $this->actingAs($this->pemilik());
        $id = $this->postJson('/hpp', $this->payload($d))->json('data.id_hpp');

        $this->postJson('/harga/simulasi', ['id_hpp' => $id, 'persen' => 40, 'metode' => 'markup'])
            ->assertJsonPath('data.harga_jual', 9100);
    }

    public function test_tetapkan_harga_di_bawah_hpp_memberi_peringatan_tetapi_tersimpan(): void
    {
        $d = $this->produkDenganBom();
        $this->actingAs($this->pemilik());
        $this->postJson('/hpp', $this->payload($d));

        $this->putJson("/produk/{$d['produk']->id_produk}/harga", ['harga_jual' => 5000])
            ->assertOk()
            ->assertJsonPath('data.peringatan.0.kode', 'DI_BAWAH_HPP');

        $this->assertSame('5000.00', $d['produk']->fresh()->harga_jual);
    }

    public function test_rekomendasi_harga_hanya_berlaku_setelah_diterima_pemilik(): void
    {
        $d = $this->produkDenganBom();
        $this->actingAs($this->pemilik());
        $idHpp = $this->postJson('/hpp', $this->payload($d))->json('data.id_hpp');

        $rek = $this->postJson('/harga/rekomendasi', ['id_hpp' => $idHpp, 'persen' => 40, 'metode' => 'markup'])
            ->assertCreated()->assertJsonPath('data.rekomendasi.status', 'menunggu');
        $idRek = $rek->json('data.rekomendasi.id_rekomendasi');

        $this->assertNull($d['produk']->fresh()->harga_jual, 'AI tidak boleh mengubah harga sendiri (BR-07)');

        $this->postJson("/harga/rekomendasi/$idRek/terima")->assertOk();
        $this->assertSame('9100.00', $d['produk']->fresh()->harga_jual);

        $this->postJson("/harga/rekomendasi/$idRek/terima")->assertStatus(422);
        $this->postJson("/harga/rekomendasi/$idRek/tolak")->assertStatus(422);
    }

    public function test_tolak_rekomendasi_tidak_mengubah_harga(): void
    {
        $d = $this->produkDenganBom(7000);
        $this->actingAs($this->pemilik());
        $idHpp = $this->postJson('/hpp', $this->payload($d))->json('data.id_hpp');
        $idRek = $this->postJson('/harga/rekomendasi', ['id_hpp' => $idHpp, 'persen' => 40, 'metode' => 'markup'])
            ->json('data.rekomendasi.id_rekomendasi');

        $this->postJson("/harga/rekomendasi/$idRek/tolak")->assertOk()->assertJsonPath('data.status', 'ditolak');
        $this->assertSame('7000.00', $d['produk']->fresh()->harga_jual);
    }
}
