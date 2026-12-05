@props(['hotel' => null])
@if ($hotel?->logoUrl())
    <img src="{{ $hotel->logoUrl() }}" alt="Logo {{ $hotel->name }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
@else
    <span {{ $attributes->merge(['class' => 'flex items-center justify-center rounded-xl bg-brand-500 font-bold text-white']) }}>
        {{ \Illuminate\Support\Str::of($hotel?->name ?? 'H')->substr(0, 1)->upper() }}
    </span>
@endif
