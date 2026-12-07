@use('App\Support\Format')
<div class="pb-24 lg:pb-0"
     x-on:midtrans-snap.window="if (window.snap) { window.snap.pay($event.detail.token, {
        onSuccess: () => { $wire.pembayaranSnapSelesai(); window.toast('success', 'Pembayaran berhasil diteruskan ke server.'); },
        onPending: () => { $wire.pembayaranSnapSelesai(); window.toast('warning', 'Pembayaran menunggu konfirmasi.'); },
        onError: () => window.toast('error', 'Pembayaran gagal diproses. Silakan coba kembali.'),
        onClose: () => window.toast('warning', 'Pembayaran belum selesai. Pilih Simpan transaksi untuk mencoba lagi.')
     }); } else { window.toast('error', 'Layanan pembayaran belum siap. Periksa koneksi lalu coba lagi.'); }">
    @if (config('services.midtrans.client_key'))
        <script src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com' }}/snap/snap.js"
                data-client-key="{{ config('services.midtrans.client_key') }}" async></script>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_26rem]">
        {{-- Katalog bergambar --}}
        <div class="min-w-0">
            <section class="card mb-4 p-4"
                     x-data="{
                        kebutuhan: '',
                        pesan: '',
                        error: '',
                        rekomendasi: [],
                        keranjang: $wire.entangle('keranjang').live,
                        loading: false,
                        async mintaRekomendasi() {
                            if (! this.kebutuhan.trim() || this.loading) return;
                            this.loading = true;
                            this.error = '';
                            this.pesan = '';
                            this.rekomendasi = [];
                            try {
                                const csrf = document.querySelector('meta[name=csrf-token]').content;
                                const response = await fetch(@js(route('kasir.rekomendasi', [], false)), {
                                    method: 'POST',
                                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                                    body: JSON.stringify({
                                        kebutuhan: this.kebutuhan,
                                        keranjang: Object.entries(this.keranjang || {}).map(([id, kuantitas]) => ({ id_produk: Number(id), kuantitas }))
                                    })
                                });
                                const data = await response.json();
                                if (! response.ok) {
                                    const errors = data.errors ? Object.values(data.errors) : [];
                                    this.error = response.status === 429
                                        ? 'Batas permintaan tercapai. Coba kembali dalam satu menit.'
                                        : (errors.length && errors[0][0]) || 'Rekomendasi gagal dimuat. Silakan coba lagi.';
                                    return;
                                }
                                this.pesan = data.pesan || '';
                                this.rekomendasi = Array.isArray(data.rekomendasi) ? data.rekomendasi : [];
                            } catch (e) {
                                this.error = 'Rekomendasi gagal dimuat. Periksa koneksi lalu coba lagi.';
                            } finally {
                                this.loading = false;
                            }
                        }
                     }">
                <h2 class="text-base font-bold text-slate-900">Rekomendasi produk</h2>
                <p class="mt-1 text-sm text-slate-600">Ceritakan kebutuhan pelanggan untuk mendapat saran dari produk yang tersedia.</p>
                <form class="mt-3 flex flex-col gap-2 sm:flex-row" x-on:submit.prevent="mintaRekomendasi()">
                    <label class="sr-only" for="kebutuhan-rekomendasi">Kebutuhan pelanggan</label>
                    <input id="kebutuhan-rekomendasi" type="text" maxlength="500" x-model="kebutuhan"
                           placeholder="Contoh: oleh-oleh manis untuk keluarga" class="input min-w-0 flex-1">
                    <button type="submit" class="btn btn-primary min-h-tap shrink-0" x-bind:disabled="loading || ! kebutuhan.trim()">
                        <span x-show="! loading">Cari rekomendasi</span>
                        <span x-show="loading" x-cloak>Mencari...</span>
                    </button>
                </form>
                <p x-show="pesan" x-cloak x-text="pesan" role="status" aria-live="polite" class="mt-3 text-sm text-slate-700"></p>
                <p x-show="error" x-cloak x-text="error" role="alert" class="mt-3 text-sm font-medium text-red-700"></p>
                <div x-show="rekomendasi.length" x-cloak class="mt-3 grid gap-2 sm:grid-cols-2">
                    <template x-for="item in rekomendasi" :key="item.id">
                        <article class="rounded-xl border border-brand-200 bg-brand-50 p-3">
                            <h3 class="font-semibold text-slate-900" x-text="item.nama"></h3>
                            <p class="mt-1 text-sm text-slate-700" x-text="item.alasan"></p>
                            <button type="button" class="btn btn-secondary mt-2 min-h-tap w-full"
                                    x-on:click="$wire.tambah(item.id)">Tambah ke keranjang</button>
                        </article>
                    </template>
                </div>
            </section>

            <div class="relative mb-4">
                <label for="cari" class="sr-only">Cari produk</label>
                <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500" />
                <input id="cari" type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari produk..." class="input input-pill min-h-[3.25rem]">
            </div>

            @if ($produkList->isEmpty())
                <x-card><x-empty-state icon="bag" :title="$cari ? 'Produk tidak ditemukan' : 'Belum ada produk yang siap dijual'" text="Produk harus memiliki harga jual agar muncul di kasir." /></x-card>
            @else
                <div class="grid auto-rows-fr grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-4">
                    @foreach ($produkList as $p)
                        @php $qty = $keranjang[$p->id_produk] ?? 0; @endphp
                        <button type="button" wire:key="pos-{{ $p->id_produk }}" wire:click="tambah({{ $p->id_produk }})" @disabled((float) $p->stok <= 0)
                                aria-label="{{ (float) $p->stok > 0 ? 'Tambah '.$p->nama_produk : $p->nama_produk.' — stok habis' }}"
                                class="h-full w-full text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-50">
                            <x-product-card :name="$p->nama_produk" :price="Format::rupiah($p->harga_jual)" :image="$p->gambar_url"
                                :badge="$qty ? $qty.' di keranjang' : null" badge-tone="success" :compact="true" :stock="$p->stok"
                                :class="$qty ? 'ring-2 ring-brand-600' : ''" />
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Keranjang (layar besar) --}}
        <aside class="hidden lg:block" aria-label="Keranjang">
            <section class="card sticky top-4 flex h-[calc(100vh-2rem)] min-h-0 flex-col overflow-hidden p-4">
                <h2 class="mb-3 flex items-center gap-2"><x-icon name="cart" class="h-6 w-6 text-brand-700" />Keranjang</h2>
                @include('livewire.partials.keranjang', ['p' => 'd'])
            </section>
        </aside>
    </div>

    {{-- Bilah bawah + lembar keranjang (layar kecil) --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white p-3 shadow-pop lg:hidden">
        <x-button size="lg" class="w-full justify-between" wire:click="$set('showKeranjang', true)" :disabled="! $jumlahItem">
            <span class="inline-flex items-center gap-2"><x-icon name="cart" />Keranjang ({{ $jumlahItem }})</span>
            <span class="tabular-nums">{{ Format::rupiah($this->total) }}</span>
        </x-button>
    </div>
    <x-modal wire="showKeranjang" name="keranjang" title="Keranjang">
        <div class="flex h-[calc(92vh-7rem)] min-h-0 flex-col">
            @include('livewire.partials.keranjang', ['p' => 'm'])
        </div>
    </x-modal>

    {{-- Struk --}}
    <x-modal wire="showStruk" name="struk" title="Transaksi berhasil" max-width="md">
        @if ($struk)
            <div class="space-y-3 text-sm">
                <div class="text-center">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-100 text-emerald-600"><x-icon name="check-circle" class="h-8 w-8" /></span>
                    <p class="mt-2 font-bold text-slate-900">{{ $struk['nota'] }}</p>
                    <p class="text-slate-600">{{ $struk['tanggal'] }} · {{ $struk['kasir'] }}</p>
                </div>
                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                    @foreach ($struk['baris'] as $b)
                        <li class="flex justify-between gap-3 px-3 py-2"><span>{{ $b['nama'] }} <span class="text-slate-500">× {{ Format::angka($b['qty'], 2) }}</span></span><span class="tabular-nums">{{ Format::rupiah($b['subtotal']) }}</span></li>
                    @endforeach
                </ul>
                @if ($struk['diskon'])<div class="flex justify-between"><span>Diskon</span><span class="tabular-nums">-{{ Format::rupiah($struk['diskon']) }}</span></div>@endif
                @if ($struk['biaya_tambahan'])<div class="flex justify-between"><span>Biaya tambahan</span><span class="tabular-nums">{{ Format::rupiah($struk['biaya_tambahan']) }}</span></div>@endif
                <div class="flex justify-between text-lg font-extrabold"><span>Total</span><span class="tabular-nums">{{ Format::rupiah($struk['total']) }}</span></div>
                <div class="flex justify-between"><span>Dibayar ({{ str_replace('_', ' ', $struk['metode']) }})</span><span class="tabular-nums">{{ Format::rupiah($struk['dibayar']) }}</span></div>
                @if ($struk['kembalian'] > 0)<div class="flex justify-between font-semibold text-emerald-700"><span>Kembalian</span><span class="tabular-nums">{{ Format::rupiah($struk['kembalian']) }}</span></div>@endif
                @if ($struk['status'] === 'belum_lunas')<x-alert type="warning">Pembayaran belum lunas.</x-alert>@endif
            </div>
        @endif
        <x-slot:footer><x-button size="lg" class="w-full" icon="plus" wire:click="transaksiBaru">Transaksi baru</x-button></x-slot:footer>
    </x-modal>
</div>
