<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-slate-600']) }}>
    @foreach (\App\Enums\RoomStatus::cases() as $status)
        <span class="inline-flex items-center gap-1.5">
            <span class="h-2.5 w-2.5 rounded-full {{ $status->dotClasses() }}"></span>{{ $status->label() }}
        </span>
    @endforeach
    <span class="inline-flex items-center gap-1.5">
        <span class="inline-flex items-center rounded bg-violet-600 px-1 text-[10px] font-bold text-white"><x-icon name="bolt" class="h-3 w-3" /></span>Transit
    </span>
</div>
