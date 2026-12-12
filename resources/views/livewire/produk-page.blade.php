@use('App\Support\Format')
@php
    $kelola = auth()->user()->can('create', \App\Models\Produk::class);
    $lihatBom = auth()->user()->can('viewAny', \App\Models\Bom::class);
@endphp
<div>
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="relative min-w-0 flex-1 sm:max-w-md">
            <label for="cari" class="sr-only">Cari produk</label>
            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500" />
            <input id="cari" type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari produk..." class="input input-pill min-h-[3.25rem]">
        </div>
        @if ($kelola)<x-button icon="plus" wire:click="tambah" class="ml-auto">Tambah Produk</x-button>@endif
    </div>

    {{-- Filter kategori: "Semua" menampilkan seluruh produk. --}}
    @php
        $pilihan = ['' => ['Semua', $jumlahPerKategori->sum()]];
        foreach ($jumlahPerKategori as $nama => $jumlah) {
            $pilihan[$nama === '' ? '-' : $nama] = [$nama === '' ? 'Tanpa kategori' : $nama, $jumlah];
        }
        $chip = 'inline-flex min-h-tap shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500';
    @endphp
    @if (count($pilihan) > 1)
        <nav aria-label="Filter kategori produk" class="mb-5 flex flex-wrap gap-2">
            @foreach ($pilihan as $nilai => [$label, $jumlah])
                @php $aktif = $filterKategori === (string) $nilai; @endphp
                <button type="button" wire:key="kategori-{{ $loop->index }}" wire:click="pilihKategori(@js((string) $nilai))" aria-pressed="{{ $aktif ? 'true' : 'false' }}"
                        @class([$chip, 'border-brand-700 bg-brand-700 text-white' => $aktif, 'border-slate-200 bg-white text-slate-700 hover:border-brand-300 hover:bg-brand-50' => ! $aktif])>
                    {{ $label }}
                    <span @class(['rounded-full px-2 py-0.5 text-xs tabular-nums', 'bg-white/20' => $aktif, 'bg-slate-100 text-slate-600' => ! $aktif])>{{ $jumlah }}</span>
                </button>
            @endforeach
        </nav>
    @endif

    @if ($items->isEmpty())
        <x-card><x-empty-state icon="bag" :title="$cari ? 'Produk tidak ditemukan' : 'Belum ada produk'" text="Tambahkan produk, lalu susun komposisi bahannya (BOM) untuk menghitung HPP." /></x-card>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @foreach ($items as $p)
                @php $bomAktif = $p->bom->first(); @endphp
                <x-product-card wire:key="produk-{{ $p->id_produk }}" :name="$p->nama_produk" :price="$p->harga_jual ? Format::rupiah($p->harga_jual) : null" :image="$p->gambar_url" :badge="$p->kategori" badge-tone="neutral">
                    <div class="mb-3 text-sm">
                        @if ($bomAktif)
                            <x-badge tone="success">BOM v{{ $bomAktif->versi }} · {{ $bomAktif->bom_detail_count }} bahan</x-badge>
                        @else
                            <x-badge tone="warning">Belum ada BOM</x-badge>
                        @endif
                        @unless ($p->harga_jual)<x-badge tone="neutral" class="ml-1">Belum berharga</x-badge>@endunless
                        <x-badge tone="neutral" class="ml-1">Stok {{ Format::angka($p->stok, 2) }}</x-badge>
                        <x-badge :tone="$p->is_active ? 'success' : 'warning'" class="ml-1">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if ($lihatBom)<x-button size="sm" variant="secondary" wire:click="bukaBom({{ $p->id_produk }})" icon="package">BOM</x-button>@endif
                        @if ($kelola)
                            <x-button size="sm" variant="ghost" wire:click="ubah({{ $p->id_produk }})" icon="pencil" aria-label="Ubah {{ $p->nama_produk }}">Ubah</x-button>
                            <button type="button" class="btn btn-ghost btn-sm btn-icon text-red-600 hover:bg-red-50" aria-label="Hapus {{ $p->nama_produk }}"
                                    x-on:click="$store.dialog.confirm({ title: 'Hapus produk?', message: @js('Produk '.$p->nama_produk.' beserta BOM-nya akan dihapus permanen.'), confirmText: 'Ya, hapus' }).then(ok => ok && $wire.hapus({{ $p->id_produk }}))"><x-icon name="trash" /></button>
                        @endif
                    </div>
                </x-product-card>
            @endforeach
        </div>
        <x-pager :paginator="$items" />
    @endif

    {{-- Form produk --}}
    <x-modal wire="showForm" name="produk" :title="$editId ? 'Ubah Produk' : 'Tambah Produk'">
        <form wire:submit="simpan" novalidate id="form-produk" class="space-y-4">
            <x-input name="nama_produk" wire:model="nama_produk" label="Nama produk" placeholder="Contoh: Dodol Singkong" required />
            <div>
                <label for="f-kategori" class="label">Kategori</label>
                <select id="f-kategori" name="kategori" wire:model="kategori" class="input @error('kategori') input-error @enderror">
                    <option value="">Tanpa kategori</option>
                    @foreach (\App\Models\Produk::KATEGORI as $k)<option value="{{ $k }}">{{ $k }}</option>@endforeach
                </select>
                @error('kategori')<p class="error-text" role="alert">{{ $message }}</p>@enderror
            </div>
            <x-input-rupiah model="harga_jual" label="Harga jual" hint="Boleh dikosongkan; tetapkan nanti lewat Simulasi Margin atau Rekomendasi Harga." />
            <x-input name="stok" wire:model="stok" type="number" min="0" step="0.01" inputmode="decimal" label="Stok barang jadi" hint="Stok awal produk yang sudah ada adalah 0." required />
            <label for="is_active" class="inline-flex min-h-tap items-center gap-2 font-medium">
                <input id="is_active" type="checkbox" wire:model="is_active" class="h-5 w-5 rounded border-slate-300 text-brand-700">
                Produk aktif (tersedia untuk kasir dan rekomendasi)
            </label>
            <div>
                <label for="foto" class="label">Gambar produk</label>
                <div class="flex items-center gap-4">
                    <div class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-50 text-brand-300">
                        @if ($foto && $foto->isPreviewable())<img src="{{ $foto->temporaryUrl() }}" alt="Pratinjau" class="h-full w-full object-cover">
                        @elseif ($gambar)<img src="{{ str_starts_with($gambar, 'http') ? $gambar : asset('storage/'.$gambar) }}" alt="Gambar saat ini" class="h-full w-full object-cover">
                        @else<x-icon name="image" class="h-8 w-8" />@endif
                    </div>
                    <input id="foto" type="file" wire:model="foto" accept="image/*" class="block w-full text-sm file:mr-3 file:min-h-tap file:rounded-xl file:border-0 file:bg-brand-100 file:px-4 file:font-semibold file:text-brand-800 hover:file:bg-brand-200">
                </div>
                <div wire:loading wire:target="foto" class="hint">Mengunggah gambar...</div>
                @error('foto')<p class="error-text" role="alert">{{ $message }}</p>@enderror
            </div>
            <x-textarea name="deskripsi" wire:model="deskripsi" label="Deskripsi" />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button type="submit" form="form-produk" wire:loading.attr="disabled" wire:target="simpan,foto">Simpan</x-button>
        </x-slot:footer>
    </x-modal>

    {{-- Editor BOM --}}
    <x-modal wire="showBom" name="bom" title="Komposisi Bahan (BOM)" max-width="xl">
        @php $bolehUbahBom = auth()->user()->can('create', \App\Models\Bom::class); @endphp
        <p class="mb-4 text-sm text-slate-600">Jumlah bahan untuk <strong>satu batch</strong> produksi. HPP per unit = total biaya batch ÷ jumlah hasil.</p>
        <form wire:submit.prevent="simpanBom" novalidate id="form-bom" class="space-y-3">
            @error('baris')<x-alert type="danger">{{ $message }}</x-alert>@enderror
            @foreach ($baris as $i => $b)
                <div class="flex items-start gap-2" wire:key="baris-{{ $i }}">
                    <div class="min-w-0 flex-1">
                        <label class="sr-only" for="bahan-{{ $i }}">Bahan {{ $i + 1 }}</label>
                        <select id="bahan-{{ $i }}" wire:model.live="baris.{{ $i }}.id_bahan" @disabled(! $bolehUbahBom) class="input @error('baris.'.$i.'.id_bahan') input-error @enderror">
                            <option value="">Pilih bahan...</option>
                            @foreach ($bahan as $m)<option value="{{ $m->id_bahan }}">{{ $m->nama_bahan }} ({{ $m->satuan }})</option>@endforeach
                        </select>
                        @error('baris.'.$i.'.id_bahan')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="w-28 shrink-0">
                        <label class="sr-only" for="jumlah-{{ $i }}">Jumlah {{ $i + 1 }}</label>
                        <input id="jumlah-{{ $i }}" type="number" step="any" min="0" inputmode="decimal" placeholder="Jumlah" wire:model.live.debounce.400ms="baris.{{ $i }}.jumlah" @disabled(! $bolehUbahBom) class="input @error('baris.'.$i.'.jumlah') input-error @enderror">
                        @error('baris.'.$i.'.jumlah')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                    </div>
                    @if ($bolehUbahBom)
                        <button type="button" class="btn btn-ghost btn-icon text-red-600 hover:bg-red-50" wire:click="hapusBaris({{ $i }})" aria-label="Hapus baris {{ $i + 1 }}"><x-icon name="x" /></button>
                    @endif
                </div>
            @endforeach
            @if ($bolehUbahBom)<x-button variant="secondary" size="sm" icon="plus" wire:click="tambahBaris">Tambah bahan</x-button>@endif

            <div class="rounded-xl bg-brand-50 p-3 text-sm">
                Estimasi biaya bahan per batch: <strong class="tabular-nums">{{ Format::rupiah($estimasi) }}</strong>
            </div>

            @if ($bolehUbahBom)
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-input name="versi" wire:model="versi" label="Versi BOM" placeholder="Otomatis" hint="Kosongkan untuk penomoran otomatis." />
                    <div class="flex items-end"><label class="inline-flex min-h-tap items-center gap-2 font-medium"><input type="checkbox" wire:model="bomAktif" class="h-5 w-5 rounded border-slate-300 text-brand-700"> BOM aktif (dipakai menghitung HPP)</label></div>
                </div>
            @endif
        </form>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Tutup</x-button>
            @if ($bolehUbahBom)
                @if ($bomId)<x-button variant="secondary" wire:click="simpanBom(true)" wire:loading.attr="disabled">Simpan sebagai versi baru</x-button>@endif
                <x-button type="submit" form="form-bom" wire:loading.attr="disabled" wire:target="simpanBom">{{ $bomId ? 'Simpan perubahan' : 'Simpan BOM' }}</x-button>
            @endif
        </x-slot:footer>
    </x-modal>
</div>
