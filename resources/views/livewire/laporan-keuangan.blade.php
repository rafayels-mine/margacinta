@use('App\Support\Format')
<div>
    <div class="mb-5 flex flex-wrap items-end gap-3">
        <div><label class="label" for="mulai">Dari tanggal</label><input id="mulai" type="date" wire:model.live="mulai" class="input"></div>
        <div><label class="label" for="sampai">Sampai tanggal</label><input id="sampai" type="date" wire:model.live="sampai" class="input"></div>
        <div class="flex flex-wrap gap-2">
            <x-button variant="secondary" size="sm" wire:click="preset('7')">7 hari</x-button>
            <x-button variant="secondary" size="sm" wire:click="preset('30')">30 hari</x-button>
            <x-button variant="secondary" size="sm" wire:click="preset('bulan')">Bulan ini</x-button>
            <x-button variant="secondary" size="sm" wire:click="preset('lalu')">Bulan lalu</x-button>
        </div>
    </div>

    @unless ($valid)
        <x-alert type="warning" title="Periode belum valid">Tanggal akhir harus sama atau setelah tanggal awal, dan rentang maksimal 93 hari.</x-alert>
    @else
        @if ($tanpaHpp->isNotEmpty())
            <x-alert type="warning" title="Laba kotor belum akurat" class="mb-5">Produk terjual yang belum dihitung HPP-nya: <strong>{{ $tanpaHpp->implode(', ') }}</strong>. HPP-nya dianggap Rp 0 pada laporan ini.</x-alert>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Penjualan" :value="Format::rupiah($r['penjualan'])" icon="bag" :note="$r['jumlah_transaksi'].' transaksi'" />
            <x-stat-card label="Total Pengeluaran" :value="Format::rupiah($r['total_pengeluaran'])" icon="wallet" tone="orange" :note="'Bahan '.Format::rupiah($r['pembelian_bahan']).' · Biaya '.Format::rupiah($r['biaya_operasional'])" />
            <x-stat-card label="Laba Kotor" :value="Format::rupiah($r['laba_kotor'])" icon="calculator" :tone="$r['laba_kotor'] >= 0 ? 'brand' : 'danger'" note="Penjualan − HPP barang terjual" />
            <x-stat-card label="Arus Kas Bersih" :value="Format::rupiah($r['arus_kas_bersih'])" icon="chart" :tone="$r['arus_kas_bersih'] >= 0 ? 'violet' : 'danger'" note="Uang masuk − uang keluar" />
        </div>

        <x-card title="Grafik harian" class="mt-5">
            <x-line-chart id="laporan" :labels="$tren['labels']" ringkasan="Grafik penjualan, pengeluaran, dan laba harian"
                :series="[
                    ['nama' => 'Pendapatan', 'warna' => '#2f7144', 'nilai' => $tren['penjualan']],
                    ['nama' => 'Pengeluaran', 'warna' => '#f59e0b', 'nilai' => $tren['pengeluaran']],
                    ['nama' => 'Laba', 'warna' => '#a855f7', 'nilai' => $tren['laba']],
                ]" />
        </x-card>

        <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
            <x-card title="Laba kotor">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Penjualan</dt><dd class="font-semibold tabular-nums">{{ Format::rupiah($r['penjualan']) }}</dd></div>
                    <div class="flex justify-between"><dt>HPP barang terjual</dt><dd class="font-semibold tabular-nums">−{{ Format::rupiah($r['hpp_terjual']) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><dt class="font-semibold">Laba kotor</dt><dd class="font-extrabold tabular-nums {{ $r['laba_kotor'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ Format::rupiah($r['laba_kotor']) }}</dd></div>
                </dl>
            </x-card>
            <x-card title="Arus kas">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Uang masuk (pembayaran diterima)</dt><dd class="font-semibold tabular-nums">{{ Format::rupiah($r['pemasukan_kas']) }}</dd></div>
                    <div class="flex justify-between"><dt>Biaya operasional</dt><dd class="font-semibold tabular-nums">−{{ Format::rupiah($r['biaya_operasional']) }}</dd></div>
                    <div class="flex justify-between"><dt>Pembelian bahan</dt><dd class="font-semibold tabular-nums">−{{ Format::rupiah($r['pembelian_bahan']) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><dt class="font-semibold">Arus kas bersih</dt><dd class="font-extrabold tabular-nums {{ $r['arus_kas_bersih'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ Format::rupiah($r['arus_kas_bersih']) }}</dd></div>
                </dl>
            </x-card>
        </div>
    @endunless
</div>
