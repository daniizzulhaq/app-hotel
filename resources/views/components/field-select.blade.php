@props(['label', 'name', 'options' => [], 'value' => null, 'placeholder' => null, 'hint' => null])
@php
    $id = $attributes->get('id', $name);
    $current = old($name, $value instanceof \BackedEnum ? $value->value : $value);
@endphp
<div {{ $attributes->only('class') }}>
    <x-input-label :for="$id" :value="$label" />
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->except(['class', 'id'])->class(['form-input', 'border-rose-400' => $errors->has($name)]) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected((string) $current === (string) $optValue)>{{ $optLabel }}</option>
        @endforeach
    </select>
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" />
</div>
