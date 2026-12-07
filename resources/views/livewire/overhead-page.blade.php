@use('App\Support\Format')
<div>
    <div class="mb-4 flex justify-end"><x-button icon="plus" wire:click="tambah">Tambah Overhead</x-button></div>

    <x-table :headers="['Nama', '>Biaya', 'Dasar Pembagian', 'Catatan', '>Aksi']" :empty="$items->isEmpty()" empty-title="Belum ada biaya overhead"
             empty-text="Catat gas, listrik, kemasan, dan biaya lain yang menunjang produksi." aria-label="Daftar biaya overhead">
        @foreach ($items as $m)
            <tr wire:key="oh-{{ $m->id_overhead }}">
                <td class="font-medium text-slate-900">{{ $m->nama }}</td>
                <td class="num">{{ Format::rupiah($m->biaya) }}</td>
                <td>{{ $m->dasar_pembagian ?: '—' }}</td>
                <td class="max-w-xs truncate text-slate-500">{{ $m->catatan }}</td>
                <td><x-aksi-baris :id="$m->id_overhead" :nama="$m->nama" /></td>
            </tr>
        @endforeach
    </x-table>
    <x-pager :paginator="$items" />

    <x-modal wire="showForm" name="oh" :title="$editId ? 'Ubah Overhead' : 'Tambah Overhead'">
        <form wire:submit="simpan" novalidate id="form-oh" class="space-y-4">
            <x-input name="nama" wire:model="nama" label="Nama biaya" placeholder="Contoh: Gas LPG" required />
            <x-input-rupiah model="biaya" label="Biaya" required />
            <x-input name="dasar_pembagian" wire:model="dasar_pembagian" label="Dasar pembagian ke produk" placeholder="Contoh: jam mesin, jumlah unit" hint="Wajib diketahui agar biaya dapat dibagi ke produk (BR-04)." />
            <x-textarea name="catatan" wire:model="catatan" label="Catatan" />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button type="submit" form="form-oh" wire:loading.attr="disabled" wire:target="simpan">Simpan</x-button>
        </x-slot:footer>
    </x-modal>
</div>
