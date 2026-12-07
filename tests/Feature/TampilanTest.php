<?php

namespace App\Tests\Feature;

use App\Models\User;
use App\Support\Format;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TampilanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_halaman_login_tampil_dengan_bahasa_indonesia(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Masuk ke akun Anda')
            ->assertSee('Kata sandi')
            ->assertSee('name="_token"', false)
            ->assertSee('lang="id"', false);
    }

    public function test_pengguna_terautentikasi_dari_halaman_login_diarahkan_ke_dashboard(): void
    {
        $this->actingAs($this->kasir())->get('/login')->assertRedirect('/dashboard');
    }

    public function test_login_lewat_form_mengarahkan_ke_dashboard(): void
    {
        User::factory()->kasir()->create(['email' => 'k@x.test', 'password' => 'rahasia123']);

        $this->post('/login', ['email' => 'k@x.test', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Mau mengerjakan apa?');
    }

    public function test_login_salah_kembali_dengan_pesan_galat_pada_field(): void
    {
        $this->from('/login')->post('/login', ['email' => 'x@x.test', 'password' => 'salah'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->get('/login')->assertSee('Email atau kata sandi salah.');
    }

    public function test_logout_lewat_form_kembali_ke_login(): void
    {
        $this->actingAs($this->kasir())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_tetap_mengembalikan_json_untuk_klien_api(): void
    {
        User::factory()->create(['email' => 'p@x.test', 'password' => 'rahasia123']);

        $this->postJson('/login', ['email' => 'p@x.test', 'password' => 'rahasia123'])->assertOk()->assertJsonPath('data.role', 'pemilik');
        $this->getJson('/login')->assertUnauthorized();
    }

    public function test_layout_memuat_aset_lokal_tanpa_cdn_dan_toast_dialog(): void
    {
        $html = $this->actingAs($this->pemilik())->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('css/app.css', $html);
        $this->assertStringContainsString('livewire', $html);
        $this->assertStringContainsString('name="viewport"', $html);
        $this->assertStringContainsString('role="alertdialog"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertDoesNotMatchRegularExpression('#https?://(cdn|unpkg|cdnjs)#', $html, 'NFR-07: aset harus lokal');
    }

    public function test_menu_pemilik_lengkap(): void
    {
        $this->actingAs($this->pemilik())->get('/dashboard')
            ->assertSee('Bahan Baku')->assertSee('Tenaga Kerja')->assertSee('Analisis Keuntungan')->assertSee('Harga Rekomendasi (AI)')
            ->assertSee('Penjualan')->assertSee('Laporan')->assertSee('Pengeluaran')->assertSee('Pembelian');
    }

    public function test_urutan_menu_pemilik(): void
    {
        $html = $this->actingAs($this->pemilik())->get('/dashboard')->getContent();
        preg_match('/<nav[^>]*aria-label="Navigasi"[^>]*>(.*?)<\/nav>/s', $html, $matches);

        $menu = $matches[1] ?? '';
        $labels = ['Dashboard', 'Produk', 'Penjualan', 'Riwayat Transaksi', 'Pengeluaran', 'Pembelian', 'Perhitungan', 'Master Data', 'Laporan'];
        $positions = array_map(fn ($label) => strpos($menu, $label), $labels);

        $this->assertNotContains(false, $positions);
        $this->assertSame($positions, array_values(array_unique($positions)));
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);
    }

    public function test_menu_kasir_hanya_kasir_dan_riwayat(): void
    {
        $this->actingAs($this->kasir())->get('/dashboard')
            ->assertSee('Penjualan')->assertSee('Riwayat Transaksi')
            ->assertDontSee('Bahan Baku')->assertDontSee('Analisis Keuntungan')->assertDontSee('Laporan');
    }

    public function test_menu_karyawan_produksi_hanya_lihat_bahan_dan_produk(): void
    {
        $this->actingAs($this->produksi())->get('/dashboard')
            ->assertSee('Bahan Baku')->assertSee('Produk')
            ->assertDontSee('Penjualan')->assertDontSee('Tenaga Kerja')->assertDontSee('Laporan');
    }

    public function test_menu_halaman_yang_belum_ada_tampil_nonaktif_segera(): void
    {
        // Semua halaman Tahap 4 sudah ada; uji mekanismenya dengan menu yang rutenya belum terdaftar.
        config(['navigation' => array_merge(config('navigation'), [[
            'judul' => null,
            'items' => [['label' => 'Fitur Mendatang', 'route' => 'halaman.belum-ada', 'icon' => 'home', 'roles' => ['pemilik']]],
        ]])]);

        $this->actingAs($this->pemilik())->get('/dashboard')
            ->assertSee('Fitur Mendatang')->assertSee('Segera')->assertSee('aria-disabled="true"', false);
    }

    public function test_dashboard_pemilik_menampilkan_statistik_rupiah(): void
    {
        $this->actingAs($this->pemilik())->get('/dashboard')
            ->assertOk()->assertSee('Total Penjualan')->assertSee('Laba Kotor')->assertSee('Rp 0');
    }

    public function test_panduan_ui_hanya_pemilik_dan_hanya_saat_debug(): void
    {
        config(['app.debug' => true]);
        $this->actingAs($this->pemilik())->get('/panduan-ui')->assertOk()
            ->assertSee('Tombol')->assertSee('Keadaan kosong')->assertSee('Rp 12.500');

        $this->actingAs($this->kasir())->get('/panduan-ui')->assertForbidden();

        config(['app.debug' => false]);
        $this->actingAs($this->pemilik())->get('/panduan-ui')->assertNotFound();
    }

    public function test_komponen_input_menampilkan_galat_dan_nilai_lama(): void
    {
        $html = $this->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['email' => 'Email wajib diisi.']))])
            ->get('/login')->getContent();

        $this->assertStringContainsString('Email wajib diisi.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }

    public function test_flash_session_menjadi_toast(): void
    {
        $this->actingAs($this->pemilik())->withSession(['success' => 'Bahan tersimpan.'])->get('/dashboard')
            ->assertSee('Bahan tersimpan.');
    }

    /** Regresi: @js di dalam tag <x-...> tidak dikompilasi dan bocor mentah ke browser (JS tidak valid). */
    public function test_tidak_ada_direktif_js_di_dalam_atribut_tag_komponen(): void
    {
        $bermasalah = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! str_ends_with((string) $file, '.blade.php')) {
                continue;
            }
            if (preg_match('/<x-[a-z.\-]+(?:\s[^>]*)?@js\(/s', file_get_contents((string) $file))) {
                $bermasalah[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', (string) $file);
            }
        }

        $this->assertSame([], $bermasalah, 'Gunakan elemen HTML biasa, bukan <x-...>, bila atribut memakai @js.');
    }

    public function test_halaman_tidak_membocorkan_direktif_blade_mentah(): void
    {
        $this->actingAs($this->pemilik());

        foreach (['/dashboard', '/app/bahan-baku', '/app/produk', '/app/hpp', '/app/margin', '/app/rekomendasi', '/app/pembelian', '/app/biaya', '/app/laporan', '/app/kasir', '/app/transaksi'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('@js(', $html, "direktif bocor di $url");
            $this->assertStringNotContainsString('@php', $html, "direktif bocor di $url");
        }
    }

    public function test_form_livewire_memakai_novalidate_agar_validasi_server_berbahasa_indonesia_tampil(): void
    {
        foreach (glob(resource_path('views/livewire/*.blade.php')) as $file) {
            $isi = file_get_contents($file);
            if (preg_match_all('/<form[^>]*wire:submit[^>]*>/', $isi, $m)) {
                foreach ($m[0] as $tag) {
                    $this->assertStringContainsString('novalidate', $tag, basename($file));
                }
            }
        }
    }

    public function test_format_rupiah_dan_angka(): void
    {
        $this->assertSame('Rp 1.250.000', Format::rupiah(1250000));
        $this->assertSame('-Rp 5.000', Format::rupiah(-5000));
        $this->assertSame('Rp 6.500,50', Format::rupiah(6500.5, 2));
        $this->assertSame('Rp 0', Format::rupiah(null));
        $this->assertSame('1.234,5', Format::angka(1234.5, 1));
    }
}
