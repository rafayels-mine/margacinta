@use('App\Support\Format')
{{-- Keranjang + pembayaran. $p = awalan id unik (dipakai dua kali: panel desktop dan lembar seluler). --}}
<div class="flex h-full min-h-0 flex-col">
    <div class="min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-contain pr-1">
        @forelse ($this->baris as $b)
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 p-2.5" wire:key="{{ $p }}-b-{{ $b['produk']->id_produk }}">
                <div class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-lg bg-brand-50 text-brand-300" x-data="{ rusak: false }">
                    @if ($b['produk']->gambar_url)
                        <img src="{{ $b['produk']->gambar_url }}" alt="" x-show="! rusak" x-on:error="rusak = true" class="h-full w-full object-cover">
                        <x-icon name="image" class="h-6 w-6" x-show="rusak" x-cloak />
                    @else<x-icon name="image" class="h-6 w-6" />@endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $b['produk']->nama_produk }}</p>
                    <p class="text-xs text-slate-600">{{ Format::rupiah($b['produk']->harga_jual) }}</p>
                    <div class="mt-1 flex items-center gap-1">
                        <button type="button" class="btn btn-secondary btn-icon min-h-tap min-w-[2.75rem]" wire:click="kurang({{ $b['produk']->id_produk }})" @disabled($snapToken) aria-label="Kurangi {{ $b['produk']->nama_produk }}"><x-icon name="minus" class="h-4 w-4" /></button>
                        <input type="number" min="0" step="any" inputmode="decimal" value="{{ $b['qty'] }}" aria-label="Jumlah {{ $b['produk']->nama_produk }}"
                               x-on:change="$wire.ubahJumlah({{ $b['produk']->id_produk }}, $event.target.value)" @disabled($snapToken) class="input !min-h-0 w-16 px-2 py-1 text-center tabular-nums">
                        <button type="button" class="btn btn-secondary btn-icon min-h-tap min-w-[2.75rem]" wire:click="tambah({{ $b['produk']->id_produk }})" @disabled($snapToken) aria-label="Tambah {{ $b['produk']->nama_produk }}"><x-icon name="plus" class="h-4 w-4" /></button>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-sm font-bold tabular-nums">{{ Format::rupiah($b['subtotal']) }}</p>
                    <button type="button" class="btn btn-ghost btn-icon mt-1 min-h-tap min-w-[2.75rem] text-red-600 hover:bg-red-50"
                            wire:click="hapusItem({{ $b['produk']->id_produk }})" @disabled($snapToken)
                            aria-label="Hapus {{ $b['produk']->nama_produk }}" title="Hapus item"><x-icon name="trash" class="h-4 w-4" /></button>
                </div>
            </div>
        @empty
            <x-empty-state icon="cart" title="Keranjang kosong" text="Ketuk gambar produk untuk menambahkannya." class="py-10" />
        @endforelse
    </div>

    @error('items')
        <div class="mt-3 shrink-0"><x-alert type="danger">{{ $message }}</x-alert></div>
    @enderror

    @if ($this->baris)
        <div class="mt-3 shrink-0 space-y-3 border-t border-slate-200 bg-white pt-3 text-sm">
            <div class="grid grid-cols-2 gap-2">
                <x-input-rupiah model="diskon" :live="true" :id="$p.'-diskon'" label="Diskon" placeholder="0" />
                <x-input-rupiah model="biaya_tambahan" :live="true" :id="$p.'-tambahan'" label="Biaya tambahan" placeholder="0" />
            </div>

            <div class="rounded-xl bg-brand-50 p-3">
                <div class="flex justify-between text-slate-600"><span>Subtotal</span><span class="tabular-nums">{{ Format::rupiah($this->subtotal) }}</span></div>
                <div class="mt-1 flex flex-wrap items-baseline justify-between gap-x-3"><span class="font-semibold">Total</span><span class="text-3xl font-extrabold tabular-nums text-brand-800">{{ Format::rupiah($this->total) }}</span></div>
            </div>

            <fieldset>
                <legend class="label">Metode pembayaran</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['tunai' => 'Tunai', 'transfer_bank' => 'Transfer', 'qris' => 'QRIS'] as $k => $label)
                        <label class="cursor-pointer"><input type="radio" class="peer sr-only" wire:model.live="metode" value="{{ $k }}" name="{{ $p }}-metode" @disabled($snapToken)>
                            <span class="btn btn-secondary w-full peer-checked:bg-brand-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $label }}</span></label>
                    @endforeach
                </div>
            </fieldset>

            @if ($metode === 'tunai')
                <div>
                    <label class="label" for="{{ $p }}-bayar">Uang diterima (Rp)</label>
                    <input id="{{ $p }}-bayar" type="number" min="0" inputmode="numeric" wire:model.live.debounce.300ms="jumlah_bayar" placeholder="0" @disabled($snapToken) class="input text-lg tabular-nums @error('jumlah_bayar') input-error @enderror">
                    @error('jumlah_bayar')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button type="button" class="btn btn-secondary btn-sm" wire:click="uangPas" @disabled($snapToken)>Uang pas</button>
                        @foreach ([20000, 50000, 100000] as $n)<button type="button" class="btn btn-secondary btn-sm" wire:click="$set('jumlah_bayar', '{{ $n }}')" @disabled($snapToken)>{{ Format::angka($n) }}</button>@endforeach
                    </div>
                    @if ($this->kembalian !== null)
                        <p class="mt-2 text-base font-semibold {{ $this->kembalian >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                            {{ $this->kembalian >= 0 ? 'Kembalian: '.Format::rupiah($this->kembalian) : 'Kurang: '.Format::rupiah(abs($this->kembalian)).' (transaksi tidak dapat disimpan)' }}</p>
                    @endif
                </div>
            @endif

            @if ($snapToken)
                <x-alert type="info">Order {{ $pendingNota }} sedang menunggu pembayaran. Lanjutkan pembayaran, atau tekan Batal untuk membatalkan order.</x-alert>
            @endif

            <div class="flex gap-2">
                @if ($snapToken)
                    <button type="button" class="btn btn-secondary" wire:loading.attr="disabled" wire:target="batalkanPending" x-on:click="$store.dialog.confirm({ title: 'Batalkan order?', message: @js('Order '.$pendingNota.' akan dibatalkan dan stoknya dilepas. Jika pelanggan ternyata sudah membayar, order otomatis tercatat lunas.'), confirmText: 'Ya, batalkan' }).then(ok => ok && $wire.batalkanPending())">Batal</button>
                @else
                    <button type="button" class="btn btn-secondary" x-on:click="$store.dialog.confirm({ title: 'Kosongkan keranjang?', message: 'Semua item akan dihapus.', confirmText: 'Ya, kosongkan' }).then(ok => ok && $wire.kosongkan())">Batal</button>
                @endif
                <x-button size="lg" class="flex-1" icon="check" wire:click="bayar" wire:loading.attr="disabled" wire:target="bayar">{{ $snapToken ? 'Lanjutkan pembayaran' : 'Simpan transaksi' }}</x-button>
            </div>
        </div>
    @endif
</div>
