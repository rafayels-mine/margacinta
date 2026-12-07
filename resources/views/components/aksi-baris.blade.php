@props(['id', 'nama', 'ubah' => true, 'hapus' => true, 'pesanHapus' => null])
{{-- Tombol ubah/hapus pada baris tabel Livewire. Hapus selalu lewat dialog konfirmasi. --}}
<div class="flex justify-end gap-1">
    @if ($ubah)
        <button type="button" class="btn btn-ghost btn-sm btn-icon" wire:click="ubah({{ $id }})" aria-label="Ubah {{ $nama }}"><x-icon name="pencil" /></button>
    @endif
    @if ($hapus)
        <button type="button" class="btn btn-ghost btn-sm btn-icon text-red-600 hover:bg-red-50" aria-label="Hapus {{ $nama }}"
                x-on:click="$store.dialog.confirm({ title: 'Hapus data?', message: @js($pesanHapus ?? 'Data '.$nama.' akan dihapus permanen.'), confirmText: 'Ya, hapus' }).then(ok => ok && $wire.hapus({{ $id }}))">
            <x-icon name="trash" />
        </button>
    @endif
</div>
