<?php

namespace App\Providers;

use App\Models\BahanBaku;
use App\Models\BiayaOverhead;
use App\Models\BiayaTenagaKerja;
use App\Models\Bom;
use App\Models\Hpp;
use App\Models\LogAktivitas;
use App\Models\Pembelian;
use App\Models\PencatatanBiaya;
use App\Models\Produk;
use App\Models\RekomendasiHarga;
use App\Models\TransaksiPenjualan;
use App\Observers\AuditObserver;
use App\Policies\MasterDataPolicy;
use App\Policies\PemilikOnlyPolicy;
use App\Policies\ProdukPolicy;
use App\Policies\TransaksiPenjualanPolicy;
use App\Services\GeminiService;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(GeminiService::class, function ($app) {
            $config = config('desamarga.gemini');

            return new GeminiService(
                new Client(['verify' => true]),
                $config['api_key'] ?? '',
                $config['model'] ?? 'gemini-3.5-flash-lite',
                $config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta',
                (int) ($config['timeout'] ?? 20),
            );
        });
    }

    public function boot(): void
    {
        foreach ([BahanBaku::class, Bom::class] as $model) {
            Gate::policy($model, MasterDataPolicy::class);
        }
        Gate::policy(Produk::class, ProdukPolicy::class);

        foreach ([
            BiayaTenagaKerja::class, BiayaOverhead::class, Hpp::class,
            RekomendasiHarga::class, Pembelian::class, PencatatanBiaya::class,
            LogAktivitas::class,
        ] as $model) {
            Gate::policy($model, PemilikOnlyPolicy::class);
        }

        Gate::policy(TransaksiPenjualan::class, TransaksiPenjualanPolicy::class);

        // Audit trail perubahan data master (FR-14).
        foreach ([BahanBaku::class, BiayaTenagaKerja::class, BiayaOverhead::class, Produk::class, Bom::class] as $model) {
            $model::observe(AuditObserver::class);
        }

        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by($r->input('email').'|'.$r->ip()));
        RateLimiter::for('product-recommendation', fn (Request $r) => Limit::perMinute(5)->by(($r->user()?->getAuthIdentifier() ?? 'guest').'|'.$r->ip()));
    }
}
