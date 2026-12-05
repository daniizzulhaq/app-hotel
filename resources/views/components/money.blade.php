@props(['value' => 0])
<span {{ $attributes->merge(['class' => 'tabular-nums']) }}>{{ rupiah($value) }}</span>
