@props(['action', 'placeholder' => 'Cari…'])
<form method="GET" action="{{ $action }}" {{ $attributes->merge(['class' => 'flex flex-wrap items-end gap-2']) }}>
    <div class="relative min-w-0 flex-1 basis-56">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" class="form-input pl-10" aria-label="Cari">
        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z"/></svg>
    </div>
    {{ $slot }}
    <button type="submit" class="btn-secondary">Cari</button>
    @if (request()->hasAny(['q', 'status', 'floor', 'type', 'role', 'category', 'method', 'date']))
        <a href="{{ $action }}" class="btn text-slate-500 hover:bg-slate-100">Reset</a>
    @endif
</form>
