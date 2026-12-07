@use('App\Support\Format')
@php $adaHpp = (bool) $this->hppTerpilih; @endphp
<div class="grid grid-cols-1 gap-5 xl:grid-cols-5">
    <div class="space-y-5 xl:col-span-3">
        <x-card title="1. HPP yang dipakai">
            <div class="space-y-4">
                <x-select name="id_hpp" wire:model.live="id_hpp" label="Dari perhitungan HPP" placeholder="— atau isi HPP manual di bawah —" :options="$opsiHpp" />
                @unless ($adaHpp)
                    <x-input-rupiah model="hpp_manual" :live="true" label="HPP per unit (manual)" hint="Untuk mencoba-coba. Menetapkan harga dan membuat rekomendasi memerlukan HPP dari perhitungan." />
                @else
                    <p class="rounded-xl bg-brand-50 p-3 text-sm">Produk <strong>{{ $this->hppTerpilih->produk?->nama_produk }}</strong> · HPP <strong class="tabular-nums">{{ Format::rupiah($this->hppTerpilih->hpp_per_unit, 2) }}</strong> per unit
                        · harga jual saat ini <strong>{{ $this->hppTerpilih->produk?->harga_jual ? Format::rupiah($this->hppTerpilih->produk->harga_jual) : 'belum ditetapkan' }}</strong></p>
                @endunless
            </div>
        </x-card>

        <x-card title="2. Target keuntungan">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-select name="metode" wire:model.live="metode" label="Cara menghitung" :options="['margin' => 'Margin (% dari harga jual)', 'markup' => 'Markup (% di atas HPP)']" />
                <div>
                    <label for="persen" class="label">Target (%)</label>
                    <input id="persen" type="number" step="any" min="0" inputmode="decimal" wire:model.live.debounce.300ms="persen" class="input tabular-nums @error('persen') input-error @enderror">
                    @error('persen')<p class="error-text" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="hint">Margin 40% berarti 40% dari <em>harga jual</em> adalah untung. Markup 40% berarti harga = HPP + 40% dari <em>HPP</em>. Hasilnya berbeda.</p>

            <div class="mt-3 flex flex-wrap gap-2">
                @if (app(\App\Services\AIUsulanService::class)->aktif())
                    <x-button size="sm" variant="accent" icon="sparkles" wire:click="usulkanMargin" wire:loading.attr="disabled" wire:target="usulkanMargin">Minta usulan margin AI</x-button>
                    <x-button size="sm" variant="outline" icon="sparkles" wire:click="terapkanMargin" wire:loading.attr="disabled" wire:target="terapkanMargin">Terapkan usulan AI</x-button>
                @else
                    <x-alert type="warning" class="mt-2 text-sm">AI belum diaktifkan. Isi GEMINI_API_KEY di .env (dapatkan dari https://aistudio.google.com/apikey).</x-alert>
                @endif
                @if ($this->errorAI !== null)
                    <x-alert type="warning" class="mt-2 text-sm">{{ $this->errorAI }}</x-alert>
                @endif
            </div>

            @if ($this->usulanMargin !== null)
                <x-alert type="info" class="mt-3 text-sm">
                    <strong>Usulan target margin dari AI:</strong> {{ $this->usulanMargin['persen'] }}% ({{ $this->usulanMargin['metode'] }}).
                    <span class="block text-xs text-slate-600 mt-1">{{ $this->usulanMargin['alasan'] }}</span>
                </x-alert>
            @endif

            @if ($dua)
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach (['margin' => 'Margin', 'markup' => 'Markup'] as $k => $label)
                        @php $d = $dua[$k]; @endphp
                        <div @class(['rounded-2xl border p-4', 'border-brand-600 bg-brand-50' => $metode === $k, 'border-slate-200' => $metode !== $k])>
                            <p class="text-sm font-semibold text-slate-600">{{ $label }} {{ rtrim(rtrim(number_format((float) $persen, 2, ',', ''), '0'), ',') }}%</p>
                            <p class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $d ? Format::rupiah($d['harga_jual']) : '—' }}</p>
                            @if ($d)<p class="text-sm text-slate-600">Untung {{ Format::rupiah($d['keuntungan_per_unit']) }} / unit · margin efektif {{ $d['margin_persen'] }}%</p>@else<p class="text-sm text-slate-500">Tidak dapat dihitung</p>@endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        @if ($tabel)
            <x-card title="Perbandingan target ({{ $metode === 'margin' ? 'margin' : 'markup' }})" :padding="false">
                <div class="p-4 sm:p-6">
                    <x-table :headers="['Target', '>Harga jual', '>Untung / unit', '>Margin efektif']" aria-label="Perbandingan target keuntungan">
                        @foreach ($tabel as $t)
                            <tr><td class="font-medium">{{ $t['persen'] }}%</td><td class="num font-semibold">{{ Format::rupiah($t['harga_jual']) }}</td><td class="num">{{ Format::rupiah($t['keuntungan_per_unit']) }}</td><td class="num">{{ $t['margin_persen'] }}%</td></tr>
                        @endforeach
                    </x-table>
                </div>
            </x-card>
        @endif
    </div>

    <div class="xl:col-span-2">
        <section class="card sticky top-4 overflow-hidden">
            <div class="bg-brand-800 p-5 text-white">
                <p class="text-sm font-semibold uppercase tracking-wide text-brand-100">Harga jual hasil simulasi</p>
                <p class="mt-1 text-4xl font-extrabold tabular-nums">{{ $hasil ? Format::rupiah($hasil['harga_jual']) : 'Rp —' }}</p>
                @if ($hasil)<p class="mt-1 text-sm text-brand-100">Untung {{ Format::rupiah($hasil['keuntungan_per_unit']) }} per unit</p>@endif
            </div>

            <div class="space-y-4 p-5">
                <x-input-rupiah model="harga_akhir" :live="true" label="Harga akhir yang Anda tetapkan" hint="Boleh disesuaikan (mis. dibulatkan). Keputusan harga ada pada Anda." />

                @foreach ($peringatan as $w)
                    <x-alert :type="$w['level'] === 'bahaya' ? 'danger' : 'warning'" :title="$w['level'] === 'bahaya' ? 'Awas, rugi' : 'Perhatian'">{{ $w['pesan'] }}</x-alert>
                @endforeach
                @if ($marginAkhir !== null && ! $peringatan)<p class="text-sm font-medium text-emerald-700">Harga aman. Margin efektif {{ $marginAkhir }}%.</p>@endif
                @error('id_hpp')<x-alert type="danger">{{ $message }}</x-alert>@enderror
                @error('harga_akhir')<p class="error-text" role="alert">{{ $message }}</p>@enderror

                <div class="flex flex-col gap-2">
                    @if ($peringatan)
                        {{-- Ada peringatan guardrail: minta konfirmasi, lalu keputusan tetap pada pemilik (BR-09). --}}
                        <button type="button" class="btn btn-lg btn-primary" @disabled(! $adaHpp) x-on:click="$store.dialog.confirm({ title: 'Tetap tetapkan harga ini?', message: @js(collect($peringatan)->pluck('pesan')->implode(' ')), confirmText: 'Ya, tetapkan', tone: 'danger' }).then(ok => ok && $wire.tetapkan())"><x-icon name="check" />Tetapkan harga jual</button>
                    @else
                        <x-button size="lg" icon="check" :disabled="! $adaHpp" wire:click="tetapkan">Tetapkan harga jual</x-button>
                    @endif
                    <x-button variant="secondary" icon="sparkles" :disabled="! $adaHpp" wire:click="buatRekomendasi">Simpan sebagai rekomendasi</x-button>
                </div>
                @unless ($adaHpp)<p class="hint">Pilih HPP dari perhitungan untuk dapat menetapkan harga.</p>@endunless
            </div>
        </section>
    </div>
</div>
