@props(['name' => null, 'model' => null, 'label' => null, 'hint' => null, 'required' => false, 'value' => null, 'live' => false, 'id' => null])
@php
    $kunci = $model ?? $name;
    $id = $id ?? 'f-'.str_replace(['[', ']', '.'], '-', $kunci);
    $error = $errors->first($kunci);
    $awal = $model ? null : old($name, $value);
@endphp
{{-- Tampilan "1.250.000"; nilai yang dikirim ke server tetap angka murni.
     Form biasa: name="..."  |  Livewire: model="nama_properti" --}}
<div x-data="rupiah(@js($awal), @js($model), @js((bool) $live))">
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}@if ($required)<span class="text-red-600" aria-hidden="true"> *</span>@endif</label>
    @endif
    <div class="relative">
        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 font-semibold text-slate-500">Rp</span>
        <input id="{{ $id }}" type="text" inputmode="numeric" autocomplete="off" x-model="display"
               @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
               {{ $attributes->class(['input pl-12 tabular-nums', 'input-error' => $error]) }}>
        @unless ($model)<input type="hidden" name="{{ $name }}" :value="raw">@endunless
    </div>
    @if ($hint && ! $error)<p class="hint">{{ $hint }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="error-text" role="alert">{{ $error }}</p>@endif
</div>
