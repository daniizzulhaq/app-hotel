<x-app-layout title="Cekin Full Day">
    <x-checkin-navigation />
    @if ($rooms->isEmpty())
        <div class="card mx-auto max-w-lg p-10 text-center">
            <x-icon name="key" class="mx-auto mb-3 h-12 w-12 text-slate-300" />
            <p class="font-semibold text-slate-700">Tidak ada kamar tersedia</p>
            <p class="text-sm text-slate-500">Semua kamar sedang terisi, dipesan, dibersihkan, atau perbaikan.</p>
            <a href="{{ route('board.index') }}" class="btn-secondary mt-5">Lihat status kamar</a>
        </div>
    @else
        <form method="POST" action="{{ route('checkins.store') }}"
              x-data="{
                  rooms: @js($rooms),
                  roomIds: @js(array_map('strval', old('room_ids', $selectedRoom ? [$selectedRoom] : []))),
                  nights: {{ (int) old('nights', 1) }},
                  pay: '{{ old('payment_amount', '') }}',
                  taxPercent: {{ $taxPercent }},
                  servicePercent: {{ $servicePercent }},
                  get selectedRooms() { return this.rooms.filter(r => this.roomIds.includes(String(r.id))) },
                  get roomPrice() { return this.selectedRooms.reduce((sum, r) => sum + r.price_per_night * this.safeNights, 0) },
                  get tax() { return this.selectedRooms.reduce((sum, r) => sum + Math.round(r.price_per_night * this.safeNights * this.taxPercent / 100), 0) },
                  get service() { return this.selectedRooms.reduce((sum, r) => sum + Math.round(r.price_per_night * this.safeNights * this.servicePercent / 100), 0) },
                  get total() { return this.roomPrice + this.tax + this.service },
                  get payAmount() { return Math.max(0, Number(this.pay) || 0) },
                  today: '{{ $today }}',
                  nowTime: '{{ $nowTime }}',
                  checkinTime: '{{ $checkinTime }}',
                  checkinAt: '{{ old('checkin_time', $nowTime) }}',
                  defaultCheckout: '{{ $checkoutTime }}',
                  checkoutTime: '{{ old('checkout_time', $checkoutTime) }}',
                  dateFrom(offset) { const [y, m, d] = this.today.split('-').map(Number); return new Date(y, m - 1, d + offset) },
                  iso(date) { return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0') },
                  fmt(date) { return date.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) },
                  get safeNights() { return Math.min(60, Math.max(1, Number(this.nights) || 1)) },
                  get checkoutIso() { return this.iso(this.dateFrom(this.safeNights)) },
                  set checkoutIso(value) {
                      if (!value) return;
                      const [y, m, d] = value.split('-').map(Number);
                      const diff = Math.round((new Date(y, m - 1, d) - this.dateFrom(0)) / 86400000);
                      this.nights = Math.min(60, Math.max(1, diff));
                  },
                  get checkinLabel() { return this.fmt(this.dateFrom(0)) },
                  get checkoutLabel() { return this.fmt(this.dateFrom(this.safeNights)) },
                  get stayHours() {
                      const [nh, nm] = (this.checkinAt || this.nowTime).split(':').map(Number), [ch, cm] = (this.checkoutTime || this.defaultCheckout).split(':').map(Number);
                      return Math.round((this.safeNights * 1440 + ch * 60 + cm - nh * 60 - nm) / 60);
                  },
                  get early() { return this.checkinAt < this.checkinTime },
                  get futureCheckin() { return this.checkinAt > this.nowTime },
                  get customCheckout() { return this.checkoutTime !== this.defaultCheckout },
              }"
              class="grid gap-6 lg:grid-cols-5">
            @csrf

            <div class="min-w-0 space-y-4 lg:col-span-3">
                {{-- 1. Pilih kamar --}}
                <x-checkin-rooms :rooms="$rooms" />

                {{-- 2. Tamu & durasi --}}
                <section class="card min-w-0 space-y-4 p-4 sm:p-5">
                    <h2 class="text-base font-bold text-slate-900">2. Tamu & lama menginap</h2>
                    <x-guest-picker :selected="$selectedGuest" />

                    <x-house-rules />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="nights" value="Jumlah malam" />
                            <div class="flex items-center gap-2">
                                <button type="button" class="btn-secondary w-12 px-0 text-lg" @click="nights = Math.max(1, safeNights - 1)" aria-label="Kurangi">−</button>
                                <input id="nights" type="number" name="nights" min="1" max="60" x-model.number="nights" class="form-input w-20 text-center text-lg font-bold" required>
                                <button type="button" class="btn-secondary w-12 px-0 text-lg" @click="nights = Math.min(60, safeNights + 1)" aria-label="Tambah">+</button>
                            </div>
                        </div>
                        <div>
                            <x-input-label for="checkout_date" value="atau pilih tanggal cekout" />
                            <input id="checkout_date" type="date" x-model="checkoutIso" :min="iso(dateFrom(1))" :max="iso(dateFrom(60))" class="form-input">
                        </div>
                    </div>
                    <x-input-error :messages="$errors->get('nights')" />

                    {{-- Jadwal jelas: masuk kapan, keluar paling lambat kapan --}}
                    <div class="overflow-hidden rounded-2xl border border-slate-200">
                        <div class="grid divide-y divide-slate-200 min-[380px]:grid-cols-2 min-[380px]:divide-x min-[380px]:divide-y-0">
                            <div class="p-3">
                                <label for="checkin_time" class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">Jam masuk</label>
                                <p class="text-sm font-semibold text-slate-900" x-text="checkinLabel"></p>
                                <input id="checkin_time" type="time" name="checkin_time" x-model="checkinAt" :max="nowTime" required
                                       class="form-input mt-1 text-xl font-bold tabular-nums">
                                <button type="button" x-show="checkinAt !== nowTime" x-cloak class="mt-1 text-xs font-semibold text-brand-600" @click="checkinAt = nowTime">Pakai jam sekarang (<span x-text="nowTime"></span>)</button>
                            </div>
                            <div class="bg-amber-50/60 p-3">
                                <label for="checkout_time" class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Cekout paling lambat</label>
                                <p class="text-sm font-semibold text-slate-900" x-text="checkoutLabel"></p>
                                <input id="checkout_time" type="time" name="checkout_time" x-model="checkoutTime" required
                                       class="form-input mt-1 text-xl font-bold tabular-nums">
                                <button type="button" x-show="customCheckout" x-cloak class="mt-1 text-xs font-semibold text-brand-600" @click="checkoutTime = defaultCheckout">Kembalikan ke jam standar (<span x-text="defaultCheckout"></span>)</button>
                            </div>
                        </div>
                        <p class="border-t border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                            <strong x-text="safeNights + ' malam'"></strong> · tamu bisa di kamar ± <strong x-text="stayHours + ' jam'"></strong>.
                            Lewat jam <span x-text="checkoutTime"></span> dihitung telat cekout.
                            Jam terisi otomatis dari Pengaturan, boleh diubah bila ada kesepakatan dengan tamu.
                        </p>
                    </div>

                    <x-input-error :messages="$errors->get('checkin_time')" />
                    <x-input-error :messages="$errors->get('checkout_time')" />
                    <p x-show="futureCheckin" x-cloak class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">Jam masuk tidak boleh lebih dari jam sekarang (<span x-text="nowTime"></span>).</p>
                    <p x-show="early && !futureCheckin" x-cloak class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                        <strong>Cekin lebih awal.</strong> Jam masuk <span x-text="checkinAt"></span>, sebelum jam cekin standar
                        <span x-text="checkinTime"></span>.
                    </p>
                    <p x-show="customCheckout" x-cloak class="rounded-xl bg-sky-50 p-3 text-sm text-sky-800">
                        <strong>Jam cekout khusus:</strong> <span x-text="checkoutTime"></span> (standar <span x-text="defaultCheckout"></span>).
                        Denda telat dihitung mulai lewat jam <span x-text="checkoutTime"></span>.
                    </p>
                </section>
            </div>

            {{-- 3. Ringkasan & pembayaran --}}
            <aside class="min-w-0 lg:col-span-2">
                <section class="card min-w-0 space-y-4 p-4 sm:p-5 lg:sticky lg:top-24">
                    <h2 class="text-base font-bold text-slate-900">3. Rincian & pembayaran</h2>

                    <div x-show="!selectedRooms.length" class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500">Pilih kamar untuk melihat rincian.</div>

                    <dl x-show="selectedRooms.length" x-cloak class="space-y-2 text-sm">
                        <div class="rounded-xl bg-slate-50 p-3 text-xs">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Masuk</dt><dd class="font-semibold">Hari ini, <span x-text="checkinAt"></span></dd></div>
                            <div class="mt-1 flex justify-between"><dt class="text-slate-500">Cekout maks.</dt><dd class="text-right font-semibold"><span x-text="checkoutLabel"></span>, <span x-text="checkoutTime"></span></dd></div>
                        </div>
                        <template x-for="selected in selectedRooms" :key="selected.id">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500">Kamar <span x-text="selected.number"></span><span class="block text-xs" x-text="safeNights + ' malam × ' + rupiah(selected.price_per_night)"></span></dt>
                                <dd class="shrink-0 font-semibold tabular-nums" x-text="rupiah(selected.price_per_night * safeNights)"></dd>
                            </div>
                        </template>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Pajak ({{ (float) $taxPercent }}%)</dt><dd class="tabular-nums" x-text="rupiah(tax)"></dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Service ({{ (float) $servicePercent }}%)</dt><dd class="tabular-nums" x-text="rupiah(service)"></dd></div>
                        <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><dt class="font-bold">Total estimasi</dt><dd class="font-bold tabular-nums text-brand-700" x-text="rupiah(total)"></dd></div>
                        <p class="text-xs text-slate-400">Layanan tamu & denda telat ditagihkan saat cekout.</p>
                    </dl>

                    <div>
                        <div class="flex items-end justify-between gap-2">
                            <x-input-label for="payment_amount" value="DP / Bayar sekarang" />
                            <button type="button" class="mb-1.5 text-xs font-semibold text-brand-600" @click="pay = total" x-show="selectedRooms.length">Bayar lunas</button>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-medium text-slate-500">Rp</span>
                            <input id="payment_amount" type="number" name="payment_amount" min="0" step="1000" inputmode="numeric" x-model="pay" class="form-input pl-11" placeholder="0">
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">Sisa saat cekout: <span class="font-semibold" x-text="rupiah(Math.max(0, total - payAmount))"></span></p>
                        <p x-show="payAmount > total && selectedRooms.length" x-cloak class="mt-1 text-sm text-rose-600">DP melebihi total tagihan.</p>
                        <x-input-error :messages="$errors->get('payment_amount')" />
                    </div>

                    <x-payment-fields :methods="$methods" amount="payAmount" />

                    <button type="submit" class="btn-primary w-full text-base" :disabled="!selectedRooms.length || payAmount > total || futureCheckin">
                        <x-icon name="arrow-in" /> Proses Cekin
                    </button>
                </section>
            </aside>
        </form>
    @endif
</x-app-layout>
