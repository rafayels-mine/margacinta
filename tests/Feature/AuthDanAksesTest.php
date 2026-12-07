<?php

namespace App\Tests\Feature;

use App\Models\User;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthDanAksesTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_login_berhasil_dan_mengembalikan_role(): void
    {
        $u = User::factory()->kasir()->create(['email' => 'k@x.test', 'password' => 'rahasia123']);

        $this->postJson('/login', ['email' => 'k@x.test', 'password' => 'rahasia123'])
            ->assertOk()
            ->assertJsonPath('data.role', 'kasir');

        $this->assertAuthenticatedAs($u);
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        User::factory()->create(['email' => 'k@x.test', 'password' => 'rahasia123']);

        $this->postJson('/login', ['email' => 'k@x.test', 'password' => 'salah'])
            ->assertStatus(422);
        $this->assertGuest();
    }

    public function test_login_dibatasi_setelah_terlalu_banyak_percobaan(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', ['email' => 'a@x.test', 'password' => 'x']);
        }

        $this->postJson('/login', ['email' => 'a@x.test', 'password' => 'x'])->assertStatus(429);
    }

    public function test_logout(): void
    {
        $this->actingAs($this->pemilik())->postJson('/logout')->assertOk();
        $this->assertGuest();
    }

    public function test_tamu_ditolak_401(): void
    {
        $this->getJson('/me')->assertUnauthorized();
        $this->getJson('/bahan-baku')->assertUnauthorized();
        $this->postJson('/penjualan', [])->assertUnauthorized();
    }

    public function test_kasir_hanya_boleh_penjualan_dan_lihat_produk(): void
    {
        $kasir = $this->actingAs($this->kasir());

        $kasir->getJson('/penjualan/produk')->assertOk();
        $kasir->getJson('/produk')->assertOk();
        $kasir->getJson('/bahan-baku')->assertForbidden();
        $kasir->getJson('/hpp')->assertForbidden();
        $kasir->getJson('/tenaga-kerja')->assertForbidden();
        $kasir->getJson('/pembelian')->assertForbidden();
        $kasir->getJson('/laporan/ringkasan?mulai=2025-01-01&sampai=2025-01-31')->assertForbidden();
        $kasir->postJson('/produk', ['nama_produk' => 'X'])->assertForbidden();
    }

    public function test_karyawan_produksi_hanya_lihat(): void
    {
        $ini = $this->actingAs($this->produksi());

        $ini->getJson('/bahan-baku')->assertOk();
        $ini->getJson('/produk')->assertOk();
        $ini->postJson('/bahan-baku', ['nama_bahan' => 'X', 'satuan' => 'kg', 'harga_beli' => 1])->assertForbidden();
        $ini->postJson('/produk', ['nama_produk' => 'X'])->assertForbidden();
        $ini->getJson('/hpp')->assertForbidden();
        $ini->postJson('/penjualan', [])->assertForbidden();
    }

    public function test_pemilik_boleh_semua_area(): void
    {
        $p = $this->actingAs($this->pemilik());

        foreach (['/bahan-baku', '/produk', '/tenaga-kerja', '/overhead', '/hpp', '/pembelian', '/pengeluaran', '/penjualan'] as $url) {
            $p->getJson($url)->assertOk();
        }
    }
}
