@props(['name', 'label', 'checked' => false, 'hint' => null])
<label class="flex min-h-touch cursor-pointer items-center gap-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) class="peer sr-only">
    <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-500 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 peer-focus-visible:ring-offset-2"></span>
    <span>
        <span class="block text-sm font-medium text-slate-700">{{ $label }}</span>
        @if ($hint)<span class="block text-xs text-slate-500">{{ $hint }}</span>@endif
    </span>
</label>
