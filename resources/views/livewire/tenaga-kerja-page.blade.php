@use('App\Support\Format')
<div>
    <div class="mb-4 flex justify-end"><x-button icon="plus" wire:click="tambah">Tambah Tenaga Kerja</x-button></div>

    <x-table :headers="['Jenis', '>Biaya', 'Per', 'Dasar Pembagian', '>Aksi']" :empty="$items->isEmpty()" empty-title="Belum ada biaya tenaga kerja"
             empty-text="Catat upah pekerja agar ikut terhitung dalam HPP." aria-label="Daftar biaya tenaga kerja">
        @foreach ($items as $m)
            <tr wire:key="tk-{{ $m->id_tenaga_kerja }}">
                <td class="font-medium text-slate-900">{{ $m->jenis }}</td>
                <td class="num">{{ Format::rupiah($m->biaya) }}</td>
                <td>{{ $m->satuan_waktu }}</td>
                <td>{{ $m->dasar_pembagian ?: '—' }}</td>
                <td><x-aksi-baris :id="$m->id_tenaga_kerja" :nama="$m->jenis" /></td>
            </tr>
        @endforeach
    </x-table>
    <x-pager :paginator="$items" />

    <x-modal wire="showForm" name="tk" :title="$editId ? 'Ubah Tenaga Kerja' : 'Tambah Tenaga Kerja'">
        <form wire:submit="simpan" novalidate id="form-tk" class="space-y-4">
            <x-input name="jenis" wire:model="jenis" label="Jenis pekerjaan" placeholder="Contoh: Pembuat kue" required />
            <x-input-rupiah model="biaya" label="Biaya" required />
            <x-select name="satuan_waktu" wire:model="satuan_waktu" label="Dihitung per" :options="['jam' => 'Jam', 'hari' => 'Hari', 'bulan' => 'Bulan']" required />
            <x-input name="dasar_pembagian" wire:model="dasar_pembagian" label="Dasar pembagian ke produk" placeholder="Contoh: jam kerja, jumlah unit" hint="Wajib diketahui agar biaya dapat dibagi ke produk (BR-04)." />
            <x-textarea name="catatan" wire:model="catatan" label="Catatan" />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button type="submit" form="form-tk" wire:loading.attr="disabled" wire:target="simpan">Simpan</x-button>
        </x-slot:footer>
    </x-modal>
</div>
