{{-- A label, a control, a hint and the error, connected for screen readers. --}}
@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null, 'bag' => 'default', 'id' => null, 'as' => 'input'])
@php
    $id ??= $name;
    $messages = $errors->getBag($bag)->get($name);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $messages ? "{$id}-error" : null])->filter()->join(' ');
    $control = $attributes->except('class')->merge([
        'id' => $id,
        'name' => $name,
        'aria-invalid' => $messages ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ])->class('control');
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="font-semibold">{{ $label }}</label>
    @if ($as === 'select')
        <select {{ $control }}>{{ $slot }}</select>
    @else
        <input type="{{ $type }}" @if ($value !== null && ! in_array($type, ['password', 'file'])) value="{{ $value }}" @endif {{ $control }}>
    @endif
    @if ($hint)
        <p id="{{ $id }}-hint" class="muted mt-1.5 text-base">{{ $hint }}</p>
    @endif
    @if ($messages)
        <p id="{{ $id }}-error" class="mt-1.5 font-semibold text-danger">{{ $messages[0] }}</p>
    @endif
</div>
