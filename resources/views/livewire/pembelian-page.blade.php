@use('App\Support\Format')
<div>
    <div class="mb-4 flex justify-end"><x-button icon="plus" wire:click="tambah">Catat Pembelian</x-button></div>

    <x-table :headers="['Tanggal', 'Pemasok', 'No. Referensi', '>Item', '>Total', '>Detail']" :empty="$items->isEmpty()" empty-title="Belum ada pembelian" empty-text="Catat pembelian bahan agar stok dan harga bahan selalu terbaru." aria-label="Riwayat pembelian bahan">
        @foreach ($items as $p)
            <tr wire:key="beli-{{ $p->id_pembelian }}">
                <td>{{ $p->tanggal->translatedFormat('d M Y') }}</td>
                <td class="font-medium text-slate-900">{{ $p->pemasok ?: '—' }}</td>
                <td>{{ $p->nomor_referensi ?: '—' }}</td>
                <td class="num">{{ $p->detail_count }}</td>
                <td class="num font-semibold">{{ Format::rupiah($p->total) }}</td>
                <td class="num"><button type="button" class="btn btn-ghost btn-sm" wire:click="lihat({{ $p->id_pembelian }})">Lihat</button></td>
            </tr>
        @endforeach
    </x-table>
    <x-pager :paginator="$items" />

    <x-modal wire="showForm" name="beli" title="Catat Pembelian Bahan" max-width="2xl">
        <form wire:submit="simpan" novalidate id="form-beli" class="space-y-4">
            <div class="grid gap-3 sm:grid-cols-3">
                <x-input name="tanggal" type="date" wire:model="tanggal" label="Tanggal" required />
                <x-input name="pemasok" wire:model="pemasok" label="Pemasok" placeholder="Nama toko/pemasok" />
                <x-input name="nomor_referensi" wire:model="nomor_referensi" label="No. nota/referensi" />
            </div>

            @error('baris')<x-alert type="danger">{{ $message }}</x-alert>@enderror
            <div class="space-y-3">
                @foreach ($baris as $i => $b)
                    <div class="rounded-xl border border-slate-200 p-3" wire:key="bb-{{ $i }}">
                        <div class="grid gap-3 sm:grid-cols-12">
                            <div class="sm:col-span-5">
                                <label class="label" for="bb-bahan-{{ $i }}">Bahan</label>
                                <select id="bb-bahan-{{ $i }}" wire:model.live="baris.{{ $i }}.id_bahan" class="input @error('baris.'.$i.'.id_bahan') input-error @enderror">
                                    <option value="">Pilih bahan...</option>
                                    @foreach ($bahan as $m)<option value="{{ $m->id_bahan }}">{{ $m->nama_bahan }} ({{ $m->satuan }}) — stok {{ Format::angka($m->stok, 2) }}</option>@endforeach
                                </select>
                                @error('baris.'.$i.'.id_bahan')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-3">
                                <label class="label" for="bb-qty-{{ $i }}">Kuantitas</label>
                                <input id="bb-qty-{{ $i }}" type="number" step="any" min="0" inputmode="decimal" wire:model.live.debounce.400ms="baris.{{ $i }}.kuantitas" class="input tabular-nums @error('baris.'.$i.'.kuantitas') input-error @enderror">
                                @error('baris.'.$i.'.kuantitas')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-4">
                                <label class="label" for="bb-harga-{{ $i }}">Harga satuan (Rp)</label>
                                <input id="bb-harga-{{ $i }}" type="number" step="any" min="0" inputmode="decimal" wire:model.live.debounce.400ms="baris.{{ $i }}.harga_satuan" class="input tabular-nums @error('baris.'.$i.'.harga_satuan') input-error @enderror">
                                @error('baris.'.$i.'.harga_satuan')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        @if (count($baris) > 1)<div class="mt-2 text-right"><button type="button" class="text-sm font-semibold text-red-600 hover:underline" wire:click="hapusBaris({{ $i }})">Hapus baris</button></div>@endif
                    </div>
                @endforeach
            </div>
            <x-button variant="secondary" size="sm" icon="plus" wire:click="tambahBaris">Tambah bahan</x-button>
            <x-textarea name="catatan" wire:model="catatan" label="Catatan" rows="2" />
            <div class="flex items-baseline justify-between rounded-xl bg-brand-50 p-3"><span class="font-semibold">Total pembelian</span><span class="text-2xl font-extrabold tabular-nums text-brand-800">{{ Format::rupiah($totalForm) }}</span></div>
            <p class="hint">Harga satuan terbaru akan menjadi harga beli bahan dan dipakai pada perhitungan HPP berikutnya (HPP lama tidak berubah).</p>
        </form>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button type="submit" form="form-beli" icon="check" wire:loading.attr="disabled" wire:target="simpan">Simpan pembelian</x-button>
        </x-slot:footer>
    </x-modal>

    <x-modal wire="showDetail" name="beli-detail" title="Detail pembelian" max-width="md">
        @if ($detail)
            <div class="space-y-3 text-sm">
                <p class="text-slate-600">{{ $detail->tanggal->translatedFormat('d M Y') }} · {{ $detail->pemasok ?: 'Tanpa pemasok' }} · dicatat {{ $detail->user?->name }}</p>
                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                    @foreach ($detail->detail as $d)
                        <li class="flex justify-between gap-3 px-3 py-2"><span>{{ $d->bahanBaku?->nama_bahan }} <span class="text-slate-500">× {{ Format::angka($d->kuantitas, 2) }} @ {{ Format::rupiah($d->harga_satuan) }}</span></span><span class="tabular-nums">{{ Format::rupiah($d->subtotal) }}</span></li>
                    @endforeach
                </ul>
                <div class="flex justify-between text-lg font-extrabold"><span>Total</span><span class="tabular-nums">{{ Format::rupiah($detail->total) }}</span></div>
            </div>
        @endif
    </x-modal>
</div>
