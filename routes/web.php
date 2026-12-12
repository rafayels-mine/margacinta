<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BahanBakuController;
use App\Http\Controllers\BiayaOverheadController;
use App\Http\Controllers\BiayaTenagaKerjaController;
use App\Http\Controllers\BomController;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\HargaController;
use App\Http\Controllers\HppController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MidtransCallbackController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ProductRecommendationController;
use App\Http\Controllers\ProdukController;
use App\Livewire\BahanBakuPage;
use App\Livewire\KalkulatorHpp;
use App\Livewire\KasirVisual;
use App\Livewire\LaporanKeuangan;
use App\Livewire\OverheadPage;
use App\Livewire\PembelianPage;
use App\Livewire\PencatatanBiaya;
use App\Livewire\ProdukPage;
use App\Livewire\RekomendasiHargaPage;
use App\Livewire\RiwayatTransaksi;
use App\Livewire\SimulasiMargin;
use App\Livewire\TenagaKerjaPage;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Tahap 4
|--------------------------------------------------------------------------
| - Halaman antarmuka : Livewire, di bawah /app (nama `halaman.*`).
| - Endpoint JSON     : controller, di URL sumber daya (mis. /bahan-baku).
| Otorisasi berlapis: middleware `role` (gerbang kasar) + Policy (per model).
*/

Route::redirect('/', '/login');

// Halaman login (HTML) dan respons 401 untuk klien JSON. Nama `login` dipakai middleware auth.
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/midtrans/callback', MidtransCallbackController::class)->name('midtrans.callback');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [HalamanController::class, 'dashboard'])->name('dashboard');
    Route::get('/panduan-ui', [HalamanController::class, 'panduanUi'])->middleware('role:pemilik')->name('panduan-ui');

    // ---- Halaman (Livewire). URL di bawah /app agar tidak bentrok dengan endpoint JSON ----
    Route::prefix('app')->group(function () {
        Route::middleware('role:pemilik,karyawan_produksi')->group(function () {
            Route::get('bahan-baku', BahanBakuPage::class)->name('halaman.bahan-baku');
            Route::get('produk', ProdukPage::class)->name('halaman.produk');
        });

        Route::middleware('role:pemilik,kasir')->group(function () {
            Route::get('kasir', KasirVisual::class)->name('halaman.kasir');
            Route::post('kasir/rekomendasi', ProductRecommendationController::class)
                ->middleware('throttle:product-recommendation')
                ->name('kasir.rekomendasi');
            Route::get('transaksi', RiwayatTransaksi::class)->name('halaman.transaksi');
        });

        Route::middleware('role:pemilik')->group(function () {
            Route::get('tenaga-kerja', TenagaKerjaPage::class)->name('halaman.tenaga-kerja');
            Route::get('overhead', OverheadPage::class)->name('halaman.overhead');
            Route::get('hpp', KalkulatorHpp::class)->name('halaman.hpp');
            Route::get('margin', SimulasiMargin::class)->name('halaman.margin');
            Route::get('rekomendasi', RekomendasiHargaPage::class)->name('halaman.rekomendasi');
            Route::get('pembelian', PembelianPage::class)->name('halaman.pembelian');
            Route::get('biaya', PencatatanBiaya::class)->name('halaman.biaya');
            Route::get('laporan', LaporanKeuangan::class)->name('halaman.laporan');
        });
    });

    // ---- Endpoint JSON ----
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Master data & produksi: pemilik (kelola), karyawan produksi (lihat).
    Route::middleware('role:pemilik,karyawan_produksi')->group(function () {
        Route::apiResource('bahan-baku', BahanBakuController::class)->parameters(['bahan-baku' => 'bahan']);
        Route::get('produk/{produk}/bom', [BomController::class, 'index']);
        Route::get('bom/{bom}', [BomController::class, 'show']);
    });

    // Produk: pemilik, karyawan produksi, dan kasir (lihat saja untuk POS).
    Route::apiResource('produk', ProdukController::class);

    // Hanya pemilik.
    Route::middleware('role:pemilik')->group(function () {
        Route::post('produk/{produk}/bom', [BomController::class, 'store']);
        Route::put('bom/{bom}', [BomController::class, 'update']);
        Route::delete('bom/{bom}', [BomController::class, 'destroy']);

        Route::apiResource('tenaga-kerja', BiayaTenagaKerjaController::class)->parameters(['tenaga-kerja' => 'tenagaKerja']);
        Route::apiResource('overhead', BiayaOverheadController::class);

        Route::get('hpp', [HppController::class, 'index']);
        Route::post('hpp/hitung', [HppController::class, 'hitung']);
        Route::post('hpp', [HppController::class, 'store']);
        Route::get('hpp/{hpp}', [HppController::class, 'show']);

        Route::post('harga/simulasi', [HargaController::class, 'simulasi']);
        Route::get('harga/rekomendasi', [HargaController::class, 'indexRekomendasi']);
        Route::post('harga/rekomendasi', [HargaController::class, 'buatRekomendasi']);
        Route::post('harga/rekomendasi/{rekomendasi}/terima', [HargaController::class, 'terima']);
        Route::post('harga/rekomendasi/{rekomendasi}/tolak', [HargaController::class, 'tolak']);
        Route::put('produk/{produk}/harga', [HargaController::class, 'tetapkan']);

        Route::get('pembelian', [PembelianController::class, 'index']);
        Route::post('pembelian', [PembelianController::class, 'store']);
        Route::get('pembelian/{pembelian}', [PembelianController::class, 'show']);

        Route::get('pengeluaran', [PengeluaranController::class, 'index']);
        Route::post('pengeluaran/urai-suara', [PengeluaranController::class, 'urai']);
        Route::post('pengeluaran', [PengeluaranController::class, 'store']);
        Route::get('pengeluaran/{pengeluaran}', [PengeluaranController::class, 'show']);

        Route::get('laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');
        Route::get('laporan/arus-kas', [LaporanController::class, 'arusKas'])->name('laporan.arus-kas');
        Route::get('laporan/ringkasan', [LaporanController::class, 'ringkasan']);
    });

    // Penjualan (kasir visual): pemilik dan kasir. Tanpa ubah/hapus/retur (BR-10).
    Route::middleware('role:pemilik,kasir')->prefix('penjualan')->group(function () {
        Route::get('produk', [PenjualanController::class, 'produk']);
        Route::get('/', [PenjualanController::class, 'index']);
        Route::post('/', [PenjualanController::class, 'store']);
        Route::get('{penjualan}', [PenjualanController::class, 'show']);
    });
});
