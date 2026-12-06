<x-app-layout title="Cekin Full Day">
    <div class="mx-auto max-w-xl">
        <a href="{{ route('checkins.create', array_filter(['guest' => $guest->id, 'room' => $selectedRoom])) }}" class="mb-4 inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500">
            <x-icon name="chevron-left" class="h-4 w-4" /> Ubah data tamu
        </a>

        @if ($rooms->isEmpty())
            <section class="card space-y-3 p-6 text-center">
                <x-icon name="key" class="mx-auto h-10 w-10 text-slate-300" />
                <h2 class="font-bold text-slate-800">Tidak ada kamar tersedia</h2>
                <p class="text-sm text-slate-500">Data {{ $guest->name }} tetap tersimpan di Buku Tamu.</p>
                <a href="{{ route('board.index') }}" class="btn-secondary">Lihat status kamar</a>
            </section>
        @else
            @php
                $options = [
                    'rooms' => $rooms,
                    'roomIds' => array_map('strval', old('room_ids', old('room_id', $selectedRoom) ? [old('room_id', $selectedRoom)] : [])),
                    'services' => $services,
                    'serviceItems' => array_values(old('services', [])),
                    'nights' => (int) old('nights', 1),
                    'pay' => old('payment_amount', ''),
                    'taxPercent' => (float) $taxPercent,
                    'servicePercent' => (float) $servicePercent,
                    'today' => $today,
                    'nowTime' => $nowTime,
                    'checkinAt' => old('checkin_time', $nowTime),
                    'checkoutTime' => old('checkout_time', $checkoutTime),
                    'paymentStep' => $errors->hasAny(['payment_amount', 'payment_method', 'received']),
                ];
            @endphp
            <form method="POST" action="{{ route('checkins.store') }}" x-data="fullDayCheckin(@js($options))" @submit="submit($event)" class="space-y-4">
                @csrf
                <input type="hidden" name="guest_id" value="{{ $guest->id }}">
                <x-input-error :messages="$errors->get('guest_id')" />

                <div class="flex items-center justify-between gap-3 px-1">
                    <p class="text-xs font-semibold uppercase tracking-wide text-brand-700" x-text="'Langkah ' + step + ' dari 3'"></p>
                    <p class="truncate text-sm text-slate-500">{{ $guest->name }} · {{ $guest->guest_count }} tamu</p>
                </div>

                <div x-show="step === 2" class="space-y-4">
                    <section class="rounded-2xl bg-brand-500 p-5 text-white">
                        <h2 class="text-lg font-bold">Kamar</h2>
                        <div class="my-4 space-y-2" x-show="selectedRooms.length" x-cloak>
                            <template x-for="room in selectedRooms" :key="room.id">
                                <div class="flex items-center justify-between gap-3 rounded-xl bg-white/15 p-3">
                                    <div class="min-w-0">
                                        <p class="font-bold">Kamar <span x-text="room.number"></span></p>
                                        <p class="text-xs text-white/80" x-text="room.type + ' · ' + room.capacity + ' orang'"></p>
                                    </div>
                                    <p class="shrink-0 text-sm font-semibold" x-text="rupiah(room.price_per_night) + '/malam'"></p>
                                </div>
                            </template>
                        </div>
                        <div class="mt-4 text-center">
                            <button type="button" @click="$refs.roomDialog.showModal()" class="btn min-w-36 rounded-full border-2 border-white/80 text-white hover:bg-white/10">
                                <span x-text="selectedRooms.length ? 'Ubah kamar' : '- Pilih -'"></span>
                            </button>
                        </div>
                        <x-input-error :messages="\Illuminate\Support\Arr::flatten(array_merge($errors->get('room_id'), $errors->get('room_ids'), $errors->get('room_ids.*')))" />
                    </section>

                    <fieldset x-show="selectedRooms.length" x-cloak class="min-w-0 space-y-4 border-0 p-0">
                        <legend class="sr-only">Durasi dan layanan tambahan</legend>
                        <section class="space-y-4 rounded-2xl bg-brand-500 p-4 text-white sm:p-5">
                            <div class="flex items-center justify-between gap-3">
                                <label for="nights" class="font-semibold">Jumlah malam</label>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="nights = Math.max(1, safeNights - 1)" :disabled="safeNights <= 1" class="btn w-11 px-0 text-xl text-white hover:bg-white/10" aria-label="Kurangi malam">−</button>
                                    <input id="nights" name="nights" type="number" min="1" max="60" required x-model.number="nights" class="min-h-touch w-16 rounded-xl border-white/30 bg-white/10 p-2 text-center text-lg font-bold text-white focus:border-white focus:ring-white">
                                    <button type="button" @click="nights = Math.min(60, safeNights + 1)" :disabled="safeNights >= 60" class="btn w-11 px-0 text-xl text-white hover:bg-white/10" aria-label="Tambah malam">+</button>
                                </div>
                            </div>
                            <x-input-error :messages="$errors->get('nights')" />
                            <div class="grid min-w-0 grid-cols-2 gap-3">
                                <div class="min-w-0 rounded-xl bg-white p-3 text-slate-800">
                                    <label for="checkin_time" class="text-sm font-semibold text-brand-600">Tanggal Cekin</label>
                                    <p class="mt-2 text-sm font-semibold">{{ tanggal(today(), 'd-m-Y') }}</p>
                                    <input id="checkin_time" type="time" name="checkin_time" x-model="checkinAt" :max="nowTime" required class="mt-1 block min-h-touch w-full min-w-0 rounded-lg border-slate-200 px-1 text-sm font-semibold focus:border-brand-500 focus:ring-brand-500">
                                </div>
                                <div class="min-w-0 rounded-xl bg-white p-3 text-slate-800">
                                    <label for="checkout_date" class="text-sm font-semibold text-brand-600">Tanggal Cekout</label>
                                    <input id="checkout_date" type="date" x-model="checkoutIso" :min="iso(dateFrom(1))" :max="iso(dateFrom(60))" required class="mt-2 block min-h-touch w-full min-w-0 rounded-lg border-slate-200 px-1 text-sm font-semibold focus:border-brand-500 focus:ring-brand-500">
                                    <label for="checkout_time" class="sr-only">Jam cekout</label>
                                    <input id="checkout_time" type="time" name="checkout_time" x-model="checkoutTime" required class="mt-1 block min-h-touch w-full min-w-0 rounded-lg border-slate-200 px-1 text-sm font-semibold focus:border-brand-500 focus:ring-brand-500">
                                </div>
                            </div>
                            <x-input-error :messages="$errors->get('checkin_time')" />
                            <x-input-error :messages="$errors->get('checkout_time')" />
                            <p x-show="futureCheckin" x-cloak class="rounded-lg bg-white p-3 text-sm text-rose-700">Jam cekin tidak boleh melewati jam sekarang.</p>
                        </section>

                        <section class="card space-y-4 p-5">
                            <h2 class="text-lg font-bold text-brand-700">Layanan Tambahan</h2>
                            <template x-for="(item, index) in serviceItems" :key="item.service_id">
                                <div class="space-y-2 rounded-xl bg-slate-50 p-3">
                                    <input type="hidden" :name="'services[' + index + '][service_id]'" :value="item.service_id">
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="text-sm font-semibold" x-text="services.find(service => String(service.id) === String(item.service_id))?.name || 'Layanan tidak tersedia'"></p>
                                        <button type="button" @click="serviceItems.splice(index, 1)" class="btn-sm text-rose-600" aria-label="Hapus layanan"><x-icon name="x-mark" class="h-4 w-4" /></button>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <label class="flex items-center gap-2 text-sm">
                                            Jumlah
                                            <input type="number" :name="'services[' + index + '][qty]'" min="1" max="1000" required x-model.number="item.qty" class="form-input w-20 text-center">
                                        </label>
                                        <p class="text-sm font-semibold text-brand-700" x-text="rupiah((services.find(service => String(service.id) === String(item.service_id))?.price || 0) * (Number(item.qty) || 0))"></p>
                                    </div>
                                </div>
                            </template>
                            <x-input-error :messages="\Illuminate\Support\Arr::flatten(array_merge($errors->get('services'), $errors->get('services.*')))" />
                            @if ($services->isEmpty())
                                <p class="text-sm text-slate-500">Belum ada layanan tambahan tersedia.</p>
                            @else
                                <div class="text-center">
                                    <button type="button" @click="$refs.serviceDialog.showModal()" class="btn min-w-36 rounded-full border-2 border-brand-500 text-brand-700 hover:bg-brand-50">- Tambah -</button>
                                </div>
                                <p x-show="serviceItems.length && selectedRooms.length > 1" x-cloak class="text-xs text-slate-500">Layanan dicatat satu kali pada kamar <span x-text="firstRoom?.number"></span>.</p>
                            @endif
                        </section>
                    </fieldset>

                    <button type="button" @click="next()" :disabled="!validDetails" class="btn-primary w-full">
                        Lanjut ke Pembayaran <x-icon name="chevron-right" class="h-4 w-4" />
                    </button>
                </div>

                <section x-show="step === 3" x-cloak class="card space-y-5 p-5 sm:p-6">
                    <div>
                        <h2 x-ref="paymentHeading" tabindex="-1" class="text-xl font-bold text-slate-900">Rincian & pembayaran</h2>
                        <button type="button" @click="step = 2" class="mt-2 text-sm font-semibold text-brand-700">Ubah kamar atau layanan</button>
                    </div>
                    <dl class="space-y-3 text-sm">
                        <template x-for="room in selectedRooms" :key="room.id">
                            <div class="flex justify-between gap-3">
                                <dt>Kamar <span x-text="room.number"></span><span class="block text-xs text-slate-500" x-text="safeNights + ' malam × ' + rupiah(room.price_per_night)"></span></dt>
                                <dd class="shrink-0 font-semibold" x-text="rupiah(room.price_per_night * safeNights)"></dd>
                            </div>
                        </template>
                        <template x-for="item in selectedServices" :key="item.service_id">
                            <div class="flex justify-between gap-3">
                                <dt x-text="item.service.name + ' × ' + item.qty"></dt>
                                <dd class="shrink-0 font-semibold" x-text="rupiah(item.service.price * item.qty)"></dd>
                            </div>
                        </template>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Pajak ({{ (float) $taxPercent }}%)</dt><dd x-text="rupiah(tax)"></dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Service ({{ (float) $servicePercent }}%)</dt><dd x-text="rupiah(serviceCharge)"></dd></div>
                        <div class="flex justify-between gap-3 border-t border-slate-200 pt-3 text-base font-bold"><dt>Total</dt><dd class="text-brand-700" x-text="rupiah(total)"></dd></div>
                    </dl>
                    <div>
                        <div class="flex items-end justify-between gap-2">
                            <x-input-label for="payment_amount" value="DP / Bayar sekarang" />
                            <button type="button" @click="pay = total" class="mb-1.5 text-xs font-semibold text-brand-600">Bayar lunas</button>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm text-slate-500">Rp</span>
                            <input id="payment_amount" type="number" name="payment_amount" min="0" step="1" inputmode="numeric" x-model="pay" class="form-input pl-11" placeholder="0">
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Sisa saat cekout: <strong x-text="rupiah(Math.max(0, total - payAmount))"></strong></p>
                        <p x-show="payAmount > total" x-cloak class="mt-1 text-sm text-rose-600">Pembayaran melebihi total tagihan.</p>
                        <x-input-error :messages="$errors->get('payment_amount')" />
                    </div>
                    <x-payment-fields :methods="$methods" amount="payAmount" />
                    <button type="submit" class="btn-primary w-full" :disabled="!validDetails || payAmount > total || submitting">
                        <x-icon name="arrow-in" /> <span x-text="submitting ? 'Memproses…' : 'Proses Cekin'"></span>
                    </button>
                </section>

                <dialog x-ref="roomDialog" aria-labelledby="room-dialog-title" class="m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-lg rounded-2xl border-0 bg-white p-5 shadow-xl backdrop:bg-slate-900/50">
                    <h2 id="room-dialog-title" class="text-lg font-bold">Pilih kamar tersedia</h2>
                    <p class="mb-4 mt-1 text-sm text-slate-500">Bisa memilih lebih dari satu kamar.</p>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($rooms as $room)
                            <label class="min-w-0 cursor-pointer">
                                <input type="checkbox" name="room_ids[]" value="{{ $room['id'] }}" x-model="roomIds" class="peer sr-only">
                                <span class="flex h-full flex-col rounded-xl border-2 border-slate-200 p-3 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                    <span class="text-lg font-bold">{{ $room['number'] }}</span>
                                    <span class="mt-1 text-xs text-slate-500">{{ $room['type'] }} · {{ $room['capacity'] }} orang</span>
                                    <span class="mt-2 text-sm font-semibold text-brand-700">{{ rupiah($room['price_per_night']) }}<span class="text-xs font-normal">/malam</span></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <button type="button" @click="$refs.roomDialog.close()" class="btn-primary mt-5 w-full">Selesai <span x-text="'(' + selectedRooms.length + ' kamar)'"></span></button>
                </dialog>

                <dialog x-ref="serviceDialog" aria-labelledby="service-dialog-title" class="m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-lg rounded-2xl border-0 bg-white p-5 shadow-xl backdrop:bg-slate-900/50">
                    <h2 id="service-dialog-title" class="mb-4 text-lg font-bold">Tambah layanan</h2>
                    <div class="space-y-2">
                        @foreach ($services as $item)
                            <label class="flex min-h-touch cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3">
                                <input type="checkbox" :checked="hasService({{ $item->id }})" @change="toggleService(@js($item))" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                <span class="min-w-0 flex-1 text-sm font-semibold">{{ $item->name }}</span>
                                <span class="text-sm text-brand-700">{{ rupiah($item->price) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button type="button" @click="$refs.serviceDialog.close()" class="btn-primary mt-5 w-full">Selesai</button>
                </dialog>
            </form>
        @endif
    </div>
</x-app-layout>
