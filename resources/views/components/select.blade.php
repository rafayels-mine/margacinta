@props(['name', 'label' => null, 'options' => [], 'placeholder' => null, 'hint' => null, 'required' => false])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $error = $errors->first($name);
    $dipilih = (string) old($name, $attributes->get('value'));
@endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}@if ($required)<span class="text-red-600" aria-hidden="true"> *</span>@endif</label>
    @endif
    <select id="{{ $id }}" name="{{ $name }}" @required($required)
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->except('value')->class(['input pr-10', 'input-error' => $error]) }}>
        @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $nilai => $teks)
            <option value="{{ $nilai }}" @selected((string) $nilai === $dipilih)>{{ $teks }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @if ($hint && ! $error)<p class="hint">{{ $hint }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="error-text" role="alert">{{ $error }}</p>@endif
</div>
