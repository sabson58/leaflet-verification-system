@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'help' => null, 'id' => null])
@php
    $id ??= 'f_'.str_replace(['[', ']', '.'], '_', $name);
    $dot = str_replace(['[', ']'], ['.', ''], $name);
    $current = $type === 'password' ? null : old($dot, $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value);
@endphp
<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    @if ($label)<label for="{{ $id }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>@endif
    <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" value="{{ $current }}"
        {{ $attributes->except('class')->merge(['class' => 'form-control'.($errors->has($dot) ? ' is-invalid' : '')]) }}
        @if($required) required @endif
        @if($help) aria-describedby="{{ $id }}_help" @endif>
    @error($dot)<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if ($help)<div id="{{ $id }}_help" class="form-text">{{ $help }}</div>@endif
</div>
