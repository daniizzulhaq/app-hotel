@props(['room', 'warnMinutes' => 15])
@php
    $stay = $room->activeStay;
    $isTransit = $stay?->isTransit();
@endphp
<a href="{{ route('board.show', $room) }}"
   class="group relative flex min-h-[104px] flex-col justify-between rounded-2xl border-2 p-3 transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-500 {{ $room->status->tileClasses() }}"
   aria-label="Kamar {{ $room->number }}, {{ $room->status->label() }}">
    <div class="flex items-start justify-between gap-1">
        <div>
            <p class="text-xl font-bold leading-none">{{ $room->number }}</p>
            <p class="mt-1 truncate text-xs opacity-75">{{ $room->roomType->name }}</p>
        </div>
        @if ($isTransit)
            <span class="inline-flex items-center gap-0.5 rounded-md bg-violet-600 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white" title="Transit">
                <x-icon name="bolt" class="h-3 w-3" /> Transit
            </span>
        @endif
    </div>

    <div class="mt-2 space-y-1">
        @if ($stay)
            <p class="truncate text-xs font-medium">{{ $stay->guest->name }}</p>
        @endif

        @if ($isTransit)
            <span x-data="countdown('{{ $stay->planned_checkout_at->toIso8601String() }}', {{ (int) $warnMinutes }})"
                  :class="classes" x-text="text"
                  class="inline-block rounded-md px-1.5 py-0.5 text-[11px] font-semibold tabular-nums"></span>
        @else
            <span class="inline-block rounded-md px-1.5 py-0.5 text-[11px] font-semibold {{ $room->status->badgeClasses() }}">
                {{ $room->status->label() }}
            </span>
        @endif
    </div>
</a>
