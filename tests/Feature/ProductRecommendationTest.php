<?php

namespace App\Tests\Feature;

use App\Models\Produk;
use App\Services\GeminiService;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Mockery;

class ProductRecommendationTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_rekomendasi_hanya_memakai_produk_aktif_berstok_dan_membatasi_tiga_hasil(): void
    {
        $pertama = Produk::create(['nama_produk' => 'Dodol Nanas', 'harga_jual' => 10000, 'stok' => 8]);
        $kedua = Produk::create(['nama_produk' => 'Sale Pisang', 'harga_jual' => 12000, 'stok' => 5]);
        $ketiga = Produk::create(['nama_produk' => 'Opak Ketan', 'harga_jual' => 15000, 'stok' => 2]);
        $keempat = Produk::create(['nama_produk' => 'Rengginang', 'harga_jual' => 17000, 'stok' => 1]);
        $nonaktif = Produk::create(['nama_produk' => 'Produk Nonaktif', 'harga_jual' => 9000, 'stok' => 5, 'is_active' => false]);
        $habis = Produk::create(['nama_produk' => 'Produk Habis', 'harga_jual' => 8000, 'stok' => 0]);

        $responseAi = json_encode([
            'pesan' => 'Berikut pilihan oleh-oleh yang tersedia.',
            'rekomendasi' => [
                ['id' => $pertama->id_produk, 'nama' => 'Nama karangan', 'alasan' => 'Rasa manis untuk oleh-oleh.'],
                ['id' => $nonaktif->id_produk, 'nama' => 'Produk Nonaktif', 'alasan' => 'Tidak boleh muncul.'],
                ['id' => $kedua->id_produk, 'nama' => 'Sale Pisang', 'alasan' => 'Mudah dibawa bepergian.'],
                ['id' => 999999, 'nama' => 'Produk fiktif', 'alasan' => 'Tidak ada di katalog.'],
                ['id' => $pertama->id_produk + 0.5, 'nama' => 'Id pecahan', 'alasan' => 'Id harus berupa bilangan bulat.'],
                ['id' => $ketiga->id_produk, 'nama' => 'Opak Ketan', 'alasan' => 'Pilihan gurih untuk keluarga.'],
                ['id' => $keempat->id_produk, 'nama' => 'Rengginang', 'alasan' => 'Pilihan tambahan.'],
                ['id' => $habis->id_produk, 'nama' => 'Produk Habis', 'alasan' => 'Stok kosong.'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $gemini = Mockery::mock(GeminiService::class);
        $gemini->shouldReceive('generate')
            ->once()
            ->withArgs(function (string $prompt, string $systemPrompt) use ($nonaktif, $habis) {
                return str_contains($prompt, 'Kebutuhan pelanggan:')
                    && str_contains($prompt, 'Isi keranjang saat ini:')
                    && str_contains($systemPrompt, 'Gunakan harga persis seperti di daftar.')
                    && str_contains($systemPrompt, 'Rp 10.000')
                    && ! str_contains($systemPrompt, $nonaktif->nama_produk)
                    && ! str_contains($systemPrompt, $habis->nama_produk);
            })
            ->andReturn($responseAi);
        $this->instance(GeminiService::class, $gemini);

        $response = $this->actingAs($this->kasir())->postJson('/app/kasir/rekomendasi', [
            'kebutuhan' => 'oleh-oleh manis',
            'keranjang' => [['id_produk' => $pertama->id_produk, 'kuantitas' => 1]],
        ])->assertOk()
            ->assertJsonCount(3, 'rekomendasi')
            ->assertJsonPath('rekomendasi.0.nama', 'Dodol Nanas')
            ->assertJsonPath('rekomendasi.1.nama', 'Sale Pisang')
            ->assertJsonPath('rekomendasi.2.nama', 'Opak Ketan');

        $this->assertSame('Berikut pilihan oleh-oleh yang tersedia.', $response->json('pesan'));
    }

    public function test_respons_ai_tidak_valid_memberi_fallback(): void
    {
        Produk::create(['nama_produk' => 'Dodol Nanas', 'harga_jual' => 10000, 'stok' => 8]);
        $gemini = Mockery::mock(GeminiService::class);
        $gemini->shouldReceive('generate')->once()->andReturn('bukan JSON');
        $this->instance(GeminiService::class, $gemini);

        $this->actingAs($this->kasir())->postJson('/app/kasir/rekomendasi', [
            'kebutuhan' => 'camilan',
            'keranjang' => [],
        ])->assertOk()
            ->assertJsonPath('pesan', 'Rekomendasi AI sementara tidak tersedia. Silakan coba lagi nanti.')
            ->assertJsonCount(0, 'rekomendasi');
    }

    public function test_kasir_menampilkan_form_rekomendasi_dan_memakai_endpoint_terproteksi(): void
    {
        $this->actingAs($this->kasir());

        Livewire::test(\App\Livewire\KasirVisual::class)
            ->assertSee('Rekomendasi produk')
            ->assertSee('kasir\\/rekomendasi');
    }

    public function test_endpoint_membatasi_lima_permintaan_per_menit(): void
    {
        Produk::create(['nama_produk' => 'Dodol Nanas', 'harga_jual' => 10000, 'stok' => 8]);
        $kasir = $this->kasir();
        RateLimiter::clear('product-recommendation:'.$kasir->id_user.'|127.0.0.1');

        $gemini = Mockery::mock(GeminiService::class);
        $gemini->shouldReceive('generate')->times(5)->andReturn(json_encode([
            'pesan' => 'Tidak ada produk yang cocok.',
            'rekomendasi' => [],
        ], JSON_THROW_ON_ERROR));
        $this->instance(GeminiService::class, $gemini);

        $this->actingAs($kasir);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/app/kasir/rekomendasi', ['kebutuhan' => 'camilan', 'keranjang' => []])->assertOk();
        }
        $this->postJson('/app/kasir/rekomendasi', ['kebutuhan' => 'camilan', 'keranjang' => []])->assertTooManyRequests();
    }
}
