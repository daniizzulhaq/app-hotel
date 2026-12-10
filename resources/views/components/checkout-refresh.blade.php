@props(['at' => null])
@if ($at)
    <span x-data="checkoutRefresh(@js(\Illuminate\Support\Carbon::parse($at)->toIso8601String()))" hidden></span>
@endif
