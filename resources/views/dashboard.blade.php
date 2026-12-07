@use('App\Support\Format')
@use('Illuminate\Support\Facades\Route')
@php
    $ke = fn (string $nama) => Route::has($nama) ? route($nama) : null;
    $ringkasan = $d['ringkasan'] ?? null;

    // Aksi cepat (untuk peran non-pemilik) diturunkan dari menu sesuai peran.
    $aksi = collect(config('navigation'))
        ->reject(fn ($g) => ! empty($g['debug']))
        ->flatMap(fn ($g) => $g['items'])
        ->filter(fn ($i) => $i['route'] !== 'dashboard' && in_array(auth()->user()->role->value, $i['roles']))
        ->values();
@endphp
<x-layouts.app title="Dashboard" subtitle="Selamat datang di Desa Wisata Margacinta!">
    {{-- Banner --}}
    <section class="relative mb-5 flex min-h-[13rem] items-center overflow-hidden rounded-2xl bg-brand-100 shadow-card sm:min-h-[15rem]">
        <img src="{{ asset('img/banner-desa.svg') }}" alt="Ilustrasi Desa Wisata Margacinta: perbukitan, sawah berundak, dan rumah desa" class="absolute inset-0 h-full w-full object-cover object-right">
        <div class="absolute inset-0 bg-gradient-to-r from-white/95 via-white/90 to-white/60 sm:from-white/95 sm:via-white/50 sm:to-transparent" aria-hidden="true"></div>
        <div class="relative max-w-md p-6 sm:p-10">
            <h2 class="text-2xl font-extrabold leading-tight text-brand-800 sm:text-3xl">Bersama Membangun<br>Desa Wisata Margacinta</h2>
            <p class="mt-2 font-medium text-slate-800">UMKM Maju, Wisata Berkesan!</p>
            @if ($ringkasan && $ke('halaman.laporan'))
                <a href="{{ $ke('halaman.laporan') }}" class="btn btn-primary mt-4 rounded-full">Lihat Detail <x-icon name="arrow-right" /></a>
            @endif
        </div>
    </section>

    @if ($ringkasan)
        @php $p = $d['perubahan']; $s = $d['spark']; @endphp
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total Penjualan" :value="Format::rupiah($ringkasan['penjualan'])" icon="bag" tone="brand" :trend="$p['penjualan']" :spark="$s['penjualan']" />
            <x-stat-card label="Total Pengeluaran" :value="Format::rupiah($ringkasan['total_pengeluaran'])" icon="wallet" tone="orange" :trend="$p['pengeluaran']" :invert="true" :spark="$s['pengeluaran']" />
            <x-stat-card label="Laba Kotor" :value="Format::rupiah($ringkasan['laba_kotor'])" icon="calculator" :tone="$ringkasan['laba_kotor'] >= 0 ? 'brand' : 'danger'" :trend="$p['laba']" :spark="$s['laba']" />
            <x-stat-card label="Total Transaksi" :value="Format::angka($ringkasan['jumlah_transaksi']).' Transaksi'" icon="chart" tone="violet" :trend="$p['transaksi']" :spark="$s['transaksi']" />
        </div>

        @if ($ringkasan['produk_tanpa_hpp'])
            <x-alert type="warning" title="Ada produk terjual yang belum dihitung HPP-nya" class="mt-5">
                Laba kotor belum akurat. Hitung HPP untuk {{ count($ringkasan['produk_tanpa_hpp']) }} produk tersebut.
            </x-alert>
        @endif

        {{-- Grafik + Rekomendasi AI --}}
        <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
            <x-card class="lg:col-span-2" x-data="{ r: '7' }">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2"><x-icon name="chart" class="h-6 w-6 text-brand-700" />Perkembangan Keuangan</h2>
                    <div class="seg" role="tablist" aria-label="Periode grafik">
                        @foreach (['7' => '7 Hari', '30' => '30 Hari', 'bulan' => '1 Bulan'] as $k => $label)
                            <button type="button" role="tab" class="seg-btn" x-bind:class="r === '{{ $k }}' && 'seg-btn-active'" x-bind:aria-selected="r === '{{ $k }}'" x-on:click="r = '{{ $k }}'">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                @foreach (['7' => '7 hari terakhir', '30' => '30 hari terakhir', 'bulan' => 'bulan ini'] as $k => $nama)
                    @php $t = $d['tren'][$k]; @endphp
                    <div x-show="r === '{{ $k }}'" @unless ($k === '7') x-cloak @endunless role="tabpanel">
                        <x-line-chart :id="'tren-'.$k" :labels="$t['labels']" :ringkasan="'Grafik pendapatan, pengeluaran, dan laba '.$nama"
                            :series="[
                                ['nama' => 'Pendapatan', 'warna' => '#2f7144', 'nilai' => $t['penjualan']],
                                ['nama' => 'Pengeluaran', 'warna' => '#f59e0b', 'nilai' => $t['pengeluaran']],
                                ['nama' => 'Laba', 'warna' => '#a855f7', 'nilai' => $t['laba']],
                            ]" />
                    </div>
                @endforeach
            </x-card>

            @php $rek = $d['rekomendasi']; @endphp
            <section class="card flex flex-col overflow-hidden border-brand-100 bg-brand-50 p-5 sm:p-6">
                <h2 class="flex items-center gap-2"><x-icon name="sparkles" class="h-6 w-6 text-brand-700" />Rekomendasi AI</h2>
                @if ($rek)
                    <div class="mt-4 flex flex-1 items-center gap-4">
                        <span class="grid h-20 w-20 shrink-0 place-items-center rounded-full bg-sun-100 text-sun-600"><x-icon name="lightbulb" class="h-11 w-11" /></span>
                        <div class="min-w-0">
                            <p class="text-sm text-slate-700">Harga jual <strong>{{ $rek['produk'] }}</strong> {{ ($rek['persen'] ?? 0) > 0 ? 'bisa dinaikkan menjadi' : 'disarankan menjadi' }}</p>
                            <p class="mt-2 inline-flex flex-wrap items-center gap-2 rounded-full bg-brand-800 px-4 py-2 text-lg font-bold tabular-nums text-white">
                                {{ Format::rupiah($rek['usulan']) }}
                                @if ($rek['persen'] !== null)<span class="inline-flex items-center gap-0.5 text-sm font-semibold text-brand-200"><x-icon :name="$rek['persen'] >= 0 ? 'arrow-up' : 'arrow-down'" class="h-3.5 w-3.5" />{{ ($rek['persen'] >= 0 ? '+' : '').rtrim(rtrim(number_format($rek['persen'], 1, ',', '.'), '0'), ',') }}%</span>@endif
                            </p>
                        </div>
                    </div>
                    <p class="mt-3 line-clamp-3 text-sm text-slate-600">{{ $rek['dasar'] ?: 'Berdasarkan analisis keuntungan.' }}</p>
                    <p class="mt-1 text-xs text-slate-500">Hanya saran — keputusan harga tetap di tangan Anda.</p>
                    @if ($ke('halaman.rekomendasi'))<a href="{{ $ke('halaman.rekomendasi') }}" class="btn btn-primary btn-sm mt-4 self-start rounded-full">Lihat Detail <x-icon name="arrow-right" class="h-4 w-4" /></a>@endif
                @else
                    <x-empty-state icon="lightbulb" title="Belum ada rekomendasi" text="Hitung HPP produk lalu buat rekomendasi harga." class="flex-1" />
                @endif
            </section>
        </div>

        {{-- Perhitungan penting + Aktivitas --}}
        @php $h = $d['perhitungan']; @endphp
        <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-5">
            <x-card class="lg:col-span-3">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2"><x-icon name="calculator" class="h-6 w-6 text-brand-700" />Perhitungan Penting</h2>
                    @if ($ke('halaman.hpp'))<a href="{{ $ke('halaman.hpp') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline">Lihat Semua <x-icon name="arrow-right" class="h-4 w-4" /></a>@endif
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-brand-50 p-4"><p class="flex items-center gap-2 text-sm font-medium text-slate-700"><x-icon name="wallet" class="h-5 w-5 text-brand-600" />HPP Produk</p>
                        <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $h['hpp'] ? Format::rupiah($h['hpp']['nilai']) : '—' }}</p><p class="text-sm text-slate-600">{{ $h['hpp']['produk'] ?? 'Belum dihitung' }}</p></div>
                    <div class="rounded-2xl bg-orange-50 p-4"><p class="flex items-center gap-2 text-sm font-medium text-slate-700"><x-icon name="star" class="h-5 w-5 text-orange-500" />Harga Rekomendasi</p>
                        <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $h['harga_rekomendasi'] ? Format::rupiah($h['harga_rekomendasi']['nilai']) : '—' }}</p><p class="text-sm text-slate-600">{{ $h['harga_rekomendasi']['produk'] ?? 'Belum ada' }}</p></div>
                    <div class="rounded-2xl bg-violet-50 p-4"><p class="flex items-center gap-2 text-sm font-medium text-slate-700"><x-icon name="trending" class="h-5 w-5 text-violet-600" />Margin Keuntungan</p>
                        <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $h['margin'] !== null ? rtrim(rtrim(number_format($h['margin'], 1, ',', '.'), '0'), ',').'%' : '—' }}</p><p class="text-sm text-slate-600">dari harga jual</p></div>
                </div>
            </x-card>

            <x-card class="lg:col-span-2">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2"><x-icon name="clock" class="h-6 w-6 text-brand-700" />Aktivitas Terbaru</h2>
                    @if ($ke('halaman.transaksi'))<a href="{{ $ke('halaman.transaksi') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline">Lihat Semua <x-icon name="arrow-right" class="h-4 w-4" /></a>@endif
                </div>
                @forelse ($d['aktivitas'] as $a)
                    <div class="relative flex gap-3 pb-4 last:pb-0">
                        @unless ($loop->last)<span class="absolute left-[0.45rem] top-5 h-full w-0.5 bg-slate-200" aria-hidden="true"></span>@endunless
                        <span class="relative mt-1.5 h-3.5 w-3.5 shrink-0 rounded-full {{ $a['jenis'] === 'penjualan' ? 'bg-brand-600' : 'bg-orange-500' }} ring-4 ring-white" aria-hidden="true"></span>
                        <div class="min-w-0"><p class="truncate text-sm font-semibold text-slate-900">{{ $a['judul'] }}</p><p class="text-xs text-slate-600">{{ $a['detail'] }}</p></div>
                    </div>
                @empty
                    <x-empty-state icon="clock" title="Belum ada aktivitas" text="Transaksi dan pengeluaran terbaru muncul di sini." class="py-6" />
                @endforelse
            </x-card>
        </div>
    @else
        <h2 class="mb-4 mt-8">Mau mengerjakan apa?</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($aksi as $a)
                @php $ada = Route::has($a['route']); @endphp
                <{{ $ada ? 'a href="'.route($a['route']).'"' : 'div aria-disabled="true"' }}
                    @class(['card flex min-h-[5.5rem] items-center gap-4 p-4', 'card-hover' => $ada, 'opacity-60' => ! $ada])>
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700"><x-icon :name="$a['icon']" class="h-6 w-6" /></span>
                    <span class="min-w-0 font-semibold text-slate-900">{{ $a['label'] }}</span>
                    @if (! $ada)<x-badge class="ml-auto">Segera</x-badge>@else<x-icon name="chevron-right" class="ml-auto h-5 w-5 text-slate-400" />@endif
                </{{ $ada ? 'a' : 'div' }}>
            @endforeach
        </div>
    @endif
</x-layouts.app>
