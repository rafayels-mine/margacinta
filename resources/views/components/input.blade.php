@props([
    'name',
    'label' => null,
    'type' => 'text',
    'hint' => null,
    'required' => false,
    'icon' => null,
])
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name));
    $error = $errors->first($name);
    $describedBy = trim(($error ? "$id-error " : '').($hint ? "$id-hint" : ''));
@endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}@if ($required)<span class="text-red-600" aria-hidden="true"> *</span>@endif</label>
    @endif
    <div class="relative">
        @if ($icon)
            <x-icon :name="$icon" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
        @endif
        <input
            id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password') value="{{ old($name, $attributes->get('value')) }}" @endif
            @required($required)
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except(['id', 'value'])->class(['input', 'input-error' => $error, 'pl-11' => $icon]) }}
        >
    </div>
    @if ($hint && ! $error)<p id="{{ $id }}-hint" class="hint">{{ $hint }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="error-text" role="alert">{{ $error }}</p>@endif
</div>
