<x-app-layout title="Booking">
    @php $hs = \App\Models\HotelSetting::current(); @endphp
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <x-search-bar :action="route('bookings.index')" placeholder="Cari kode, nama, atau no. HP tamu…" class="flex-1">
            <select name="status" class="form-input w-auto" aria-label="Status booking">
                @foreach (\App\Enums\BookingStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>
                @endforeach
                <option value="semua" @selected($status === null)>Semua status</option>
            </select>
            <input type="date" name="date" value="{{ request('date') }}" class="form-input w-auto" aria-label="Menginap pada tanggal">
        </x-search-bar>
        <a href="{{ route('bookings.calendar') }}" class="btn-secondary"><x-icon name="calendar-days" /> Kalender</a>
        <a href="{{ route('bookings.create', ['scheduled' => 1]) }}" class="btn-secondary">Booking terjadwal</a>
        <a href="{{ route('bookings.create') }}" class="btn-primary"><x-icon name="plus-circle" /> Reservasi Baru</a>
    </div>

    <div class="space-y-3">
        @forelse ($bookings as $booking)
            @php
                $pending = $booking->status === \App\Enums\BookingStatus::Pending;
                $canCheckin = $pending && ! $booking->check_in_date->isFuture() && $booking->check_out_date->isFuture();
            @endphp
            <div class="card flex flex-col gap-4 p-4 md:flex-row md:items-center">
                <div class="flex items-center gap-4 md:w-56">
                    <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl bg-indigo-50 text-indigo-700">
                        <span class="text-lg font-bold leading-none">{{ $booking->room->number }}</span>
                        <span class="text-[10px]">{{ $booking->room->roomType->name }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900">{{ $booking->guest->name }}</p>
                        <p class="font-mono text-xs text-slate-500">{{ $booking->code }}</p>
                    </div>
                </div>
                <div class="flex-1 text-sm">
                    <p class="font-medium text-slate-800">{{ tanggal($booking->check_in_date, 'D, j M') }} <span class="text-slate-500">{{ $hs->checkinHour() }}</span>
                        → {{ tanggal($booking->check_out_date, 'D, j M Y') }} <span class="text-slate-500">{{ $hs->checkoutHour() }}</span>
                        <span class="text-slate-500">({{ $booking->nights() }} malam)</span></p>
                    <p class="text-slate-500">DP {{ rupiah($booking->down_payment) }} · {{ $booking->guest->phone ?? 'tanpa no. HP' }}
                        @if ($booking->notes) · <span class="italic">{{ \Illuminate\Support\Str::limit($booking->notes, 50) }}</span>@endif</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ $booking->status->badgeClasses() }}">{{ $booking->status->label() }}</span>
                    @if ($booking->check_in_date->isToday() && $pending)
                        <x-badge tone="amber">Datang hari ini</x-badge>
                    @endif
                    @if ($pending)
                        <a href="{{ route('bookings.edit', $booking) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Ubah</a>
                        <x-confirm-form :action="route('bookings.cancel', $booking)" method="PATCH" :title="'Batalkan booking '.$booking->code.'?'"
                            :message="'Kamar '.$booking->room->number.' kembali tersedia.'.($booking->down_payment > 0 ? ' DP '.rupiah($booking->down_payment).' tetap tercatat sebagai pemasukan (hangus).' : '')"
                            confirm="Batalkan Booking">Batal</x-confirm-form>
                        @if ($canCheckin)
                            <a href="{{ route('bookings.checkin', $booking) }}" class="btn-sm bg-brand-500 text-white hover:bg-brand-600"><x-icon name="arrow-in" class="h-4 w-4" /> Cekin</a>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="card p-10 text-center">
                <x-icon name="calendar-days" class="mx-auto mb-3 h-12 w-12 text-slate-300" />
                <p class="font-semibold text-slate-700">Belum ada booking</p>
                <p class="text-sm text-slate-500">Booking yang cocok dengan filter akan tampil di sini.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $bookings->links() }}</div>
</x-app-layout>
