<x-app-layout :title="'Cekin Booking '.$booking->code">
    <form method="POST" action="{{ route('bookings.checkin.store', $booking) }}" class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-2"
          x-data="{ pay: '{{ old('payment_amount', '') }}', get payAmount() { return Math.max(0, Number(this.pay) || 0) } }">
        @csrf
        <section class="card p-5">
            <h2 class="text-lg font-bold text-slate-900">{{ $booking->guest->name }}</h2>
            <p class="text-sm text-slate-500">{{ $booking->guest->phone ?? 'Tanpa no. HP' }}</p>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Kamar</dt><dd class="font-semibold">{{ $booking->room->number }} · {{ $booking->room->roomType->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Booking</dt><dd>{{ tanggal($booking->check_in_date, 'j M') }} – {{ tanggal($booking->check_out_date, 'j M Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Menginap</dt><dd class="font-semibold">{{ $nights }} malam</dd></div>
            </dl>
            @php $hs = \App\Models\HotelSetting::current(); $nowTime = now()->format('H:i'); @endphp
            <div class="mt-4 grid grid-cols-2 overflow-hidden rounded-2xl border border-slate-200 text-sm"
                 x-data="{ nowTime: '{{ $nowTime }}', checkinAt: '{{ old('checkin_time', $nowTime) }}', defaultCheckout: '{{ $hs->checkoutHour() }}', checkoutTime: '{{ old('checkout_time', $planned->format('H:i')) }}' }">
                <div class="p-3">
                    <label for="checkin_time" class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">Jam masuk</label>
                    <p class="font-semibold">{{ tanggal(now(), 'l, j F Y') }}</p>
                    <input id="checkin_time" type="time" name="checkin_time" x-model="checkinAt" :max="nowTime" required class="form-input mt-1 text-lg font-bold">
                    <button type="button" x-show="checkinAt !== nowTime" x-cloak class="mt-1 text-xs font-semibold text-brand-600" @click="checkinAt = nowTime">Pakai jam sekarang</button>
                </div>
                <div class="border-l border-slate-200 bg-amber-50/60 p-3">
                    <label for="checkout_time" class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Cekout paling lambat</label>
                    <p class="font-semibold">{{ tanggal($planned, 'l, j F Y') }}</p>
                    <input id="checkout_time" type="time" name="checkout_time" x-model="checkoutTime" required class="form-input mt-1 text-lg font-bold">
                    <button type="button" x-show="checkoutTime !== defaultCheckout" x-cloak class="mt-1 text-xs font-semibold text-brand-600" @click="checkoutTime = defaultCheckout">Jam standar ({{ $hs->checkoutHour() }})</button>
                </div>
                <p class="col-span-2 border-t border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">Jam terisi otomatis dari Pengaturan, boleh diubah bila ada kesepakatan dengan tamu.</p>
            </div>
            <x-input-error :messages="$errors->get('checkin_time')" />
            <x-input-error :messages="$errors->get('checkout_time')" />
            <x-house-rules class="mt-3" />
            <dl class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">
                <div class="flex justify-between"><dt>Kamar {{ $nights }} malam</dt><dd class="tabular-nums">{{ rupiah($estimate['room_price']) }}</dd></div>
                <div class="flex justify-between"><dt>Pajak</dt><dd class="tabular-nums">{{ rupiah($estimate['tax']) }}</dd></div>
                <div class="flex justify-between"><dt>Service</dt><dd class="tabular-nums">{{ rupiah($estimate['service_charge']) }}</dd></div>
                <div class="flex justify-between text-base font-bold"><dt>Total estimasi</dt><dd class="tabular-nums">{{ rupiah($estimate['total']) }}</dd></div>
                <div class="flex justify-between text-emerald-700"><dt>DP booking (terbawa)</dt><dd class="tabular-nums">− {{ rupiah($booking->down_payment) }}</dd></div>
                <div class="flex justify-between font-semibold"><dt>Sisa</dt><dd class="tabular-nums">{{ rupiah(max(0, $estimate['total'] - $booking->down_payment)) }}</dd></div>
            </dl>
        </section>

        <section class="card space-y-4 p-5">
            <div>
                <div class="flex items-end justify-between">
                    <x-input-label for="payment_amount" value="Tambahan bayar sekarang (opsional)" />
                    <button type="button" class="mb-1.5 text-xs font-semibold text-brand-600" @click="pay = {{ max(0, $estimate['total'] - $booking->down_payment) }}">Lunasi</button>
                </div>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-medium text-slate-500">Rp</span>
                    <input id="payment_amount" type="number" name="payment_amount" min="0" step="1000" x-model="pay" class="form-input pl-11" placeholder="0">
                </div>
                <x-input-error :messages="$errors->get('payment_amount')" />
            </div>
            <x-payment-fields :methods="$methods" amount="payAmount" />
            <button type="submit" class="btn-primary w-full text-base"><x-icon name="arrow-in" /> Proses Cekin</button>
            <a href="{{ route('bookings.index') }}" class="btn-secondary w-full">Batal</a>
        </section>
    </form>
</x-app-layout>
