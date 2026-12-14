<x-app-layout title="Booking">
    @php $hs = \App\Models\HotelSetting::current(); @endphp
    @if (session('booking_invoice_id'))
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50 p-4">
            <p class="text-sm text-brand-800">Booking tersimpan. Invoice bisa dicetak sebagai bukti untuk tamu.</p>
            <a href="{{ route('bookings.invoice', session('booking_invoice_id')) }}" target="_blank" rel="noopener" class="btn-primary w-full sm:w-auto" data-booking-invoice-ready><x-icon name="document-text" /> Cetak invoice booking</a>
        </div>
    @endif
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
        <a href="{{ route('bookings.create') }}" class="btn-primary"><x-icon name="plus-circle" /> Booking Baru</a>
    </div>

    <div class="space-y-3">
        @forelse ($bookings as $booking)
            @php
                $pending = $booking->status === \App\Enums\BookingStatus::Pending;
                $canCheckin = $pending && ! $booking->check_in_date->isFuture() && $booking->check_out_date->isFuture();
                $activeStay = $booking->status === \App\Enums\BookingStatus::CheckedIn && $booking->stay?->status === \App\Enums\StayStatus::Aktif;
                $bill = $pending ? $billing->forBooking($booking) : ($activeStay ? $billing->forStay($booking->stay) : null);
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
                <div class="min-w-0 flex-1 text-sm">
                    <p class="font-medium text-slate-800">{{ tanggal($booking->check_in_date, 'D, j M') }} <span class="text-slate-500">{{ $hs->checkinHour() }}</span>
                        → {{ tanggal($booking->check_out_date, 'D, j M Y') }} <span class="text-slate-500">{{ $hs->checkoutHour() }}</span>
                        <span class="text-slate-500">({{ $booking->nights() }} malam)</span></p>
                    <p class="text-slate-500">Dibayar {{ rupiah($bill['paid'] ?? $booking->down_payment) }} · {{ $booking->guest->phone ?? 'tanpa no. HP' }}
                        @if ($booking->notes) · <span class="italic">{{ \Illuminate\Support\Str::limit($booking->notes, 50) }}</span>@endif</p>
                    @if ($bill)
                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                            <span class="text-slate-500">Total {{ rupiah($bill['total']) }}</span>
                            @if ($bill['discount_amount'] > 0)<span class="text-emerald-700">Diskon {{ rupiah($bill['discount_amount']) }}</span>@endif
                            <span class="font-semibold {{ $bill['due'] > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $bill['due'] > 0 ? 'Sisa '.rupiah($bill['due']) : 'Lunas' }}</span>
                        </div>
                    @endif
                    @if ($pending)
                        @php $editingSchedule = (int) old('schedule_booking_id') === $booking->id; @endphp
                        <details class="mt-3 rounded-xl border border-slate-200 p-3" @if ($editingSchedule) open @endif>
                            <summary class="min-h-touch cursor-pointer content-center font-semibold text-brand-700">Ubah tanggal</summary>
                            <form method="POST" action="{{ route('bookings.schedule', $booking) }}" class="mt-3 space-y-3" aria-label="Ubah tanggal {{ $booking->code }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="schedule_booking_id" value="{{ $booking->id }}">
                                <div class="grid min-w-0 gap-3 sm:grid-cols-2">
                                    <div class="min-w-0">
                                        <label for="booking-ci-{{ $booking->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Tanggal cekin</label>
                                        <input id="booking-ci-{{ $booking->id }}" name="check_in_date" type="date" value="{{ $editingSchedule ? old('check_in_date') : $booking->check_in_date->toDateString() }}" class="form-input min-w-0" required>
                                    </div>
                                    <div class="min-w-0">
                                        <label for="booking-co-{{ $booking->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Tanggal cekout</label>
                                        <input id="booking-co-{{ $booking->id }}" name="check_out_date" type="date" value="{{ $editingSchedule ? old('check_out_date') : $booking->check_out_date->toDateString() }}" class="form-input min-w-0" required>
                                    </div>
                                </div>
                                @if ($editingSchedule)
                                    <x-input-error :messages="$errors->bookingSchedule->all()" />
                                @endif
                                <p class="text-xs text-slate-500">Tanggal bisa diubah sesuai jadwal tamu. Ketersediaan kamar diperiksa saat disimpan.</p>
                                <button type="submit" class="btn-primary w-full">Simpan tanggal</button>
                            </form>
                        </details>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" rel="noopener" class="btn-sm bg-brand-50 text-brand-700 hover:bg-brand-100"><x-icon name="document-text" class="h-4 w-4" /> Cetak invoice</a>
                    <span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ $booking->status->badgeClasses() }}">{{ $booking->status->label() }}</span>
                    @if ($booking->check_in_date->isToday() && $pending)
                        <x-badge tone="amber">Datang hari ini</x-badge>
                    @endif
                    @if ($pending)
                        <a href="{{ route('bookings.payment', $booking) }}" class="btn-sm bg-emerald-50 text-emerald-700 hover:bg-emerald-100">{{ $bill['due'] > 0 ? 'Bayar sisa' : 'Pembayaran' }}</a>
                        <a href="{{ route('bookings.edit', $booking) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Ubah</a>
                        <x-confirm-form :action="route('bookings.cancel', $booking)" method="PATCH" :title="'Batalkan booking '.$booking->code.'?'"
                            :message="'Kamar '.$booking->room->number.' kembali tersedia.'.($booking->down_payment > 0 ? ' DP '.rupiah($booking->down_payment).' tetap tercatat sebagai pemasukan (hangus).' : '')"
                            confirm="Batalkan Booking">Batal</x-confirm-form>
                        @if ($canCheckin)
                            <a href="{{ route('bookings.checkin', $booking) }}" class="btn-sm bg-brand-500 text-white hover:bg-brand-600"><x-icon name="arrow-in" class="h-4 w-4" /> Cekin</a>
                        @endif
                    @elseif ($booking->status === \App\Enums\BookingStatus::CheckedIn && $booking->stay?->status === \App\Enums\StayStatus::Aktif)
                        <a href="{{ route('stays.payment', $booking->stay) }}" class="btn-sm bg-emerald-50 text-emerald-700 hover:bg-emerald-100">Pembayaran / Bayar sisa</a>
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
