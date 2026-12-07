@use('App\Support\Format')
@use('App\Livewire\PencatatanBiaya')
<div class="grid grid-cols-1 gap-5 xl:grid-cols-5">
    <div class="space-y-5 xl:col-span-3">
        {{-- Ucapkan / ketik --}}
        <x-card title="Ucapkan atau ketik" x-data="suara">
            <div class="flex gap-2">
                <div class="min-w-0 flex-1">
                    <label for="teks" class="sr-only">Pengeluaran</label>
                    <input id="teks" type="text" wire:model="teks" wire:keydown.enter="urai" placeholder='Contoh: "Beli gas 20 ribu"' class="input @error('teks') input-error @enderror">
                </div>
                <x-button variant="secondary" icon="check" wire:click="urai">Baca</x-button>
                <button type="button" class="btn btn-icon" :class="mendengar ? 'btn-danger animate-pulse' : 'btn-primary'" x-on:click="mulai()" x-show="didukung" x-cloak :aria-label="mendengar ? 'Sedang mendengarkan' : 'Mulai bicara'"><x-icon name="mic" class="h-6 w-6" /></button>
            </div>
            @error('teks')<p class="error-text" role="alert">{{ $message }}</p>@enderror
            <p class="hint" x-text="pesan || (mendengar ? 'Mendengarkan... ucapkan pengeluaran Anda.' : 'Hasil akan ditampilkan untuk Anda periksa sebelum disimpan.')"></p>
        </x-card>

        {{-- Ikon kategori --}}
        <x-card title="Atau pilih kategori">
            @if ($kategori->isEmpty())
                <x-empty-state icon="wallet" title="Belum ada kategori biaya" text="Tambahkan kategori pada menu Master Data → Overhead." />
            @else
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" role="radiogroup" aria-label="Kategori biaya">
                    @foreach ($kategori as $k)
                        @php $pilih = (string) $k->id_overhead === $id_overhead; @endphp
                        <button type="button" role="radio" aria-checked="{{ $pilih ? 'true' : 'false' }}" wire:click="pilihKategori({{ $k->id_overhead }})" wire:key="kat-{{ $k->id_overhead }}"
                                @class(['flex min-h-[6.5rem] flex-col items-center justify-center gap-2 rounded-2xl border-2 p-3 text-center font-semibold transition active:scale-[.98]',
                                    'border-brand-600 bg-brand-50 text-brand-800' => $pilih, 'border-slate-200 bg-white text-slate-700 hover:border-brand-300' => ! $pilih])>
                            <x-icon :name="PencatatanBiaya::ikon($k->nama)" class="h-9 w-9" /><span class="text-sm leading-tight">{{ $k->nama }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
            @error('id_overhead')<p class="error-text" role="alert">{{ $message }}</p>@enderror
        </x-card>

        {{-- Nominal --}}
        <x-card title="Nominal">
            <form wire:submit="simpan" novalidate class="space-y-4">
                <x-input-rupiah model="jumlah" label="Jumlah (Rp)" required />
                <div class="flex flex-wrap gap-2">
                    @foreach ([5000, 10000, 20000, 50000, 100000] as $n)<button type="button" class="btn btn-secondary btn-sm" wire:click="nominalCepat({{ $n }})">{{ Format::angka($n) }}</button>@endforeach
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-input name="tanggal" type="date" wire:model="tanggal" label="Tanggal" required />
                    <x-input name="deskripsi" wire:model="deskripsi" label="Keterangan" placeholder="Opsional" />
                </div>
                <x-button type="submit" size="lg" class="w-full" icon="check" wire:loading.attr="disabled" wire:target="simpan">Simpan pengeluaran</x-button>
            </form>
        </x-card>
    </div>

    <div class="xl:col-span-2">
        <x-card title="Pengeluaran terakhir" :padding="false">
            <div class="p-4">
                <x-table :headers="['Tanggal', 'Kategori', '>Jumlah', 'Via']" :empty="$riwayat->isEmpty()" empty-title="Belum ada pengeluaran" aria-label="Riwayat pengeluaran">
                    @foreach ($riwayat as $r)
                        <tr wire:key="bi-{{ $r->id_pencatatan_biaya }}">
                            <td class="whitespace-nowrap">{{ $r->tanggal->translatedFormat('d M') }}</td>
                            <td class="font-medium text-slate-900">{{ $r->biayaOverhead?->nama }}</td>
                            <td class="num font-semibold">{{ Format::rupiah($r->jumlah) }}</td>
                            <td><x-badge :tone="$r->sumber === 'suara' ? 'info' : 'neutral'">{{ $r->sumber }}</x-badge></td>
                        </tr>
                    @endforeach
                </x-table>
                <x-pager :paginator="$riwayat" />
            </div>
        </x-card>
    </div>

    {{-- Konfirmasi hasil suara (BR-08) --}}
    <x-modal wire="showKonfirmasi" name="konfirmasi-suara" title="Periksa sebelum disimpan" max-width="md">
        <div class="space-y-4">
            <x-alert type="info" title="Yang kami tangkap">“{{ $teksSuara }}”</x-alert>
            <x-select name="id_overhead" wire:model="id_overhead" label="Kategori" placeholder="Pilih kategori..." :options="$kategori->pluck('nama', 'id_overhead')" required />
            <x-input-rupiah model="jumlah" label="Jumlah (Rp)" required />
            <x-input name="deskripsi" wire:model="deskripsi" label="Keterangan" />
            <p class="hint">Pastikan kategori dan nominal sudah benar. Anda dapat mengoreksinya di sini.</p>
        </div>
        <x-slot:footer>
            <x-button variant="secondary" x-on:click="open = false">Batal</x-button>
            <x-button icon="check" wire:click="konfirmasiSuara" wire:loading.attr="disabled" wire:target="konfirmasiSuara">Ya, simpan</x-button>
        </x-slot:footer>
    </x-modal>
</div>
