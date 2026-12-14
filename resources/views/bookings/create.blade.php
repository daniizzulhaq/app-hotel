<x-app-layout title="Booking Baru">
    @php
        $initialGuest = [
            'guest_id' => old('guest_id', $guest?->id),
            'name' => old('name', $guest?->name ?? ''),
            'address' => old('address', $guest?->address ?? ''),
            'phone' => old('phone', $guest?->phone ?? ''),
            'id_type' => old('id_type', $guest?->id_type?->value ?? ''),
            'id_number' => old('id_number', $guest?->id_number ?? ''),
            'guest_count' => old('guest_count', $guest?->guest_count ?? 1),
        ];
        $roomOptions = $rooms->map(fn ($room) => [
            'id' => $room->id, 'number' => $room->number, 'floor' => $room->floor,
            'type' => $room->roomType->name, 'capacity' => $room->roomType->capacity,
            'price_per_night' => $room->roomType->price_per_night,
        ])->values();
        $options = [
            'guest' => $initialGuest, 'searchUrl' => route('guests.search'), 'roomsUrl' => route('bookings.rooms'),
            'rooms' => $roomOptions, 'roomIds' => array_map('strval', old('room_ids', old('room_id') ? [old('room_id')] : [])),
            'checkIn' => $from, 'checkOut' => $to, 'today' => today()->toDateString(),
            'searchedDates' => $valid ? $from.'/'.$to : '', 'dp' => old('down_payment', ''),
            'discountType' => old('discount_type', 'nominal'), 'discountValue' => old('discount_value', ''),
        ];
        $hs = \App\Models\HotelSetting::current();
    @endphp

    <form method="POST" action="{{ route('bookings.store') }}" x-data="bookingReservation(@js($options))"
          @submit="submit($event)" class="mx-auto max-w-3xl space-y-5" aria-label="Form booking">
        @csrf
        <a href="{{ route('bookings.index') }}" class="inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500">
            <x-icon name="chevron-left" class="h-4 w-4" /> Daftar Booking
        </a>
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-rose-50 p-4 text-sm text-rose-700">
                <p class="mb-1 font-semibold">Periksa kembali isian booking.</p>
                @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif

        <section class="card space-y-4 p-4 sm:p-6" aria-labelledby="booking-rooms-title">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="booking-rooms-title" class="text-lg font-bold text-slate-900">Pilih kamar</h2>
                <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700" x-text="selectedRooms.length + ' kamar dipilih'"></span>
            </div>
            <div class="grid min-w-0 grid-cols-2 gap-3">
                <x-field label="Tanggal cekin" name="check_in_date" type="date" x-model="checkIn" @change="changeCheckin()" :value="$from" :min="today()->toDateString()" required hint="Mulai {{ $hs->checkinHour() }}" class="min-w-0" />
                <x-field label="Tanggal cekout" name="check_out_date" type="date" x-model="checkOut" @change="refreshRooms()" :value="$to" x-bind:min="minCheckout" required hint="Paling lambat {{ $hs->checkoutHour() }}" class="min-w-0" />
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <p class="text-slate-500">Urutan harga termurah ke termahal. Bisa pilih lebih dari satu kamar.</p>
                <button type="button" @click="refreshRooms()" :disabled="loadingRooms || !validDates" class="btn-secondary w-full sm:w-auto">Cari Kamar Kosong</button>
            </div>
            <p x-show="!validDates" x-cloak class="text-sm text-rose-600" role="alert">Tanggal cekin tidak boleh sebelum hari ini dan tanggal cekout harus setelah tanggal cekin.</p>
            <p x-show="loadingRooms" x-cloak class="text-sm text-brand-700" role="status">Mencari kamar tersedia…</p>
            <p x-show="roomError" x-cloak x-text="roomError" class="text-sm text-rose-600" role="alert"></p>
            <p x-show="roomNotice" x-cloak x-text="roomNotice" class="text-sm text-amber-700" role="status"></p>
            <div x-show="availabilityCurrent" class="space-y-3">
                <div x-show="rooms.length" class="flex flex-wrap justify-between gap-2 text-sm">
                    <button type="button" @click="roomIds = rooms.map(room => String(room.id))" class="min-h-touch font-semibold text-brand-700">Pilih semua</button>
                    <button type="button" @click="roomIds = []" class="min-h-touch text-slate-500">Hapus pilihan</button>
                </div>
                <p x-show="!rooms.length" class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Tidak ada kamar kosong pada tanggal tersebut. Coba tanggal lain.</p>
                <div class="grid min-w-0 grid-cols-2 gap-3 sm:grid-cols-3">
                    <template x-for="room in rooms" :key="room.id">
                        <label class="min-w-0 cursor-pointer">
                            <input type="checkbox" name="room_ids[]" :value="String(room.id)" x-model="roomIds" class="peer sr-only" :aria-label="'Kamar ' + room.number">
                            <span class="flex h-full flex-col rounded-xl border-2 border-slate-200 bg-white p-3 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                <span class="text-xl font-bold text-slate-900" x-text="room.number"></span>
                                <span class="mt-1 text-xs text-slate-500" x-text="room.type + ' · ' + room.capacity + ' orang'"></span>
                                <span class="mt-2 text-sm font-semibold tabular-nums text-brand-700"><span x-text="rupiah(room.price_per_night)"></span><span class="text-xs font-normal text-slate-500">/malam</span></span>
                            </span>
                        </label>
                    </template>
                </div>
            </div>
        </section>

        <section class="card space-y-4 p-4 sm:p-6" aria-labelledby="booking-guest-title">
            <h2 id="booking-guest-title" class="text-lg font-bold text-slate-900">Data tamu</h2>
            <input type="hidden" name="guest_id" :value="form.guest_id || ''">
            <details class="rounded-xl border border-slate-200 p-3">
                <summary class="cursor-pointer text-sm font-semibold text-brand-700">Cari tamu di Buku Tamu</summary>
                <div class="mt-3 space-y-2">
                    <label for="booking-guest-search" class="sr-only">Cari nama, nomor identitas, atau no. HP</label>
                    <input id="booking-guest-search" type="search" x-model="q" @input.debounce.300ms="search()" class="form-input" placeholder="Nama, nomor identitas, atau no. HP" autocomplete="off">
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
            <div x-show="form.guest_id" x-cloak class="flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-700">
                <span>Memakai tamu dari Buku Tamu.</span>
                <button type="button" @click="clearGuest()" class="min-h-touch text-sm font-semibold text-brand-700">Isi tamu baru</button>
            </div>
            <x-field label="Nama tamu" name="name" x-model="form.name" autocomplete="name" maxlength="100" required />
            <x-field-textarea label="Alamat" name="address" x-model="form.address" autocomplete="street-address" maxlength="500" rows="2" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="No. HP" name="phone" type="tel" x-model="form.phone" autocomplete="tel" maxlength="20" placeholder="08xxxxxxxxxx" required />
                <x-field label="Jumlah tamu" name="guest_count" type="number" x-model.number="form.guest_count" min="1" max="100" inputmode="numeric" required />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field-select label="Jenis identitas (opsional)" name="id_type" :options="\App\Enums\IdType::options()" placeholder="Belum diisi" x-model="form.id_type" />
                <x-field label="Nomor identitas" name="id_number" x-model="form.id_number" x-bind:required="!!form.id_type" maxlength="50" />
            </div>
            <x-field-textarea label="Catatan (opsional)" name="notes" rows="2" maxlength="500" placeholder="Mis. minta kamar non-smoking" />
            <p class="text-xs text-slate-500">Data tamu tersimpan di Buku Tamu bersama booking. Cukup klik Simpan Booking sekali.</p>
        </section>

        <section class="card space-y-4 p-4 sm:p-6" aria-labelledby="booking-payment-title">
            <h2 id="booking-payment-title" class="text-lg font-bold text-slate-900">DP dan sisa pembayaran</h2>
            <p class="text-sm text-slate-500" x-text="selectedRooms.length + ' kamar · ' + nights + ' malam'"></p>
            <div class="divide-y divide-slate-100 text-sm">
                <template x-for="room in selectedRooms" :key="room.id">
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-600" x-text="'Kamar ' + room.number"></span><span class="font-semibold tabular-nums" x-text="rupiah(room.price_per_night * nights)"></span></div>
                </template>
            </div>
            <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Total harga kamar</span><span class="font-semibold tabular-nums" x-text="rupiah(grossTotal)"></span></div>
            <x-booking-discount />
            <p class="text-xs text-slate-500">Diskon berlaku untuk seluruh kamar pilihan dan dibagi sesuai harga tiap kamar.</p>
            <div x-show="discountAmount > 0" x-cloak class="flex justify-between gap-3 text-sm text-emerald-700"><span>Diskon</span><span class="tabular-nums" x-text="'− ' + rupiah(discountAmount)"></span></div>
            <div class="flex justify-between gap-3 text-sm" aria-live="polite"><span class="font-semibold">Total tagihan</span><span class="text-lg font-bold tabular-nums" x-text="rupiah(total)"></span></div>
            <x-field label="DP / pembayaran awal (opsional)" name="down_payment" type="number" min="0" step="1" prefix="Rp" inputmode="numeric" x-model="dp" x-bind:max="total" placeholder="0" hint="DP berlaku untuk total kamar yang dipilih dan dibagi sesuai harga tiap kamar." />
            <div class="flex justify-between gap-3 rounded-xl bg-rose-50 p-3 text-sm"><span class="text-slate-600">Sisa pembayaran</span><span class="font-bold tabular-nums text-rose-600" x-text="rupiah(balance)"></span></div>
            <p x-show="!validDp" x-cloak class="text-sm text-rose-600" role="alert">DP harus berupa rupiah utuh, minimal nol dan tidak melebihi total tagihan setelah diskon.</p>
            <div x-show="dpAmount > 0" x-cloak>
                <x-payment-fields :methods="$methods" amount="dpAmount" label="Metode bayar DP" :step="1" />
            </div>
            <button type="submit" class="btn-primary w-full" :disabled="!canSubmit" x-text="submitting ? 'Menyimpan…' : 'Simpan Booking'">Simpan Booking</button>
        </section>
    </form>
</x-app-layout>
