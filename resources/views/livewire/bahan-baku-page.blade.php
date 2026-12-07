@use('App\Support\Format')
@php $kelola = auth()->user()->can('create', \App\Models\BahanBaku::class); @endphp
<div>
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="relative min-w-0 flex-1 sm:max-w-md">
            <label for="cari" class="sr-only">Cari bahan baku</label>
            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500" />
            <input id="cari" type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari bahan baku..." class="input input-pill min-h-[3.25rem]">
        </div>
        @if ($kelola)<x-button icon="plus" wire:click="tambah" class="ml-auto">Tambah Bahan</x-button>@endif
    </div>

    <x-table :headers="['Nama Bahan', 'Satuan', '>Harga Beli', '>Stok', 'Catatan', $kelola ? '>Aksi' : '']" :empty="$items->isEmpty()"
             empty-title="{{ $cari ? 'Bahan tidak ditemukan' : 'Belum ada bahan baku' }}" empty-text="Tambahkan bahan baku untuk mulai menghitung HPP." aria-label="Daftar bahan baku">
        @foreach ($items as $b)
            <tr wire:key="bahan-{{ $b->id_bahan }}">
                <td class="font-medium text-slate-900">{{ $b->nama_bahan }}</td>
                <td>{{ $b->satuan }}</td>
                <td class="num">{{ Format::rupiah($b->harga_beli) }}</td>
                <td class="num">
                    @if ((float) $b->stok <= 0)<x-badge tone="danger">Habis</x-badge>@else{{ Format::angka($b->stok, 2) }}@endif
                </td>
                <td class="max-w-xs truncate text-slate-500">{{ $b->catatan }}</td>
                @if ($kelola)<td><x-aksi-baris :id="$b->id_bahan" :nama="$b->nama_bahan" /></td>@else<td></td>@endif
            </tr>
        @endforeach
    </x-table>
    <x-pager :paginator="$items" />

    <x-modal wire="showForm" name="bahan" :title="$editId ? 'Ubah Bahan Baku' : 'Tambah Bahan Baku'">
        <form wire:submit="simpan" novalidate id="form-bahan" class="space-y-4">
            <x-input name="nama_bahan" wire:model="nama_bahan" label="Nama bahan" placeholder="Contoh: Tepung Terigu" required />
            <x-input name="satuan" wire:model="satuan" label="Satuan" placeholder="kg, liter, butir, pack..." required />
            <x-input-rupiah model="harga_beli" label="Harga beli per satuan" required />
            <x-textarea name="catatan" wire:model="catatan" label="Catatan" />
            @if ($editId)<p class="hint">Stok bertambah otomatis dari menu Pembelian dan berkurang saat produksi.</p>@endif
        </form>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button type="submit" form="form-bahan" wire:loading.attr="disabled" wire:target="simpan">Simpan</x-button>
        </x-slot:footer>
    </x-modal>
</div>
