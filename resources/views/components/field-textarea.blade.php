@props(['label', 'name', 'value' => null, 'rows' => 3, 'hint' => null])
<div {{ $attributes->only('class') }}>
    <x-input-label :for="$name" :value="$label" />
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
        {{ $attributes->except('class')->class(['form-input py-2.5', 'border-rose-400' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" />
</div>
