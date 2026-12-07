@use('App\Support\Format')
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="seg" role="tablist" aria-label="Status rekomendasi">
            @foreach (['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $k => $label)
                <button type="button" role="tab" wire:click="$set('status', '{{ $k }}')" @class(['seg-btn', 'seg-btn-active' => $status === $k]) aria-selected="{{ $status === $k ? 'true' : 'false' }}">
                    {{ $label }} <span class="ml-1 text-xs opacity-80">({{ $hitung[$k] ?? 0 }})</span>
                </button>
            @endforeach
        </div>
        @if (\Illuminate\Support\Facades\Route::has('halaman.margin'))<x-button href="{{ route('halaman.margin') }}" variant="secondary" icon="trending">Buat dari Simulasi Margin</x-button>@endif
    </div>

    @forelse ($items as $r)
        @php $sekarang = (float) $r->produk?->harga_jual; $selisih = $sekarang > 0 ? round(((float) $r->harga_rekomendasi - $sekarang) / $sekarang * 100, 1) : null; @endphp
        <article class="card mb-4 p-5" wire:key="rek-{{ $r->id_rekomendasi }}">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <h2 class="flex items-center gap-2"><x-icon name="sparkles" class="h-5 w-5 text-brand-700" />{{ $r->produk?->nama_produk }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $r->created_at->translatedFormat('d M Y H:i') }} · target {{ rtrim(rtrim(number_format($r->margin_target, 2, ',', ''), '0'), ',') }}%</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-slate-600">Harga yang disarankan</p>
                    <p class="text-3xl font-extrabold tabular-nums text-brand-800">{{ Format::rupiah($r->harga_rekomendasi) }}</p>
                    @if ($selisih !== null)<p class="text-sm font-semibold {{ $selisih >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $selisih >= 0 ? '+' : '' }}{{ $selisih }}% dari harga sekarang</p>@endif
                </div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                <div class="rounded-xl bg-slate-50 p-3"><dt class="text-slate-600">HPP per unit</dt><dd class="font-bold tabular-nums">{{ Format::rupiah($r->hpp?->hpp_per_unit, 2) }}</dd></div>
                <div class="rounded-xl bg-slate-50 p-3"><dt class="text-slate-600">Harga sekarang</dt><dd class="font-bold tabular-nums">{{ $sekarang ? Format::rupiah($sekarang) : 'Belum ada' }}</dd></div>
                <div class="rounded-xl bg-slate-50 p-3"><dt class="text-slate-600">Margin efektif</dt><dd class="font-bold">{{ $r->margin_efektif }}%</dd></div>
                <div class="rounded-xl bg-slate-50 p-3"><dt class="text-slate-600">Untung / unit</dt><dd class="font-bold tabular-nums">{{ Format::rupiah((float) $r->harga_rekomendasi - (float) $r->hpp?->hpp_per_unit) }}</dd></div>
            </dl>

            @if ($r->dasar_perhitungan)<p class="mt-3 text-sm text-slate-700"><strong>Dasar perhitungan:</strong> {{ $r->dasar_perhitungan }}</p>@endif
            @foreach ($r->peringatan as $w)<x-alert :type="$w['level'] === 'bahaya' ? 'danger' : 'warning'" class="mt-3">{{ $w['pesan'] }}</x-alert>@endforeach

            @if ($r->status === 'menunggu')
                <div class="mt-4 flex flex-wrap justify-end gap-2">
                    <x-button variant="secondary" icon="x" x-on:click="$store.dialog.confirm({ title: 'Tolak rekomendasi?', message: 'Harga jual produk tidak akan berubah.', confirmText: 'Ya, tolak' }).then(ok => ok && $wire.tolak({{ $r->id_rekomendasi }}))">Tolak</x-button>
                    {{-- Elemen HTML biasa (bukan <x-button>): direktif @js tidak dikompilasi di dalam atribut tag komponen. --}}
                    <button type="button" class="btn btn-primary" x-on:click="$store.dialog.confirm({ title: 'Terima rekomendasi?', message: @js('Harga jual '.$r->produk?->nama_produk.' akan menjadi '.Format::rupiah($r->harga_rekomendasi).'.'), confirmText: 'Ya, terapkan', tone: 'primary' }).then(ok => ok && $wire.terima({{ $r->id_rekomendasi }}))"><x-icon name="check" />Terima dan terapkan</button>
                </div>
            @else
                <p class="mt-3"><x-badge :tone="$r->status === 'diterima' ? 'success' : 'neutral'">{{ ucfirst($r->status) }}</x-badge></p>
            @endif
        </article>
    @empty
        <x-card><x-empty-state icon="sparkles" title="Tidak ada rekomendasi {{ $status }}" text="Buat rekomendasi dari halaman Simulasi Margin setelah menghitung HPP." /></x-card>
    @endforelse
    <x-pager :paginator="$items" />
</div>
