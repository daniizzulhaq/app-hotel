@props(['rooms', 'transit' => false])
<section class="card min-w-0 p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-bold text-slate-900">1. Pilih kamar tersedia</h2>
        <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700" x-text="selectedRooms.length + ' dipilih'"></span>
    </div>
    <p class="mb-4 mt-1 text-sm text-slate-500">Bisa pilih lebih dari satu kamar untuk satu tamu dan invoice.</p>
    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
        @foreach ($rooms as $room)
            <label class="min-w-0 cursor-pointer">
                <input type="checkbox" name="room_ids[]" value="{{ $room['id'] }}" x-model="roomIds" class="peer sr-only">
                <span class="relative flex h-full flex-col rounded-2xl border-2 border-slate-200 bg-white p-3 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                    <span class="absolute right-2 top-2 text-brand-600" x-show="roomIds.includes('{{ $room['id'] }}')" x-cloak><x-icon name="check-circle" class="h-5 w-5" /></span>
                    <span class="pr-5 text-xl font-bold text-slate-900">{{ $room['number'] }}</span>
                    <span class="mt-1 break-words text-xs text-slate-500">{{ $room['type'] }} · Lt {{ $room['floor'] }} · {{ $room['capacity'] }} org</span>
                    <span class="mt-3 text-sm font-bold tabular-nums text-brand-700">{{ rupiah($transit ? $room['transit_price_per_hour'] : $room['price_per_night']) }}<span class="text-xs font-normal text-slate-500">/{{ $transit ? 'jam' : 'malam' }}</span></span>
                </span>
            </label>
        @endforeach
    </div>
    <x-input-error :messages="\Illuminate\Support\Arr::flatten(array_merge($errors->get('room_id'), $errors->get('room_ids'), $errors->get('room_ids.*')))" />
</section>
