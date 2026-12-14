<x-app-layout :title="'Cekin Booking '.$booking->code">
    <form method="POST" action="{{ route('bookings.checkin.store', $booking) }}" class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-2"
          x-data="{
              settleBalance: @js((string) old('settle_balance', '1')), nowTime: @js(now()->format('H:i')), checkinAt: @js(old('checkin_time', now()->format('H:i'))),
              defaultCheckout: '12:00', checkoutTime: @js(old('checkout_time', '12:00')),
              roomPrice: {{ $estimate['room_price'] }}, extensionRate: {{ \App\Models\HotelSetting::current()->late_fee_per_hour }},
              customExtensionFee: @js(old('checkout_extension_fee', '')),
              get extensionHours() { const [h, m] = (this.checkoutTime || '12:00').split(':').map(Number); return Math.max(0, Math.ceil((h * 60 + m - 720) / 60)) },
              get hasCustomExtensionFee() { return this.customExtensionFee !== '' && this.customExtensionFee !== null },
              get extensionFee() { return this.extensionHours > 0 ? (this.hasCustomExtensionFee ? Number(this.customExtensionFee) || 0 : this.extensionHours * this.extensionRate) : 0 },
              get total() { return Math.max(0, this.roomPrice + this.extensionFee - {{ $booking->discount_amount }}) },
              get remaining() { return Math.max(0, this.total - {{ $booking->down_payment }}) },
              get payAmount() { return this.settleBalance === '1' ? this.remaining : 0 }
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
                @if ($booking->discount_amount > 0)
                    <div class="flex justify-between text-emerald-700"><dt>Diskon booking</dt><dd class="tabular-nums">− {{ rupiah($booking->discount_amount) }}</dd></div>
                @endif
                <div class="flex justify-between text-base font-bold"><dt>Total estimasi</dt><dd class="tabular-nums" x-text="rupiah(total)"></dd></div>
                <div class="flex justify-between text-emerald-700"><dt>DP booking (terbawa)</dt><dd class="tabular-nums">− {{ rupiah($booking->down_payment) }}</dd></div>
                <div class="flex justify-between font-semibold"><dt>Sisa</dt><dd class="tabular-nums" x-text="rupiah(remaining)"></dd></div>
            </dl>
        </section>

        <section class="card space-y-4 p-5">
            <fieldset class="space-y-3" x-show="remaining > 0">
                <legend class="mb-2 font-bold text-slate-900">Pelunasan sisa booking</legend>
                <label class="flex min-h-touch cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3">
                    <input type="radio" name="settle_balance" value="1" x-model="settleBalance" class="text-brand-600 focus:ring-brand-500">
                    <span class="text-sm font-semibold">Lunasi saat cekin</span>
                </label>
                <label class="flex min-h-touch cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3">
                    <input type="radio" name="settle_balance" value="0" x-model="settleBalance" class="text-brand-600 focus:ring-brand-500">
                    <span class="text-sm font-semibold">Bayar nanti sebelum cekout</span>
                </label>
                <x-input-error :messages="$errors->get('settle_balance')" />
            </fieldset>
            <div class="flex justify-between gap-3 rounded-xl bg-brand-50 p-3 text-sm font-bold text-brand-700" aria-live="polite">
                <span>Dibayar saat cekin</span><span class="tabular-nums" x-text="rupiah(payAmount)"></span>
            </div>
            <input type="hidden" name="payment_method" value="tunai" :disabled="payAmount > 0">
            <fieldset x-show="payAmount > 0" :disabled="payAmount === 0" x-cloak>
                <x-payment-fields :methods="$methods" amount="payAmount" :step="1" />
            </fieldset>
            <p x-show="remaining > 0 && settleBalance === '0'" x-cloak class="text-sm text-slate-500">DP tetap tercatat. Sisa tagihan bisa dilunasi melalui tombol Bayar sisa pada daftar tamu cekin sebelum cekout.</p>
            <p x-show="extensionHours > 0 && extensionRate <= 0 && !hasCustomExtensionFee" x-cloak class="text-sm text-rose-600">Isi biaya undur cekout, atau 0 jika gratis.</p>
            <button type="submit" class="btn-primary w-full text-base" :disabled="extensionHours > 0 && extensionRate <= 0 && !hasCustomExtensionFee"><x-icon name="arrow-in" /> Proses Cekin</button>
            <a href="{{ route('bookings.index') }}" class="btn-secondary w-full">Batal</a>
        </section>
    </form>
</x-app-layout>
