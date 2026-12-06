@props(['floors', 'warnMinutes' => 15])

@forelse ($floors as $floor => $rooms)
    <div class="mb-5 last:mb-0">
        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Lantai {{ $floor }}</p>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
            @foreach ($rooms as $room)
                <div class="flex min-w-0 flex-col gap-2">
                    <x-room-tile :room="$room" :warn-minutes="$warnMinutes" />
                    @if ($room->status === \App\Enums\RoomStatus::Dibersihkan && ! $room->activeStay)
                        <x-room-clean-action :room="$room" />
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@empty
    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
        Belum ada kamar untuk ditampilkan.
    </div>
@endforelse
