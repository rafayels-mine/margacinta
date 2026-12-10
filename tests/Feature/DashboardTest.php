<?php

namespace App\Tests\Feature;

use App\Models\DetailPenjualan;
use App\Models\Hpp;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PencatatanBiaya;
use App\Models\Produk;
use App\Models\RekomendasiHarga;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\DashboardService;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DashboardTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function jual(User $u, Produk $p, float $qty, Carbon $waktu): TransaksiPenjualan
    {
        $total = $qty * (float) $p->harga_jual;
        $t = TransaksiPenjualan::create(['id_user' => $u->id_user, 'tanggal' => $waktu, 'total' => $total, 'payment_status' => 'lunas']);
        DetailPenjualan::create(['id_penjualan' => $t->id_penjualan, 'id_produk' => $p->id_produk, 'kuantitas' => $qty, 'harga_satuan' => $p->harga_jual, 'subtotal' => $total]);
        Pembayaran::create(['id_penjualan' => $t->id_penjualan, 'metode' => 'tunai', 'jumlah' => $total, 'tanggal' => $waktu, 'status' => 'lunas']);

        return $t;
    }

    private function hpp(Produk $p, float $perUnit, ?Carbon $tgl = null): Hpp
    {
        return Hpp::create([
            'id_produk' => $p->id_produk, 'id_user' => User::factory()->create()->id_user, 'tanggal' => ($tgl ?? now())->toDateString(),
            'jumlah_hasil' => 10, 'total_biaya_produksi' => $perUnit * 10, 'hpp_per_unit' => $perUnit,
        ]);
    }

    private function svc(): DashboardService
    {
        return app(DashboardService::class);
    }

    public function test_persen_perubahan(): void
    {
        $this->assertSame(50.0, $this->svc()->persen(150, 100));
        $this->assertSame(-50.0, $this->svc()->persen(50, 100));
        $this->assertSame(0.0, $this->svc()->persen(100, 100));
        $this->assertNull($this->svc()->persen(100, 0), 'tanpa pembanding => tidak ada persen yang menyesatkan');
    }

    public function test_perbandingan_dengan_rentang_hari_sama_pada_bulan_lalu(): void
    {
        $now = Carbon::parse('2026-11-17 12:00:00');
        $kasir = $this->kasir();
        $p = Produk::create(['nama_produk' => 'Kue', 'harga_jual' => 10000]);

        $this->jual($kasir, $p, 10, $now->copy()->subDays(2));                       // bulan ini: 100.000
        $this->jual($kasir, $p, 5, Carbon::parse('2026-10-10 09:00:00'));            // bulan lalu (hari ke-10 ≤ 17): 50.000
        $this->jual($kasir, $p, 99, Carbon::parse('2026-10-25 09:00:00'));           // bulan lalu tapi di luar rentang 1–17: diabaikan

        $d = $this->svc()->pemilik($now);

        $this->assertEquals(100000, $d['ringkasan']['penjualan']);
        $this->assertSame(100.0, $d['perubahan']['penjualan']);
        $this->assertSame(0.0, $d['perubahan']['transaksi'], 'jumlah transaksi sama-sama 1');
    }

    public function test_tren_harian_menghitung_penjualan_pengeluaran_dan_laba(): void
    {
        $now = Carbon::parse('2026-11-17 12:00:00');
        $kasir = $this->kasir();
        $oh = $this->overhead();
        $p = Produk::create(['nama_produk' => 'Kue', 'harga_jual' => 10000]);
        $this->hpp($p, 6500, $now->copy()->subDays(5));

        $this->jual($kasir, $p, 3, $now);                                            // 30.000, HPP 19.500
        PencatatanBiaya::create(['id_user' => $kasir->id_user, 'id_overhead' => $oh->id_overhead, 'tanggal' => $now, 'jumlah' => 4000, 'sumber' => 'manual']);
        Pembelian::create(['id_user' => $kasir->id_user, 'tanggal' => $now, 'total' => 8000]);

        $t = $this->svc()->pemilik($now)['tren']['7'];

        $this->assertCount(7, $t['labels']);
        $this->assertSame(['Rab', 'Kam', 'Jum', 'Sab', 'Min', 'Sen', 'Sel'], $t['labels'], '17 Nov 2026 = Selasa; urutan berakhir di hari ini');
        $this->assertEquals(30000, $t['penjualan'][6]);
        $this->assertEquals(12000, $t['pengeluaran'][6], 'biaya 4.000 + pembelian 8.000');
        $this->assertEquals(30000 - 19500 - 4000, $t['laba'][6], 'laba = penjualan - HPP - biaya operasional (bahan sudah di HPP)');
        $this->assertSame(1, $t['transaksi'][6]);
        $this->assertEquals(0, $t['penjualan'][0]);
    }

    public function test_tren_30_hari_dan_bulan_berjalan(): void
    {
        $now = Carbon::parse('2026-11-17 12:00:00');
        $t = $this->svc()->pemilik($now)['tren'];

        $this->assertCount(30, $t['30']['labels']);
        $this->assertCount(17, $t['bulan']['labels'], '1–17 November');
        $this->assertSame('01/11', $t['bulan']['labels'][0]);
    }

    public function test_aktivitas_terbaru_digabung_dan_diurutkan(): void
    {
        $now = Carbon::parse('2026-11-17 12:00:00');
        Carbon::setTestNow($now);
        $kasir = $this->kasir();
        $oh = $this->overhead('Gas LPG');
        $p = Produk::create(['nama_produk' => 'Es Teh Manis', 'harga_jual' => 5000]);

        PencatatanBiaya::create(['id_user' => $kasir->id_user, 'id_overhead' => $oh->id_overhead, 'tanggal' => $now->copy()->subHours(3), 'jumlah' => 20000, 'sumber' => 'ikon']);
        $this->jual($kasir, $p, 1, $now->copy()->subMinutes(10));
        Pembelian::create(['id_user' => $kasir->id_user, 'tanggal' => $now->copy()->subHour(), 'pemasok' => 'Toko Makmur', 'total' => 850000]);

        $a = $this->svc()->aktivitas();
        Carbon::setTestNow();

        $this->assertCount(3, $a);
        $this->assertSame('Transaksi baru: Es Teh Manis', $a[0]['judul']);
        $this->assertStringContainsString('Rp 5.000', $a[0]['detail']);
        $this->assertStringContainsString('10 menit yang lalu', $a[0]['detail']);
        $this->assertSame('Pembelian bahan: Toko Makmur', $a[1]['judul']);
        $this->assertSame('Pengeluaran: Gas LPG', $a[2]['judul']);
    }

    public function test_rekomendasi_memprioritaskan_yang_menunggu_dan_menghitung_persen(): void
    {
        $this->assertNull($this->svc()->rekomendasi());

        $p = Produk::create(['nama_produk' => 'Kue Kelapa', 'harga_jual' => 50000]);
        $h = $this->hpp($p, 18500);
        RekomendasiHarga::create(['id_hpp' => $h->id_hpp, 'id_produk' => $p->id_produk, 'harga_rekomendasi' => 54000, 'margin_target' => 40, 'status' => 'menunggu']);
        RekomendasiHarga::create(['id_hpp' => $h->id_hpp, 'id_produk' => $p->id_produk, 'harga_rekomendasi' => 70000, 'margin_target' => 60, 'status' => 'ditolak']);

        $r = $this->svc()->rekomendasi();

        $this->assertSame('Kue Kelapa', $r['produk']);
        $this->assertSame(54000.0, $r['usulan']);
        $this->assertSame(8.0, $r['persen']);
        $this->assertSame('menunggu', $r['status']);
    }

    public function test_perhitungan_penting_dan_margin(): void
    {
        $this->assertSame(['hpp' => null, 'harga_rekomendasi' => null, 'margin' => null], $this->svc()->perhitungan());

        $p = Produk::create(['nama_produk' => 'Kue', 'harga_jual' => 30000]);
        $this->hpp($p, 18000);

        $h = $this->svc()->perhitungan();

        $this->assertSame(18000.0, $h['hpp']['nilai']);
        $this->assertSame(40.0, $h['margin'], '(30.000-18.000)/30.000');
    }

    public function test_notifikasi_hanya_untuk_pemilik(): void
    {
        $p = Produk::create(['nama_produk' => 'Berharga tanpa HPP', 'harga_jual' => 9000]);

        $n = $this->svc()->notifikasi($this->pemilik());

        $this->assertCount(1, $n);
        $this->assertStringContainsString('belum dihitung HPP', $n[0]['pesan']);
        $this->assertSame([], $this->svc()->notifikasi($this->kasir()));

        $h = $this->hpp($p, 5000);
        RekomendasiHarga::create(['id_hpp' => $h->id_hpp, 'id_produk' => $p->id_produk, 'harga_rekomendasi' => 9500, 'margin_target' => 30, 'status' => 'menunggu']);
        $this->assertCount(1, $this->svc()->notifikasi($this->pemilik()));
        $this->assertStringContainsString('menunggu keputusan', $this->svc()->notifikasi($this->pemilik())[0]['pesan']);
    }

    public function test_halaman_dashboard_pemilik_menampilkan_semua_bagian(): void
    {
        $kasir = $this->kasir();
        $oh = $this->overhead('Gas LPG');
        $p = Produk::create(['nama_produk' => 'Kue Kelapa', 'harga_jual' => 50000]);
        $h = $this->hpp($p, 18500);
        $this->jual($kasir, $p, 2, now());
        PencatatanBiaya::create(['id_user' => $kasir->id_user, 'id_overhead' => $oh->id_overhead, 'tanggal' => now(), 'jumlah' => 20000, 'sumber' => 'manual']);
        RekomendasiHarga::create(['id_hpp' => $h->id_hpp, 'id_produk' => $p->id_produk, 'harga_rekomendasi' => 54000, 'margin_target' => 40, 'status' => 'menunggu']);

        $this->actingAs($this->pemilik())->get('/dashboard')->assertOk()
            ->assertSee('Bersama Membangun')->assertSee('ciwayang-body-rafting.webp', false)
            ->assertSee('Buka Kasir')->assertSee('Catat Biaya')->assertSee('Hitung HPP')
            ->assertSee('Produk Terlaris Bulan Ini')->assertSee('2 terjual')
            ->assertSee('Total Penjualan')->assertSee('Total Pengeluaran')->assertSee('Laba Kotor')->assertSee('Total Transaksi')
            ->assertSee('Perkembangan Keuangan')->assertSee('7 Hari')->assertSee('30 Hari')->assertSee('1 Bulan')
            ->assertSee('role="img"', false)->assertSee('Grafik pendapatan, pengeluaran, dan laba 7 hari terakhir')
            ->assertSee('Rekomendasi AI')->assertSee('Kue Kelapa')->assertSee('Rp 54.000')->assertSee('keputusan harga tetap di tangan Anda')
            ->assertSee('Perhitungan Penting')->assertSee('Rp 18.500')->assertSee('Aktivitas Terbaru')
            ->assertSee('Transaksi baru: Kue Kelapa')->assertSee('Pengeluaran: Gas LPG')
            ->assertSee('Notifikasi, 1 baru');
    }

    public function test_dashboard_kasir_tidak_memuat_data_keuangan(): void
    {
        $this->actingAs($this->kasir())->get('/dashboard')->assertOk()
            ->assertDontSee('Perkembangan Keuangan')->assertDontSee('Total Penjualan')->assertDontSee('Rekomendasi AI')
            ->assertDontSee('aria-label="Notifikasi', false)
            ->assertSee('Mau mengerjakan apa?');
    }

    public function test_sidebar_mengelompokkan_perhitungan_dan_master_data(): void
    {
        $this->actingAs($this->pemilik())->get('/dashboard')
            ->assertSee('Perhitungan')->assertSee('Master Data')
            ->assertSee('Analisis Keuntungan')->assertSee('Harga Rekomendasi (AI)')
            ->assertSee('maorrebos')->assertSee('POS UMKM · Desa Margacinta');
    }

    public function test_api_ringkasan_menyertakan_jumlah_transaksi(): void
    {
        $kasir = $this->kasir();
        $p = Produk::create(['nama_produk' => 'Kue', 'harga_jual' => 10000]);
        $this->jual($kasir, $p, 1, now());
        $hari = now()->toDateString();

        $this->actingAs($this->pemilik())->getJson("/laporan/ringkasan?mulai=$hari&sampai=$hari")
            ->assertOk()->assertJsonPath('data.jumlah_transaksi', 1);
    }
}
