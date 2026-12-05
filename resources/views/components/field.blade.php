@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null, 'prefix' => null, 'suffix' => null])
@php $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name)); @endphp
<div {{ $attributes->only('class') }}>
    <x-input-label :for="$id" :value="$label" />
    <div class="relative">
        @if ($prefix)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-medium text-slate-500">{{ $prefix }}</span>
        @endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
            {{ $attributes->except(['class', 'id'])->class(['form-input', 'pl-11' => $prefix, 'pr-14' => $suffix, 'border-rose-400' => $errors->has($name)]) }}>
        @if ($suffix)
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-sm text-slate-500">{{ $suffix }}</span>
        @endif
    </div>
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" />
</div>
