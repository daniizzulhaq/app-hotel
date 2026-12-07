<x-app-layout title="Reservasi Full Day">
    @php
        $initialGuest = [
            'guest_id' => old('guest_id', $guest?->id),
            'id_type' => old('id_type', $guest?->id_type?->value ?? 'KTP'),
            'id_number' => old('id_number', $guest?->id_number ?? ''),
            'name' => old('name', $guest?->name ?? ''),
            'address' => old('address', $guest?->address ?? ''),
            'phone' => old('phone', $guest?->phone ?? ''),
            'guest_count' => old('guest_count', $guest?->guest_count ?? 1),
        ];
        $options = [
            'guest' => $initialGuest, 'guestSaved' => (bool) $guestSaved,
            'guestUrl' => route('checkins.guest'), 'searchUrl' => route('guests.search'), 'storeUrl' => route('checkins.store'),
            'rooms' => $rooms, 'roomIds' => array_map('strval', old('room_ids', $selectedRoom ? [$selectedRoom] : [])),
            'services' => $services, 'serviceItems' => array_values(old('services', [])),
            'nights' => (int) old('nights', 1), 'pay' => old('payment_amount', ''),
            'roomRates' => (object) old('room_rates', []),
            'customExtensionFee' => old('checkout_extension_fee', ''),
            'extensionRate' => $extensionRate, 'checkoutTime' => old('checkout_time', '12:00'),
            'today' => $today, 'nowTime' => $nowTime, 'serverTime' => now()->toIso8601String(), 'timezone' => $timezone,
            'checkinDate' => old('checkin_date', $today),
            'discountType' => old('discount_type', 'nominal'), 'discountValue' => old('discount_value', ''),
            'paidInFull' => (bool) old('paid_in_full', true), 'validationErrors' => $errors->toArray(),
        ];
    @endphp

    <div x-data="reservation(@js($options))" class="mx-auto max-w-xl space-y-4">
        <a href="{{ route('checkins.index') }}" class="inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500">
            <x-icon name="chevron-left" class="h-4 w-4" /> Tamu Cekin
        </a>

        <form method="POST" action="{{ route('checkins.guest') }}" @submit.prevent="saveGuest()" class="card space-y-4 p-5 sm:p-6" aria-label="Data tamu">
            @csrf
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-slate-900">Data tamu</h2>
                <span x-show="guestSaved" x-cloak class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Tersimpan</span>
            </div>
            <details x-show="!guestSaved" class="rounded-xl border border-slate-200 p-3">
                <summary class="cursor-pointer text-sm font-semibold text-brand-700">Cari tamu di Buku Tamu</summary>
                <div class="mt-3 space-y-2">
                    <label for="guest-search" class="sr-only">Cari nama, nomor identitas, atau no. HP</label>
                    <input id="guest-search" type="search" x-model="q" @input.debounce.300ms="search()" class="form-input" placeholder="Nama, nomor identitas, atau no. HP" autocomplete="off">
                    <p x-show="loading" x-cloak class="text-xs text-slate-500" role="status">Mencari tamu…</p>
                    <p x-show="searchError" x-cloak x-text="searchError" class="text-xs text-rose-600" role="alert"></p>
                    <div class="max-h-60 divide-y divide-slate-100 overflow-y-auto">
                        <template x-for="item in results" :key="item.id">
                            <button type="button" @click="pick(item)" class="flex min-h-touch w-full flex-col px-2 py-3 text-left hover:bg-brand-50">
                                <span class="text-sm font-semibold" x-text="item.name"></span>
                                <span class="text-xs text-slate-500" x-text="[item.identity, item.phone].filter(Boolean).join(' · ')"></span>
                            </button>
                        </template>
                    </div>
                    <p x-show="searched && !loading && !searchError && !results.length" x-cloak class="text-xs text-slate-500">Tamu tidak ditemukan. Isi data tamu baru di bawah.</p>
                </div>
            </details>
            <div x-show="Object.keys(guestErrors).length" x-cloak role="alert" class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">
                <template x-for="(messages, field) in guestErrors" :key="field"><p x-text="messages[0]"></p></template>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <x-field-select label="Identitas" name="id_type" :options="\App\Enums\IdType::options()" :value="$initialGuest['id_type']" x-model="form.id_type" x-bind:disabled="guestSaved" required />
                <x-field label="Nomor identitas" name="id_number" x-model="form.id_number" x-bind:readonly="guestSaved" maxlength="50" required class="col-span-2" />
            </div>
            <x-field label="Nama tamu" name="name" x-model="form.name" x-bind:readonly="guestSaved" autocomplete="name" maxlength="100" required />
            <x-field-textarea label="Alamat" name="address" x-model="form.address" x-bind:readonly="guestSaved" autocomplete="street-address" maxlength="500" rows="2" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="No. HP" name="phone" type="tel" x-model="form.phone" x-bind:readonly="guestSaved" autocomplete="tel" maxlength="20" placeholder="08xxxxxxxxxx" required />
                <x-field label="Jumlah tamu" name="guest_count" type="number" x-model.number="form.guest_count" x-bind:readonly="guestSaved" min="1" max="100" inputmode="numeric" required />
            </div>
            <button x-show="!guestSaved" type="submit" class="btn-primary w-full" :disabled="savingGuest" x-text="savingGuest ? 'Menyimpan…' : 'Simpan data tamu'"></button>
            <div x-show="guestSaved" x-cloak class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                <p class="text-xs text-emerald-700" role="status">Data otomatis tersimpan di Buku Tamu.</p>
                <button type="button" @click="guestSaved = false" class="text-sm font-semibold text-brand-700">Ubah data tamu</button>
            </div>
        </form>

        <form method="POST" action="{{ route('checkins.store') }}" @submit.prevent="complete($event)" x-show="guestSaved" x-cloak class="space-y-4" aria-label="Kamar dan pembayaran reservasi">
            @csrf
            <div x-ref="reservationErrors" tabindex="-1" x-show="Object.keys(errors).length" x-cloak class="rounded-xl bg-rose-50 p-4 text-sm text-rose-700" role="alert">
                <template x-for="(messages, field) in errors" :key="field"><p x-text="messages[0]"></p></template>
            </div>
            <section class="rounded-2xl bg-brand-500 p-5 text-white">
                <h2 x-ref="roomHeading" tabindex="-1" class="text-lg font-bold">Pilihan kamar</h2>
                @if ($rooms->isEmpty())
                    <p class="mt-3 text-sm">Tidak ada kamar tersedia. Data tamu tetap tersimpan di Buku Tamu.</p>
                    <a href="{{ route('board.index') }}" class="btn mt-4 border border-white text-white">Lihat status kamar</a>
                @else
                    <div x-show="selectedRooms.length" class="mt-4 space-y-2">
                        <template x-for="room in selectedRooms" :key="room.id">
                            <div class="space-y-3 rounded-xl bg-white/10 p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0"><p class="font-bold">Kamar <span x-text="room.number"></span></p><p class="text-xs text-white/80" x-text="room.type + ' · ' + room.capacity + ' orang'"></p></div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-sm font-semibold" x-text="rupiah(roomRate(room)) + '/malam'"></p>
                                        <button type="button" @click="editRoomRate(room)" class="mt-1 min-h-[32px] text-xs font-semibold underline" :aria-label="'Ubah harga kamar ' + room.number">Ubah harga</button>
                                    </div>
                                </div>
                                <div x-show="editingRates[room.id]" class="space-y-2 border-t border-white/20 pt-3">
                                    <label :for="'room-rate-' + room.id" class="block text-xs font-semibold">Harga khusus per malam (Rp)</label>
                                    <input :id="'room-rate-' + room.id" type="number" x-model="roomRates[room.id]" min="0" max="1000000000" step="1" :required="!!editingRates[room.id]" class="form-input text-slate-800" :aria-label="'Harga kamar ' + room.number + ' per malam'">
                                    <p class="text-xs text-white/80">Harga asli <span x-text="rupiah(room.price_per_night)"></span>/malam. Berlaku untuk reservasi ini.</p>
                                    <button type="button" @click="resetRoomRate(room)" class="min-h-[32px] text-xs font-semibold underline">Pakai harga asli</button>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="mt-4 text-center">
                        <button type="button" @click="$refs.roomDialog.showModal()" class="btn min-w-36 rounded-full border-2 border-white/80 text-white hover:bg-white/10" x-text="selectedRooms.length ? 'Ubah kamar' : '- Pilih -'"></button>
                    </div>
                    <p class="mt-3 text-center text-xs text-white/80">Bisa memilih semua kamar yang tersedia.</p>
                @endif
            </section>

            <div x-show="selectedRooms.length" class="space-y-4">
                <section class="space-y-4 rounded-2xl bg-brand-500 p-4 text-white sm:p-5">
                    <div class="flex items-center justify-between gap-3">
                        <label for="nights" class="font-semibold">Jumlah malam</label>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="nights = Math.max(1, safeNights - 1)" :disabled="safeNights <= 1" class="btn w-11 px-0 text-xl text-white" aria-label="Kurangi malam">−</button>
                            <input id="nights" name="nights" type="number" min="1" max="60" required x-model.number="nights" class="min-h-touch w-16 rounded-xl border-white/30 bg-white/10 p-2 text-center text-lg font-bold text-white focus:border-white focus:ring-white">
                            <button type="button" @click="nights = Math.min(60, safeNights + 1)" :disabled="safeNights >= 60" class="btn w-11 px-0 text-xl text-white" aria-label="Tambah malam">+</button>
                        </div>
                    </div>
                    <div class="grid min-w-0 grid-cols-2 gap-3">
                        <div class="min-w-0 rounded-xl bg-white p-3 text-slate-800">
                            <label for="checkin_date" class="text-sm font-semibold text-brand-600">Tanggal Cekin</label>
                            <input id="checkin_date" name="checkin_date" type="date" x-model="checkinDate" :max="today" required class="mt-2 block min-h-touch w-full min-w-0 rounded-lg border-slate-200 px-1 text-sm font-semibold focus:border-brand-500 focus:ring-brand-500">
                            <p class="mt-2 text-lg font-bold" x-text="nowTime"></p>
                            <p class="mt-2 text-xs text-slate-500">Tanggal bisa diubah. Jam otomatis.</p>
                            <a href="{{ route('bookings.create', ['scheduled' => 1]) }}" class="mt-2 inline-block text-xs font-semibold text-brand-600 underline">Booking untuk tanggal mendatang</a>
                        </div>
                        <div class="min-w-0 rounded-xl bg-white p-3 text-slate-800">
                            <label for="checkout_date" class="text-sm font-semibold text-brand-600">Tanggal Cekout</label>
                            <input id="checkout_date" type="date" x-model="checkoutIso" :min="iso(dateFrom(1))" :max="iso(dateFrom(60))" required class="mt-2 block min-h-touch w-full min-w-0 rounded-lg border-slate-200 px-1 text-sm font-semibold focus:border-brand-500 focus:ring-brand-500">
                            <p class="mt-2 text-lg font-bold">12.00</p>
                            <p class="mt-2 text-xs text-slate-500">Jam cekout standar</p>
                        </div>
                    </div>
                    <div class="rounded-xl bg-white p-3 text-slate-800">
                        <label class="flex min-h-touch cursor-pointer items-center gap-3 text-sm font-semibold">
                            <input type="checkbox" x-model="extensionEnabled" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Undur jam cekout
                        </label>
                        <p class="text-xs text-slate-500">Biaya dapat diisi sendiri sesuai kesepakatan dengan tamu.</p>
                        <div x-show="extensionEnabled" class="mt-3 space-y-2">
                            <label for="checkout_time" class="text-sm font-semibold">Cekout sampai pukul</label>
                            <input id="checkout_time" type="time" x-model="checkoutTime" min="12:01" max="23:59" :required="extensionEnabled" :disabled="!extensionEnabled" aria-describedby="checkout-time-hint" class="form-input">
                            <div id="checkout-time-hint" class="space-y-1 text-xs" aria-live="polite">
                                <p class="font-semibold text-brand-700" x-text="jamDenganPeriode(checkoutTime)"></p>
                                <p class="text-slate-500">Format 24 jam. Untuk pukul 6 sore, isi <strong>18.00</strong>.</p>
                                <p x-show="checkoutTime && checkoutTime < '12:00'" class="text-rose-600">Jam undur cekout harus setelah 12.00 siang.</p>
                            </div>
                            <label for="checkout_extension_fee" class="block text-sm font-semibold">Biaya undur cekout per kamar (Rp)</label>
                            <input id="checkout_extension_fee" type="number" x-model="customExtensionFee" min="0" max="1000000000" step="1" :disabled="!extensionEnabled" :required="extensionEnabled && extensionRate <= 0" :placeholder="extensionRate > 0 ? 'Otomatis ' + rupiah(extensionHours * extensionRate) : 'Isi biaya, 0 untuk gratis'" class="form-input">
                            <p class="text-xs text-slate-500">Isi 0 untuk gratis. <span x-show="extensionRate > 0">Jika kosong, dihitung <span x-text="rupiah(extensionRate)"></span>/jam/kamar.</span></p>
                            <p class="text-sm text-brand-700" x-text="rupiah(extensionFeePerRoom) + ' × ' + selectedRooms.length + ' kamar = ' + rupiah(extensionTotal)"></p>
                        </div>
                    </div>
                </section>

                <section class="card space-y-4 p-5">
                    <h2 class="text-lg font-bold text-brand-700">Tambahan layanan</h2>
                    <template x-for="(item, index) in serviceItems" :key="item.service_id">
                        <div class="space-y-2 rounded-xl bg-slate-50 p-3">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-sm font-semibold" x-text="services.find(service => String(service.id) === String(item.service_id))?.name || 'Layanan tidak tersedia'"></p>
                                <button type="button" @click="serviceItems.splice(index, 1)" class="btn-sm text-rose-600" aria-label="Hapus layanan"><x-icon name="x-mark" class="h-4 w-4" /></button>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <label class="flex items-center gap-2 text-sm">Jumlah <input type="number" min="1" max="1000" required x-model.number="item.qty" class="form-input w-20 text-center"></label>
                                <p class="text-sm font-semibold text-brand-700" x-text="rupiah((services.find(service => String(service.id) === String(item.service_id))?.price || 0) * (Number(item.qty) || 0))"></p>
                            </div>
                        </div>
                    </template>
                    @if ($services->isEmpty())
                        <p class="text-sm text-slate-500">Belum ada layanan tambahan tersedia.</p>
                    @else
                        <div class="text-center"><button type="button" @click="$refs.serviceDialog.showModal()" class="btn min-w-36 rounded-full border-2 border-brand-500 text-brand-700 hover:bg-brand-50">- Tambah -</button></div>
                    @endif
                    <p class="text-xs text-slate-500">Pilihan seperti extrabed dapat dikelola melalui menu utama Layanan.</p>
                    <p x-show="serviceItems.length && selectedRooms.length > 1" class="text-xs text-slate-500">Layanan dicatat satu kali pada kamar <span x-text="firstRoom?.number"></span>.</p>
                </section>

                <section class="card space-y-4 p-5">
                    <h2 class="text-lg font-bold text-slate-900">Diskon</h2>
                    <div class="grid grid-cols-3 gap-3">
                        <div><label for="discount_type" class="mb-1.5 block text-sm font-medium">Jenis</label><select id="discount_type" x-model="discountType" class="form-input"><option value="nominal">Rupiah</option><option value="persen">Persen</option></select></div>
                        <div class="col-span-2"><label for="discount_value" class="mb-1.5 block text-sm font-medium">Nilai diskon</label><input id="discount_value" type="number" min="0" :max="discountType === 'persen' ? 100 : grossTotal" :step="discountType === 'persen' ? 0.01 : 1" x-model="discountValue" placeholder="0" class="form-input"></div>
                    </div>
                    <p class="text-xs text-slate-500">Diskon dihitung dari total kamar dan biaya tambahan.</p>
                    <p x-show="!validDiscount" class="text-sm text-rose-600">Diskon tidak boleh melebihi total tagihan atau 100%.</p>
                </section>

                <section class="card space-y-5 p-5 sm:p-6">
                    <h2 class="text-lg font-bold text-slate-900">Total & pembayaran</h2>
                    <dl class="space-y-3 text-sm">
                        <template x-for="room in selectedRooms" :key="room.id"><div class="flex justify-between gap-3"><dt>Kamar <span x-text="room.number"></span><span class="block text-xs text-slate-500" x-text="safeNights + ' malam × ' + rupiah(roomRate(room))"></span></dt><dd class="shrink-0 font-semibold" x-text="rupiah(roomRate(room) * safeNights)"></dd></div></template>
                        <template x-for="item in selectedServices" :key="item.service_id"><div class="flex justify-between gap-3"><dt x-text="item.service.name + ' × ' + item.qty"></dt><dd class="shrink-0" x-text="rupiah(item.service.price * item.qty)"></dd></div></template>
                        <div x-show="extensionEnabled" class="flex justify-between gap-3"><dt>Perpanjangan cekout <span x-text="extensionHours"></span> jam / kamar</dt><dd class="shrink-0" x-text="rupiah(extensionTotal)"></dd></div>
                        <div x-show="discountAmount > 0" class="flex justify-between gap-3 text-emerald-700"><dt>Diskon</dt><dd x-text="'− ' + rupiah(discountAmount)"></dd></div>
                        <div class="flex justify-between gap-3 border-t border-slate-200 pt-3 text-lg font-bold"><dt>Total</dt><dd class="text-brand-700" x-text="rupiah(total)"></dd></div>
                    </dl>
                    <label class="flex min-h-touch cursor-pointer items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 font-semibold text-emerald-800">
                        <span class="flex items-center gap-3"><input type="checkbox" x-model="paidInFull" class="rounded border-emerald-300 text-emerald-600 focus:ring-emerald-500"> Lunas</span>
                        <span x-show="paidInFull" x-text="rupiah(total)"></span>
                    </label>
                    <div x-show="!paidInFull">
                        <label for="payment_amount" class="mb-1.5 block text-sm font-medium">Jumlah dibayar sekarang (opsional)</label>
                        <input id="payment_amount" type="number" min="0" :max="total" step="1" x-model="pay" :disabled="paidInFull" class="form-input" placeholder="0">
                        <p class="mt-2 text-xs text-slate-500">Sisa pembayaran: <strong x-text="rupiah(Math.max(0, total - payAmount))"></strong></p>
                    </div>
                    <x-payment-fields :methods="$methods" amount="payAmount" :step="1" />
                    <button type="submit" class="btn-primary w-full" :disabled="!validDetails || !validDiscount || payAmount > total || submitting"><x-icon name="check-circle" /> <span x-text="submitting ? 'Menyimpan…' : 'Simpan Reservasi'"></span></button>
                </section>
            </div>

            <dialog x-ref="roomDialog" aria-labelledby="room-dialog-title" class="m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-lg rounded-2xl border-0 bg-white p-5 shadow-xl backdrop:bg-slate-900/50">
                <h2 id="room-dialog-title" class="text-lg font-bold">Pilih kamar tersedia</h2>
                <div class="my-3 flex items-center justify-between gap-3 text-sm"><button type="button" @click="roomIds = rooms.map(room => String(room.id))" class="font-semibold text-brand-700">Pilih semua</button><button type="button" @click="roomIds = []" class="text-slate-500">Hapus pilihan</button></div>
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($rooms as $room)
                        <label class="min-w-0 cursor-pointer">
                            <input type="checkbox" value="{{ $room['id'] }}" x-model="roomIds" class="peer sr-only" aria-label="Kamar {{ $room['number'] }}">
                            <span class="flex h-full flex-col rounded-xl border-2 border-slate-200 p-3 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"><span class="text-lg font-bold">{{ $room['number'] }}</span><span class="mt-1 text-xs text-slate-500">{{ $room['type'] }} · {{ $room['capacity'] }} orang</span><span class="mt-2 text-sm font-semibold text-brand-700">{{ rupiah($room['price_per_night']) }}<span class="text-xs font-normal">/malam</span></span></span>
                        </label>
                    @endforeach
                </div>
                <button type="button" @click="$refs.roomDialog.close()" class="btn-primary mt-5 w-full">Selesai <span x-text="'(' + selectedRooms.length + ' kamar)'"></span></button>
            </dialog>
            <dialog x-ref="serviceDialog" aria-labelledby="service-dialog-title" class="m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-lg rounded-2xl border-0 bg-white p-5 shadow-xl backdrop:bg-slate-900/50">
                <h2 id="service-dialog-title" class="mb-4 text-lg font-bold">Tambah layanan</h2>
                <div class="space-y-2">
                    @foreach ($services as $item)
                        <label class="flex min-h-touch cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3"><input type="checkbox" :checked="hasService({{ $item->id }})" @change="toggleService(@js($item))" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"><span class="min-w-0 flex-1 text-sm font-semibold">{{ $item->name }}</span><span class="text-sm text-brand-700">{{ rupiah($item->price) }}</span></label>
                    @endforeach
                </div>
                <button type="button" @click="$refs.serviceDialog.close()" class="btn-primary mt-5 w-full">Selesai</button>
            </dialog>
        </form>
    </div>
</x-app-layout>
