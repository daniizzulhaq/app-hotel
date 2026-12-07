@props(['count' => 0])
@if ($count > 0)
    <span {{ $attributes->class(['inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold leading-none text-white ring-2 ring-white']) }}
          role="status" aria-label="{{ $count }} booking menunggu cekin" data-booking-count="{{ $count }}">{{ $count > 99 ? '99+' : $count }}</span>
@endif
