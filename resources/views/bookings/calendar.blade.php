<x-app-layout title="Kalender Booking">
    @php
        $kinds = [
            'booking' => 'bg-indigo-500 text-white',
            'stay' => 'bg-rose-500 text-white',
            'transit' => 'bg-violet-500 text-white',
        ];
    @endphp
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('bookings.calendar', ['start' => $start->subDays(14)->toDateString()]) }}" class="btn-secondary" aria-label="14 hari sebelumnya"><x-icon name="chevron-left" /></a>
        <a href="{{ route('bookings.calendar') }}" class="btn-secondary">Hari ini</a>
        <a href="{{ route('bookings.calendar', ['start' => $start->addDays(14)->toDateString()]) }}" class="btn-secondary" aria-label="14 hari berikutnya"><x-icon name="chevron-right" /></a>
        <form method="GET" class="flex items-center gap-2">
            <input type="date" name="start" value="{{ $start->toDateString() }}" class="form-input w-auto" aria-label="Mulai tanggal" onchange="this.form.submit()">
        </form>
        <div class="ml-auto flex flex-wrap gap-3 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-indigo-500"></span>Booking</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-rose-500"></span>Menginap</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-violet-500"></span>Transit</span>
        </div>
        <a href="{{ route('bookings.create') }}" class="btn-primary"><x-icon name="plus-circle" /> Booking Baru</a>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 min-w-[90px] border-b border-r border-slate-200 bg-slate-50 px-3 py-2 text-left font-semibold text-slate-500">Kamar</th>
                        @foreach ($days as $day)
                            <th @class(['min-w-[64px] border-b border-slate-200 px-1 py-2 text-center font-semibold',
                                        'bg-brand-50 text-brand-700' => $day->isToday(),
                                        'bg-slate-50 text-slate-500' => ! $day->isToday(),
                                        'text-rose-500' => $day->isWeekend() && ! $day->isToday()])>
                                <span class="block">{{ tanggal($day, 'D') }}</span>
                                <span class="block text-sm">{{ $day->day }}</span>
                                <span class="block font-normal">{{ tanggal($day, 'M') }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rooms as $room)
                        <tr>
                            <td class="sticky left-0 z-10 border-b border-r border-slate-200 bg-white px-3 py-2">
                                <span class="block text-sm font-bold text-slate-900">{{ $room->number }}</span>
                                <span class="block text-[10px] text-slate-400">{{ $room->roomType->name }}</span>
                            </td>
                            @foreach ($days as $day)
                                @php $cell = $cells[$room->id][$day->toDateString()] ?? null; @endphp
                                <td class="h-12 border-b border-slate-100 p-0.5 {{ $day->isToday() ? 'bg-brand-50/40' : '' }}">
                                    @if ($cell)
                                        <a href="{{ $cell['url'] }}" title="{{ $cell['title'] }}" class="flex h-full items-center rounded px-1.5 {{ $kinds[$cell['kind']] }}">
                                            <span class="truncate">{{ \Illuminate\Support\Str::limit($cell['label'], 10, '') }}</span>
                                        </a>
                                    @elseif (! $day->isPast() || $day->isToday())
                                        <a href="{{ route('bookings.create', ['check_in_date' => $day->toDateString(), 'check_out_date' => $day->copy()->addDay()->toDateString()]) }}"
                                           class="block h-full rounded hover:bg-brand-50" aria-label="Booking kamar {{ $room->number }} tanggal {{ tanggal($day) }}"></a>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p class="mt-3 text-xs text-slate-500">Klik sel kosong untuk membuat booking mulai tanggal tersebut.</p>
</x-app-layout>
