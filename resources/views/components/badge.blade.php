@props(['tone' => 'slate'])
@php
    $tones = [
        'slate' => 'bg-slate-100 text-slate-600',
        'brand' => 'bg-brand-100 text-brand-700',
        'emerald' => 'bg-emerald-100 text-emerald-700',
        'rose' => 'bg-rose-100 text-rose-700',
        'amber' => 'bg-amber-100 text-amber-800',
        'indigo' => 'bg-indigo-100 text-indigo-700',
        'violet' => 'bg-violet-100 text-violet-700',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-semibold '.($tones[$tone] ?? $tones['slate'])]) }}>{{ $slot }}</span>
