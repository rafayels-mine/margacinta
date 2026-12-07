@props(['name', 'label' => null, 'hint' => null, 'required' => false, 'rows' => 3])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $error = $errors->first($name);
@endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}@if ($required)<span class="text-red-600" aria-hidden="true"> *</span>@endif</label>
    @endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @required($required)
              @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
              {{ $attributes->class(['input', 'input-error' => $error]) }}>{{ old($name, $slot) }}</textarea>
    @if ($hint && ! $error)<p class="hint">{{ $hint }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="error-text" role="alert">{{ $error }}</p>@endif
</div>
