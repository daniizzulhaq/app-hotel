<x-app-layout :title="'Ubah Booking '.$booking->code">
    <a href="{{ route('bookings.index') }}" class="mb-4 inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700">
        <x-icon name="chevron-left" class="h-4 w-4" /> Daftar booking
    </a>

    @if ($booking->status !== \App\Enums\BookingStatus::Pending)
        <div class="mb-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Booking ini berstatus <strong>{{ $booking->status->label() }}</strong> dan tidak bisa diubah.</div>
    @endif

    <form method="POST" action="{{ route('bookings.update', $booking) }}" class="grid gap-6 lg:grid-cols-5">
        @csrf
        @method('PUT')

        <section class="card space-y-4 p-5 lg:col-span-3">
            <div id="jadwal" class="grid gap-4 sm:grid-cols-2">
                <x-field label="Tanggal cekin" name="check_in_date" type="date" :value="$booking->check_in_date->toDateString()" required />
                <x-field label="Tanggal cekout" name="check_out_date" type="date" :value="$booking->check_out_date->toDateString()" required />
            </div>
            <p class="text-xs text-slate-500">Tanggal cekin dan cekout bisa diubah manual sesuai jadwal tamu.</p>
            <div>
                <x-input-label value="Kamar" />
                <p class="mb-2 text-xs text-slate-500">Daftar kamar dihitung dari tanggal booking saat ini. Bila tanggal diubah, sistem akan memeriksa bentrok saat disimpan.</p>
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                    @foreach ($rooms as $room)
                        <label class="cursor-pointer">
                            <input type="radio" name="room_id" value="{{ $room->id }}" @checked((int) old('room_id', $booking->room_id) === $room->id) class="peer sr-only">
                            <span class="flex flex-col rounded-xl border-2 border-slate-200 p-2 text-center peer-checked:border-brand-500 peer-checked:bg-brand-50">
                                <span class="font-bold">{{ $room->number }}</span>
                                <span class="text-[11px] text-slate-500">{{ $room->roomType->name }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('room_id')" />
            </div>
            <x-field-textarea label="Catatan" name="notes" :value="$booking->notes" rows="2" maxlength="500" />
        </section>

        <aside class="space-y-4 lg:col-span-2">
            <section class="card space-y-4 p-5">
                <x-guest-picker :selected="$selectedGuest" />
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Sudah dibayar (DP + cicilan)</dt><dd class="font-semibold tabular-nums">{{ rupiah($booking->down_payment) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Dibuat oleh</dt><dd>{{ $booking->creator->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Dibuat</dt><dd>{{ tanggal_jam($booking->created_at) }}</dd></div>
                </dl>
                <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" rel="noopener" class="btn-secondary w-full"><x-icon name="document-text" /> Cetak invoice booking</a>
                @if ($booking->status === \App\Enums\BookingStatus::Pending)
                    <button type="submit" class="btn-primary w-full">Simpan Perubahan</button>
                    <a href="{{ route('bookings.payment', $booking) }}" class="btn-secondary w-full">Pembayaran / Bayar sisa</a>
                @endif
            </section>
        </aside>
    </form>
</x-app-layout>
