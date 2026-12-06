<x-app-layout :title="'Cekin Booking '.$booking->code">
    <form method="POST" action="{{ route('bookings.checkin.store', $booking) }}" class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-2"
          x-data="{
              pay: @js(old('payment_amount', '')), nowTime: @js(now()->format('H:i')), checkinAt: @js(old('checkin_time', now()->format('H:i'))),
              defaultCheckout: '12:00', checkoutTime: @js(old('checkout_time', '12:00')),
              roomPrice: {{ $estimate['room_price'] }}, extensionRate: {{ \App\Models\HotelSetting::current()->late_fee_per_hour }},
              customExtensionFee: @js(old('checkout_extension_fee', '')),
              get extensionHours() { const [h, m] = (this.checkoutTime || '12:00').split(':').map(Number); return Math.max(0, Math.ceil((h * 60 + m - 720) / 60)) },
              get hasCustomExtensionFee() { return this.customExtensionFee !== '' && this.customExtensionFee !== null },
              get extensionFee() { return this.extensionHours > 0 ? (this.hasCustomExtensionFee ? Number(this.customExtensionFee) || 0 : this.extensionHours * this.extensionRate) : 0 },
              get total() { return this.roomPrice + this.extensionFee },
              get remaining() { return Math.max(0, this.total - {{ $booking->down_payment }}) },
              get payAmount() { return Math.max(0, Number(this.pay) || 0) }
          }">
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
            <div class="mt-4 grid grid-cols-2 overflow-hidden rounded-2xl border border-slate-200 text-sm">
                <div class="p-3">
                    <label for="checkin_time" class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">Jam masuk</label>
                    <p class="font-semibold">{{ tanggal(now(), 'l, j F Y') }}</p>
                    <input id="checkin_time" type="time" name="checkin_time" x-model="checkinAt" :max="nowTime" required class="form-input mt-1 text-lg font-bold">
                    <button type="button" x-show="checkinAt !== nowTime" x-cloak class="mt-1 text-xs font-semibold text-brand-600" @click="checkinAt = nowTime">Pakai jam sekarang</button>
                </div>
                <div class="border-l border-slate-200 bg-amber-50/60 p-3">
                    <label for="checkout_time" class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Cekout paling lambat</label>
                    <p class="font-semibold">{{ tanggal($planned, 'l, j F Y') }}</p>
                    <input id="checkout_time" type="time" name="checkout_time" x-model="checkoutTime" min="12:00" required aria-describedby="checkout-time-hint" class="form-input mt-1 text-lg font-bold">
                    <div id="checkout-time-hint" class="mt-2 space-y-1 text-xs" aria-live="polite">
                        <p class="font-semibold text-brand-700" x-text="jamDenganPeriode(checkoutTime)"></p>
                        <p class="text-slate-500">Format 24 jam. Pukul 6 sore = <strong>18.00</strong>.</p>
                    </div>
                    <button type="button" x-show="checkoutTime !== defaultCheckout" x-cloak class="mt-1 text-xs font-semibold text-brand-600" @click="checkoutTime = defaultCheckout">Jam standar ({{ $hs->checkoutHour() }})</button>
                </div>
                <p class="col-span-2 border-t border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">Cekout standar 12.00. Perpanjangan {{ rupiah($hs->late_fee_per_hour) }}/jam/kamar, dibulatkan ke atas.</p>
            </div>
            <div x-show="extensionHours > 0" x-cloak class="mt-3">
                <x-field label="Biaya undur cekout per kamar (opsional)" name="checkout_extension_fee" type="number" min="0" step="1" x-model="customExtensionFee" x-bind:disabled="extensionHours === 0" placeholder="Isi biaya, 0 untuk gratis" hint="Jika kosong, memakai tarif per jam. Isi sendiri sesuai kesepakatan dengan tamu." />
            </div>
            <x-input-error :messages="$errors->get('checkin_time')" />
            <x-input-error :messages="$errors->get('checkout_time')" />
            <dl class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">
                <div class="flex justify-between"><dt>Kamar {{ $nights }} malam</dt><dd class="tabular-nums">{{ rupiah($estimate['room_price']) }}</dd></div>
                <div x-show="extensionHours > 0" x-cloak class="flex justify-between"><dt>Perpanjangan cekout <span x-text="extensionHours"></span> jam</dt><dd class="tabular-nums" x-text="rupiah(extensionFee)"></dd></div>
                <div class="flex justify-between text-base font-bold"><dt>Total estimasi</dt><dd class="tabular-nums" x-text="rupiah(total)"></dd></div>
                <div class="flex justify-between text-emerald-700"><dt>DP booking (terbawa)</dt><dd class="tabular-nums">− {{ rupiah($booking->down_payment) }}</dd></div>
                <div class="flex justify-between font-semibold"><dt>Sisa</dt><dd class="tabular-nums" x-text="rupiah(remaining)"></dd></div>
            </dl>
        </section>

        <section class="card space-y-4 p-5">
            <div>
                <div class="flex items-end justify-between">
                    <x-input-label for="payment_amount" value="Tambahan bayar sekarang (opsional)" />
                    <button type="button" class="mb-1.5 text-xs font-semibold text-brand-600" @click="pay = remaining">Lunasi</button>
                </div>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-medium text-slate-500">Rp</span>
                    <input id="payment_amount" type="number" name="payment_amount" min="0" step="1" x-model="pay" class="form-input pl-11" placeholder="0">
                </div>
                <x-input-error :messages="$errors->get('payment_amount')" />
            </div>
            <x-payment-fields :methods="$methods" amount="payAmount" :step="1" />
            <p x-show="extensionHours > 0 && extensionRate <= 0 && !hasCustomExtensionFee" x-cloak class="text-sm text-rose-600">Isi biaya undur cekout, atau 0 jika gratis.</p>
            <button type="submit" class="btn-primary w-full text-base" :disabled="(extensionHours > 0 && extensionRate <= 0 && !hasCustomExtensionFee) || payAmount > remaining"><x-icon name="arrow-in" /> Proses Cekin</button>
            <a href="{{ route('bookings.index') }}" class="btn-secondary w-full">Batal</a>
        </section>
    </form>
</x-app-layout>
