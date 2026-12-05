<x-app-layout title="Status Kamar">
    {{-- Filter status --}}
    <div class="-mx-4 mb-5 overflow-x-auto px-4 lg:mx-0 lg:px-0">
        <div class="flex gap-2">
            <a href="{{ route('board.index') }}"
               @class(['inline-flex min-h-touch shrink-0 items-center gap-2 rounded-xl border px-4 text-sm font-semibold',
                       'border-brand-500 bg-brand-500 text-white' => ! $currentStatus,
                       'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => $currentStatus])>
                Semua <span class="rounded-md bg-black/10 px-1.5 text-xs">{{ $stats['rooms_total'] }}</span>
            </a>
            @foreach (\App\Enums\RoomStatus::cases() as $status)
                <a href="{{ route('board.index', ['status' => $status->value]) }}"
                   @class(['inline-flex min-h-touch shrink-0 items-center gap-2 rounded-xl border px-4 text-sm font-semibold',
                           'border-brand-500 bg-brand-500 text-white' => $currentStatus === $status,
                           'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => $currentStatus !== $status])>
                    <span class="h-2.5 w-2.5 rounded-full {{ $status->dotClasses() }}"></span>
                    {{ $status->label() }}
                    <span class="rounded-md bg-black/10 px-1.5 text-xs">{{ $stats['rooms'][$status->value] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <section class="card p-5">
        <x-room-legend class="mb-5" />
        <x-room-grid :floors="$floors" :warn-minutes="$warnMinutes" />
    </section>
</x-app-layout>
