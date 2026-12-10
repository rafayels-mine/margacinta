@use('App\Support\Format')
<div>
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div><label class="label" for="mulai">Dari tanggal</label><input id="mulai" type="date" wire:model.live="mulai" class="input"></div>
        <div><label class="label" for="sampai">Sampai tanggal</label><input id="sampai" type="date" wire:model.live="sampai" class="input"></div>
        <div class="ml-auto rounded-xl bg-white px-4 py-2 text-sm shadow-card"><span class="text-slate-600">{{ $jumlah }} transaksi @if ($menunggu)· {{ $menunggu }} menunggu @endif· total lunas</span> <strong class="text-base tabular-nums">{{ Format::rupiah($total) }}</strong></div>
    </div>

    <x-table :headers="['No. Nota', 'Waktu', 'Kasir', '>Total', 'Pembayaran', '>Detail']" :empty="$items->isEmpty()" empty-title="Tidak ada transaksi" empty-text="Ubah rentang tanggal atau catat penjualan di Kasir Visual." aria-label="Riwayat transaksi">
        @foreach ($items as $t)
            @php $bayar = $t->pembayaran->first(); @endphp
            <tr wire:key="trx-{{ $t->id_penjualan }}">
                <td class="font-medium text-slate-900">{{ $t->nomor_nota }}</td>
                <td>{{ $t->tanggal->translatedFormat('d M Y H:i') }}</td>
                <td>{{ $t->user?->name }}</td>
                <td class="num font-semibold">{{ Format::rupiah($t->total) }}</td>
                <td><x-badge :tone="$t->toneStatusBayar()">{{ $t->labelStatusBayar() }}</x-badge>@if ($bayar) <span class="text-xs text-slate-500">{{ str_replace('_', ' ', $bayar->metode) }}</span>@endif</td>
                <td class="num"><button type="button" class="btn btn-ghost btn-sm" wire:click="lihat({{ $t->id_penjualan }})">Lihat</button></td>
            </tr>
        @endforeach
    </x-table>
    <x-pager :paginator="$items" />

    <x-modal wire="showDetail" name="detail" title="Detail transaksi" max-width="md">
        @if ($detail)
            <div class="space-y-3 text-sm">
                <div><p class="font-bold text-slate-900">{{ $detail->nomor_nota }}</p><p class="text-slate-600">{{ $detail->tanggal->translatedFormat('d M Y H:i') }} · {{ $detail->user?->name }}</p></div>
                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                    @foreach ($detail->detailPenjualan as $d)
                        <li class="flex justify-between gap-3 px-3 py-2"><span>{{ $d->produk?->nama_produk }} <span class="text-slate-500">× {{ Format::angka($d->kuantitas, 2) }} @ {{ Format::rupiah($d->harga_satuan) }}</span></span><span class="tabular-nums">{{ Format::rupiah($d->subtotal) }}</span></li>
                    @endforeach
                </ul>
                @if ((float) $detail->diskon)<div class="flex justify-between"><span>Diskon</span><span class="tabular-nums">-{{ Format::rupiah($detail->diskon) }}</span></div>@endif
                @if ((float) $detail->biaya_tambahan)<div class="flex justify-between"><span>Biaya tambahan</span><span class="tabular-nums">{{ Format::rupiah($detail->biaya_tambahan) }}</span></div>@endif
                <div class="flex justify-between text-lg font-extrabold"><span>Total</span><span class="tabular-nums">{{ Format::rupiah($detail->total) }}</span></div>
                @foreach ($detail->pembayaran as $b)<div class="flex justify-between text-slate-600"><span>{{ str_replace('_', ' ', $b->metode) }} · <x-badge :tone="$detail->toneStatusBayar()">{{ $detail->labelStatusBayar() }}</x-badge></span><span class="tabular-nums">{{ Format::rupiah($b->jumlah) }}</span></div>@endforeach
                @if ($detail->payment_status === 'pending' && $detail->midtrans_order_id)
                    <div class="flex gap-2">
                        <x-button variant="secondary" class="flex-1" wire:click="cekStatus({{ $detail->id_penjualan }})" wire:loading.attr="disabled" wire:target="cekStatus,batalkan">Cek status pembayaran</x-button>
                        <button type="button" class="btn btn-secondary flex-1 text-red-600" wire:loading.attr="disabled" wire:target="cekStatus,batalkan" x-on:click="$store.dialog.confirm({ title: 'Batalkan order?', message: @js('Order '.$detail->nomor_nota.' akan dibatalkan dan stoknya dilepas. Jika pelanggan ternyata sudah membayar, order otomatis tercatat lunas.'), confirmText: 'Ya, batalkan' }).then(ok => ok && $wire.batalkan({{ $detail->id_penjualan }}))">Batalkan order</button>
                    </div>
                @endif
                <p class="text-xs text-slate-500">Transaksi yang sudah tersimpan tidak dapat diubah atau dihapus, dan sistem tidak menyediakan retur (BR-10).</p>
            </div>
        @endif
    </x-modal>
</div>
