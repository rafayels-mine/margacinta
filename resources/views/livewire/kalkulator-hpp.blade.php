@use('App\Support\Format')
@php
    $p = $this->pratinjau;
    $h = $p['hasil'];
@endphp
<div class="grid grid-cols-1 gap-5 xl:grid-cols-5">
    <div class="space-y-5 xl:col-span-3">
        {{-- 1. Produk dan jumlah hasil --}}
        <x-card title="1. Pilih produk">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-select name="id_produk" wire:model.live="id_produk" label="Produk" placeholder="Pilih produk..." :options="$produkList" required />
                <div>
                    <label for="jumlah_hasil" class="label">Jumlah hasil produksi (unit) <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="jumlah_hasil" type="number" step="any" min="0" inputmode="decimal" wire:model.live.debounce.500ms="jumlah_hasil" placeholder="Contoh: 20" class="input @error('jumlah_hasil') input-error @enderror">
                    @error('jumlah_hasil')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>
        </x-card>

        {{-- 2. Bahan baku dari BOM --}}
        <x-card title="2. Bahan baku (dari BOM)" :padding="false">
            @if ($h)
                <x-table :headers="['Bahan', '>Jumlah', '>Harga satuan', '>Subtotal']" aria-label="Biaya bahan baku">
                    @foreach ($h['bahan'] as $b)
                        <tr><td class="font-medium text-slate-900">{{ $b['nama_bahan'] }}</td>
                            <td class="num">{{ Format::angka($b['jumlah'], 2) }} {{ $b['satuan'] }}</td>
                            <td class="num">{{ Format::rupiah($b['harga_beli']) }}</td>
                            <td class="num font-semibold">{{ Format::rupiah($b['subtotal']) }}</td></tr>
                    @endforeach
                    <tr class="bg-brand-50/60"><td colspan="3" class="font-semibold">Total bahan baku</td><td class="num font-bold">{{ Format::rupiah($h['total_bahan']) }}</td></tr>
                </x-table>
            @elseif ($p['pesan'])
                <div class="p-4"><x-alert type="warning" title="Perhitungan belum dapat dilakukan">{{ $p['pesan'] }}</x-alert></div>
            @else
                <x-empty-state icon="package" title="Belum ada perhitungan" text="Pilih produk dan isi jumlah hasil produksi untuk melihat biaya bahan." />
            @endif
        </x-card>

        {{-- 3. Alokasi tenaga kerja dan overhead --}}
        <x-card title="3. Tenaga kerja dan overhead">
            <x-slot:actions>
                <x-button size="sm" variant="accent" icon="sparkles" wire:click="usulkan" wire:loading.attr="disabled" wire:target="usulkan">Minta usulan sistem</x-button>
                @if ($this->usulanAI !== null)
                    <x-button size="sm" variant="outline" icon="sparkles" wire:click="terapkanAI" wire:loading.attr="disabled" wire:target="terapkanAI">Terapkan usulan AI</x-button>
                @elseif ($this->errorAI !== null)
                    <x-alert type="warning" class="mt-2">{{ $this->errorAI }}</x-alert>
                @endif
            </x-slot:actions>

            @if ($catatanUsulan)<x-alert type="info" class="mb-4">{{ $catatanUsulan }}</x-alert>@endif

            @if ($this->usulanAI !== null)
                <x-alert type="info" class="mb-4">
                    <strong>Usulan alokasi dari AI (periksa sebelum simpan):</strong> {{ $this->usulanAI['catatan'] }}
                </x-alert>
                <div class="space-y-2 mb-4">
                    @foreach ($this->usulanAI['baris'] as $b)
                        <div class="flex items-center justify-between gap-2 text-sm p-2 rounded-xl bg-slate-50">
                            <span class="font-medium">{{ $b['tipe'] === 'tk' ? 'Tenaga kerja' : 'Overhead' }}</span>
                            <span class="text-slate-600">{{ $b['nama'] }}</span>
                            <span class="num font-semibold">{{ Format::rupiah((float) $b['nilai']) }}</span>
                            <span class="text-xs text-slate-500 italic">{{ $b['dasar'] }}</span>
                        </div>
                    @endforeach
                    <p class="text-xs text-slate-500 mt-2">Klik "Terapkan usulan AI" untuk masukkan ke baris alokasi di bawah (bisa diedit lagi).</p>
                </div>
            @endif

            <div class="space-y-3">
                @forelse ($alokasi as $i => $b)
                    <div class="rounded-xl border border-slate-200 p-3" wire:key="alokasi-{{ $i }}">
                        <div class="grid gap-3 sm:grid-cols-12">
                            <div class="sm:col-span-5">
                                <label class="label" for="al-{{ $i }}">{{ $b['tipe'] === 'tk' ? 'Tenaga kerja' : 'Overhead' }}</label>
                                <select id="al-{{ $i }}" wire:model.live="alokasi.{{ $i }}.id" class="input">
                                    <option value="">Pilih...</option>
                                    @foreach (($b['tipe'] === 'tk' ? $tkList : $ohList) as $id => $nama)<option value="{{ $id }}">{{ $nama }}</option>@endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="label" for="nv-{{ $i }}">Nilai (Rp)</label>
                                <input id="nv-{{ $i }}" type="number" step="any" min="0" inputmode="decimal" wire:model.live.debounce.500ms="alokasi.{{ $i }}.nilai" class="input tabular-nums">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="label" for="ds-{{ $i }}">Dasar pembagian</label>
                                <input id="ds-{{ $i }}" type="text" wire:model.live.debounce.500ms="alokasi.{{ $i }}.dasar" placeholder="Contoh: jam kerja" class="input">
                            </div>
                        </div>
                        <div class="mt-2 text-right"><button type="button" class="text-sm font-semibold text-red-600 hover:underline" wire:click="hapusAlokasi({{ $i }})">Hapus baris</button></div>
                    </div>
                @empty
                    <p class="text-sm text-slate-600">Belum ada biaya tambahan. Tambahkan tenaga kerja/overhead, atau minta usulan sistem.</p>
                @endforelse
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <x-button size="sm" variant="secondary" icon="plus" wire:click="tambahAlokasi('tk')">Tenaga kerja</x-button>
                <x-button size="sm" variant="secondary" icon="plus" wire:click="tambahAlokasi('oh')">Overhead</x-button>
            </div>
            <p class="hint">Setiap biaya wajib punya dasar pembagian agar dapat dipertanggungjawabkan (BR-04).</p>
        </x-card>
    </div>

    {{-- Ringkasan --}}
    <div class="space-y-5 xl:col-span-2">
        <section class="card sticky top-4 overflow-hidden">
            <div class="bg-brand-800 p-5 text-white">
                <p class="text-sm font-semibold uppercase tracking-wide text-brand-100">HPP per unit</p>
                <p class="mt-1 text-4xl font-extrabold tabular-nums">{{ $h ? Format::rupiah($h['hpp_per_unit'], 2) : 'Rp —' }}</p>
                @if ($h)<p class="mt-1 text-sm text-brand-100">{{ Format::rupiah($h['total_biaya_produksi']) }} ÷ {{ Format::angka($h['jumlah_hasil'], 2) }} unit</p>@endif
            </div>
            <div class="space-y-2 p-5 text-sm">
                @foreach ([['Bahan baku', 'total_bahan'], ['Tenaga kerja', 'total_tenaga_kerja'], ['Overhead', 'total_overhead']] as [$label, $k])
                    <div class="flex justify-between"><span class="text-slate-600">{{ $label }}</span><span class="font-semibold tabular-nums">{{ $h ? Format::rupiah($h[$k]) : '—' }}</span></div>
                @endforeach
                <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><span class="font-semibold">Total biaya produksi</span><span class="font-bold tabular-nums">{{ $h ? Format::rupiah($h['total_biaya_produksi']) : '—' }}</span></div>
            </div>

            <form wire:submit="simpan" novalidate class="space-y-4 border-t border-slate-100 p-5">
                <x-input name="tanggal" type="date" wire:model="tanggal" label="Tanggal produksi" required />
                <x-textarea name="catatan" wire:model="catatan" label="Catatan" rows="2" />
                <label class="flex items-start gap-3 text-sm"><input type="checkbox" wire:model="kurangi_stok" class="mt-0.5 h-5 w-5 rounded border-slate-300 text-brand-700">
                    <span><strong>Kurangi stok bahan baku</strong> sesuai BOM (produksi benar-benar dilakukan).</span></label>
                @error('kurangi_stok')<x-alert type="danger">{{ $message }}</x-alert>@enderror
                <x-button type="submit" size="lg" class="w-full" icon="check" :disabled="! $h" wire:loading.attr="disabled" wire:target="simpan">Simpan HPP</x-button>
                <p class="hint">Riwayat HPP lama tidak pernah diubah; perubahan harga bahan hanya memengaruhi perhitungan berikutnya.</p>
            </form>
        </section>
    </div>

    {{-- Riwayat --}}
    <div class="xl:col-span-5">
        <x-card title="Riwayat perhitungan terakhir" :padding="false">
            <div class="p-4 sm:p-6">
                <x-table :headers="['Tanggal', 'Produk', '>Jumlah hasil', '>Total biaya', '>HPP per unit', '>Lanjut']" :empty="$riwayat->isEmpty()" empty-title="Belum ada riwayat HPP" aria-label="Riwayat HPP">
                    @foreach ($riwayat as $r)
                        <tr wire:key="rw-{{ $r->id_hpp }}">
                            <td>{{ $r->tanggal->translatedFormat('d M Y') }}</td>
                            <td class="font-medium text-slate-900">{{ $r->produk?->nama_produk }}</td>
                            <td class="num">{{ Format::angka($r->jumlah_hasil, 2) }}</td>
                            <td class="num">{{ Format::rupiah($r->total_biaya_produksi) }}</td>
                            <td class="num font-semibold">{{ Format::rupiah($r->hpp_per_unit, 2) }}</td>
                            <td class="num">@if (\Illuminate\Support\Facades\Route::has('halaman.margin'))<a href="{{ route('halaman.margin', ['hpp' => $r->id_hpp]) }}" class="btn btn-ghost btn-sm">Simulasi harga</a>@endif</td>
                        </tr>
                    @endforeach
                </x-table>
            </div>
        </x-card>
    </div>
</div>
