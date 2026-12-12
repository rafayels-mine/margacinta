@use('App\Support\Format')
<div>
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3">
            <div><label class="label" for="mulai">Dari tanggal</label><input id="mulai" type="date" wire:model.live="mulai" class="input"></div>
            <div><label class="label" for="sampai">Sampai tanggal</label><input id="sampai" type="date" wire:model.live="sampai" class="input"></div>
            <div>
                <label class="label" for="metodeBayar">Metode pembayaran</label>
                <select id="metodeBayar" wire:model.live="metodeBayar" class="input">
                    <option value="">Semua metode</option>
                    <option value="tunai">Tunai</option>
                    <option value="qris">QRIS</option>
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button variant="secondary" size="sm" wire:click="preset('7')">7 hari</x-button>
                <x-button variant="secondary" size="sm" wire:click="preset('30')">30 hari</x-button>
                <x-button variant="secondary" size="sm" wire:click="preset('bulan')">Bulan ini</x-button>
                <x-button variant="secondary" size="sm" wire:click="preset('lalu')">Bulan lalu</x-button>
            </div>
        </div>
        @if ($valid)
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('laporan.arus-kas', ['mulai' => $mulai, 'sampai' => $sampai]) }}" target="_blank" rel="noopener" class="btn btn-secondary">Cetak Arus Kas</a>
                <a href="{{ $urlCetak }}" target="_blank" rel="noopener" class="btn btn-secondary">Cetak / Simpan PDF</a>
            </div>
        @endif
    </div>

    @unless ($valid)
        <x-alert type="warning" title="Periode belum valid">Tanggal akhir harus sama atau setelah tanggal awal, dan rentang maksimal 93 hari.</x-alert>
    @else
        @if ($tanpaHpp->isNotEmpty())
            <x-alert type="warning" title="Laba kotor belum akurat" class="mb-5">Produk terjual yang belum dihitung HPP-nya: <strong>{{ $tanpaHpp->implode(', ') }}</strong>. HPP-nya dianggap Rp 0 pada laporan ini.</x-alert>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-stat-card label="Penjualan" :value="Format::rupiah($r['penjualan'])" icon="bag" :note="$r['jumlah_transaksi'].' transaksi'" />
            <x-stat-card label="Jumlah transaksi" :value="(string) $r['jumlah_transaksi']" icon="receipt" note="Pembayaran lunas" />
            <x-stat-card label="Rata-rata transaksi" :value="Format::rupiah($r['rata_rata_transaksi'])" icon="calculator" note="Penjualan ÷ jumlah transaksi" />
            <x-stat-card label="Total Pengeluaran" :value="Format::rupiah($r['total_pengeluaran'])" icon="wallet" tone="orange" :note="'Bahan '.Format::rupiah($r['pembelian_bahan']).' · Biaya '.Format::rupiah($r['biaya_operasional'])" />
            <x-stat-card label="Laba Kotor" :value="Format::rupiah($r['laba_kotor'])" icon="calculator" :tone="$r['laba_kotor'] >= 0 ? 'brand' : 'danger'" note="Penjualan − pengeluaran" />
        </div>

        <x-card title="Grafik harian" class="mt-5">
            <x-line-chart id="laporan" :labels="$tren['labels']" ringkasan="Grafik penjualan, pengeluaran, dan laba harian"
                :series="[
                    ['nama' => 'Penjualan', 'warna' => '#2f7144', 'nilai' => $tren['penjualan']],
                    ['nama' => 'Pengeluaran', 'warna' => '#f59e0b', 'nilai' => $tren['pengeluaran']],
                    ['nama' => 'Laba', 'warna' => '#a855f7', 'nilai' => $tren['laba']],
                ]" />
        </x-card>

        <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
            <x-card title="Rincian metode bayar">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Jumlah transaksi dan penjualan per metode pembayaran</caption>
                        <thead><tr class="border-b border-slate-200 text-slate-600"><th class="py-2 pr-3 font-semibold">Metode</th><th class="py-2 pr-3 text-right font-semibold">Transaksi</th><th class="py-2 text-right font-semibold">Total</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach (['tunai' => 'Tunai', 'qris' => 'QRIS'] as $metode => $label)
                                <tr><th scope="row" class="py-2 pr-3 font-medium">{{ $label }}</th><td class="py-2 pr-3 text-right tabular-nums">{{ $r['rincian_metode'][$metode]['jumlah_transaksi'] }}</td><td class="py-2 text-right tabular-nums">{{ Format::rupiah($r['rincian_metode'][$metode]['total']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
            <x-card title="Laba kotor">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Penjualan</dt><dd class="font-semibold tabular-nums">{{ Format::rupiah($r['penjualan']) }}</dd></div>
                    <div class="flex justify-between"><dt>Total pengeluaran</dt><dd class="font-semibold tabular-nums">−{{ Format::rupiah($r['total_pengeluaran']) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><dt class="font-semibold">Laba kotor</dt><dd class="font-extrabold tabular-nums {{ $r['laba_kotor'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ Format::rupiah($r['laba_kotor']) }}</dd></div>
                </dl>
            </x-card>
            <x-card title="Arus kas">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Uang masuk (lunas)</dt><dd class="font-semibold tabular-nums">{{ Format::rupiah($r['pemasukan_kas']) }}</dd></div>
                    <div class="flex justify-between"><dt>Biaya operasional</dt><dd class="font-semibold tabular-nums">−{{ Format::rupiah($r['biaya_operasional']) }}</dd></div>
                    <div class="flex justify-between"><dt>Pembelian bahan</dt><dd class="font-semibold tabular-nums">−{{ Format::rupiah($r['pembelian_bahan']) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><dt class="font-semibold">Arus kas bersih</dt><dd class="font-extrabold tabular-nums {{ $r['arus_kas_bersih'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ Format::rupiah($r['arus_kas_bersih']) }}</dd></div>
                </dl>
            </x-card>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
            <x-card title="Produk terlaris">
                @if (count($r['produk_terlaris']))
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <caption class="sr-only">Sepuluh produk terlaris berdasarkan kuantitas</caption>
                            <thead><tr class="border-b border-slate-200 text-slate-600"><th class="py-2 pr-3 font-semibold">Produk</th><th class="py-2 pr-3 text-right font-semibold">Qty</th><th class="py-2 text-right font-semibold">Omzet</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($r['produk_terlaris'] as $produk)
                                    <tr><th scope="row" class="py-2 pr-3 font-medium">{{ $produk['nama_produk'] }}</th><td class="py-2 pr-3 text-right tabular-nums">{{ Format::angka($produk['kuantitas'], 2) }}</td><td class="py-2 text-right tabular-nums">{{ Format::rupiah($produk['omzet']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-slate-600">Belum ada produk terjual lunas pada periode ini.</p>
                @endif
            </x-card>
            <x-card title="Rincian HPP">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt>HPP barang terjual</dt><dd class="font-semibold tabular-nums">{{ Format::rupiah($r['hpp_terjual']) }}</dd></div>
                    <div class="text-xs text-slate-600">Data HPP dipakai untuk analisis biaya produk dan tidak dikurangkan lagi dari laba kotor yang ditampilkan.</div>
                </dl>
            </x-card>
        </div>

        <x-card title="Transaksi lunas" class="mt-5">
            @if ($transaksi->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[38rem] text-left text-sm">
                        <caption class="sr-only">Daftar transaksi lunas sesuai filter dan periode</caption>
                        <thead><tr class="border-b border-slate-200 text-slate-600"><th class="py-2 pr-3 font-semibold">Tanggal</th><th class="py-2 pr-3 font-semibold">No. nota</th><th class="py-2 pr-3 font-semibold">Metode</th><th class="py-2 text-right font-semibold">Total</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transaksi as $t)
                                <tr>
                                    <td class="whitespace-nowrap py-2 pr-3">{{ $t->tanggal->format('d/m/Y H:i') }}</td>
                                    <th scope="row" class="py-2 pr-3 font-medium">{{ $t->nomor_nota }}</th>
                                    <td class="py-2 pr-3">{{ ['tunai' => 'Tunai', 'qris' => 'QRIS'][$t->pembayaran->first()?->metode ?? ''] ?? 'Lainnya' }}</td>
                                    <td class="py-2 text-right font-semibold tabular-nums">{{ Format::rupiah($t->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $transaksi->links() }}</div>
            @else
                <p class="text-sm text-slate-600">Tidak ada transaksi lunas pada periode dan metode ini.</p>
            @endif
        </x-card>
    @endunless
</div>
