<x-app-layout title="Reservasi Transit">
    @php
        $start = old('started_at', now()->format('Y-m-d H:i'));
        $start = is_string($start) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $start) ? $start : now()->format('Y-m-d H:i');
        $end = old('ends_at', now()->addHours((int) old('hours', 3))->format('Y-m-d H:i'));
        $end = is_string($end) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $end) ? $end : now()->addHours(3)->format('Y-m-d H:i');
        $options = [
            'guest' => ['guest_id' => old('guest_id', $selectedGuest['id'] ?? null), 'name' => old('name', $selectedGuest['name'] ?? ''), 'phone' => old('phone', $selectedGuest['phone'] ?? '')],
            'guestUrl' => route('transits.guest'), 'searchUrl' => route('guests.search'), 'storeUrl' => route('transits.store'),
            'rooms' => $rooms, 'roomIds' => array_map('strval', old('room_ids', $selectedRoom ? [$selectedRoom] : [])),
            'roomPrices' => (object) old('room_prices', []), 'services' => $services, 'serviceItems' => array_values(old('services', [])),
            'mode' => old('mode', 'manual'), 'packageIds' => (object) old('packages', []),
            'startDate' => substr($start, 0, 10), 'startTime' => substr($start, 11, 5), 'endTime' => substr($end, 11, 5),
            'today' => $today, 'serverTime' => now()->toIso8601String(), 'timezoneOffset' => now()->utcOffset(), 'validationErrors' => $errors->toArray(),
        ];
    @endphp
    <div x-data="transitReservation(@js($options))" class="mx-auto max-w-xl space-y-4">
        <a href="{{ route('checkins.index') }}" class="inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500"><x-icon name="chevron-left" class="h-4 w-4" /> Tamu Cekin</a>

        <form method="POST" action="{{ route('transits.guest') }}" @submit.prevent="saveGuest()" aria-label="Data tamu transit" class="card space-y-4 p-5 sm:p-6">
            @csrf
            <div class="flex items-center justify-between gap-3"><h2 class="text-lg font-bold text-slate-900">Data tamu</h2><span x-show="guestSaved" x-cloak class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Tersimpan</span></div>
            <details x-show="!guestSaved" class="rounded-xl border border-slate-200 p-3">
                <summary class="cursor-pointer text-sm font-semibold text-brand-700">Cari tamu di Buku Tamu</summary>
                <div class="mt-3 space-y-2">
                    <label for="guest-search" class="sr-only">Cari nama atau no. HP tamu</label>
                    <input id="guest-search" type="search" x-model="q" @input.debounce.300ms="search()" class="form-input" placeholder="Nama atau no. HP tamu" autocomplete="off">
                    <p x-show="loading" x-cloak class="text-xs text-slate-500">Mencari tamu…</p>
                    <p x-show="searchError" x-cloak x-text="searchError" class="text-xs text-rose-600" role="alert"></p>
                    <div class="max-h-60 divide-y divide-slate-100 overflow-y-auto"><template x-for="item in results" :key="item.id"><button type="button" @click="pick(item)" class="flex min-h-touch w-full flex-col px-2 py-3 text-left hover:bg-brand-50"><span class="text-sm font-semibold" x-text="item.name"></span><span class="text-xs text-slate-500" x-text="item.phone || 'Tanpa no. HP'"></span></button></template></div>
                    <p x-show="searched && !loading && !searchError && !results.length" x-cloak class="text-xs text-slate-500">Tamu tidak ditemukan. Isi data tamu baru di bawah.</p>
                </div>
            </details>
            <div x-show="Object.keys(guestErrors).length" x-cloak role="alert" class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700"><template x-for="(messages, field) in guestErrors" :key="field"><p x-text="messages[0]"></p></template></div>
            <x-field label="Nama tamu" name="name" x-model="form.name" x-bind:readonly="guestSaved" autocomplete="name" maxlength="100" required />
            <x-field label="No. HP" name="phone" type="tel" x-model="form.phone" x-bind:readonly="guestSaved" autocomplete="tel" maxlength="20" placeholder="08xxxxxxxxxx" required />
            <button x-show="!guestSaved" type="submit" :disabled="savingGuest" class="btn-primary w-full" x-text="savingGuest ? 'Menyimpan…' : 'Simpan data tamu'"></button>
            <div x-show="guestSaved" x-cloak class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3"><p class="text-xs text-emerald-700" role="status">Data otomatis tersimpan di Buku Tamu.</p><button type="button" @click="guestSaved = false" class="text-sm font-semibold text-brand-700">Ubah data tamu</button></div>
        </form>

        <form method="POST" action="{{ route('transits.store') }}" @submit.prevent="complete($event)" x-show="guestSaved" x-cloak aria-label="Kamar dan pembayaran transit" class="space-y-4">
            @csrf
            <div x-ref="reservationErrors" tabindex="-1" x-show="Object.keys(errors).length" x-cloak class="rounded-xl bg-rose-50 p-4 text-sm text-rose-700" role="alert"><template x-for="(messages, field) in errors" :key="field"><p x-text="messages[0]"></p></template></div>
            <section class="rounded-2xl bg-brand-500 p-5 text-white">
                <h2 x-ref="roomHeading" tabindex="-1" class="text-lg font-bold">Pilihan kamar</h2>
                @if ($rooms->isEmpty())
                    <p class="mt-3 text-sm">Tidak ada kamar tersedia. Data tamu tetap tersimpan di Buku Tamu.</p><a href="{{ route('board.index') }}" class="btn mt-4 border border-white text-white">Lihat status kamar</a>
                @else
                    <div x-show="selectedRooms.length" class="mt-4 space-y-2"><template x-for="room in selectedRooms" :key="room.id"><div class="flex items-center justify-between gap-3 rounded-xl bg-white/10 p-3"><div class="min-w-0"><p class="font-bold">Kamar <span x-text="room.number"></span></p><p class="text-xs text-white/80" x-text="room.type + ' · ' + room.capacity + ' orang'"></p></div><p class="shrink-0 text-sm font-semibold" x-text="rupiah(room.transit_price_per_hour) + '/jam'"></p></div></template></div>
                    <div class="mt-4 text-center"><button type="button" @click="$refs.roomDialog.showModal()" class="btn min-w-36 rounded-full border-2 border-white/80 text-white hover:bg-white/10" x-text="selectedRooms.length ? 'Ubah kamar' : '- Pilih -'"></button></div>
                    <p class="mt-3 text-center text-xs text-white/80">Bisa memilih semua kamar yang tersedia.</p>
                @endif
            </section>

            <div x-show="selectedRooms.length" class="space-y-4">
                <section class="card space-y-4 p-5">
                    <h2 class="text-lg font-bold text-brand-700">Tambahan layanan</h2>
                    <template x-for="(item, index) in serviceItems" :key="item.service_id"><div class="space-y-2 rounded-xl bg-slate-50 p-3"><div class="flex items-center justify-between gap-3"><p class="text-sm font-semibold" x-text="services.find(service => String(service.id) === String(item.service_id))?.name || 'Layanan tidak tersedia'"></p><button type="button" @click="serviceItems.splice(index, 1)" class="btn-sm text-rose-600" aria-label="Hapus layanan"><x-icon name="x-mark" class="h-4 w-4" /></button></div><div class="flex flex-wrap items-center justify-between gap-3"><label class="flex items-center gap-2 text-sm">Jumlah <input type="number" min="1" max="1000" required x-model.number="item.qty" class="form-input w-20 text-center"></label><p class="text-sm font-semibold text-brand-700" x-text="rupiah((services.find(service => String(service.id) === String(item.service_id))?.price || 0) * (Number(item.qty) || 0))"></p></div></div></template>
                    @if ($services->isEmpty())<p class="text-sm text-slate-500">Belum ada layanan tambahan tersedia.</p>@else<div class="text-center"><button type="button" @click="$refs.serviceDialog.showModal()" class="btn min-w-36 rounded-full border-2 border-brand-500 text-brand-700 hover:bg-brand-50">- Tambah -</button></div>@endif
                    <p class="text-xs text-slate-500">Pilihan seperti extrabed dapat dikelola melalui menu utama Layanan.</p>
                    <p x-show="serviceItems.length && selectedRooms.length > 1" class="text-xs text-slate-500">Layanan dicatat satu kali pada kamar <span x-text="firstRoom?.number"></span>.</p>
                </section>

                <section class="space-y-4 rounded-2xl bg-brand-500 p-4 text-white sm:p-5">
                    <h2 class="text-lg font-bold">Tanggal & waktu transit</h2>
                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-white/10 p-1"><label class="cursor-pointer"><input type="radio" value="manual" x-model="mode" class="peer sr-only"><span class="flex min-h-touch items-center justify-center rounded-lg text-sm font-semibold peer-checked:bg-white peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-white">Tentukan waktu</span></label><label class="cursor-pointer"><input type="radio" value="paket" x-model="mode" class="peer sr-only"><span class="flex min-h-touch items-center justify-center rounded-lg text-sm font-semibold peer-checked:bg-white peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-white">Paket transit</span></label></div>
                    <div class="space-y-2 rounded-xl bg-white p-3 text-slate-800"><label for="start_date" class="block text-sm font-semibold text-brand-600">Tanggal cekin</label><input id="start_date" type="date" x-model="startDate" :max="today" required class="form-input min-w-0"></div>
                    <div class="grid min-w-0 grid-cols-2 gap-3">
                        <div class="min-w-0 space-y-2 rounded-xl bg-white p-3 text-slate-800">
                            <label for="start_time" class="block text-sm font-semibold text-brand-600">Jam masuk</label><input id="start_time" type="time" x-model="startTime" required class="form-input min-w-0 px-1"><p class="text-xs text-slate-500" x-text="jamDenganPeriode(startTime)"></p>
                        </div>
                        <div x-show="mode === 'manual'" class="min-w-0 space-y-2 rounded-xl bg-white p-3 text-slate-800">
                            <label for="end_time" class="block text-sm font-semibold text-brand-600">Jam keluar</label><input id="end_time" type="time" x-model="endTime" :required="mode === 'manual'" :disabled="mode !== 'manual'" class="form-input min-w-0 px-1"><p class="text-xs text-slate-500" x-text="jamDenganPeriode(endTime)"></p><p x-show="endsNextDay" class="text-xs font-semibold text-brand-700">Keesokan hari</p>
                        </div>
                        <div x-show="mode === 'paket'" class="min-w-0 rounded-xl bg-white p-3 text-sm text-slate-700"><p class="font-semibold text-brand-600">Sampai jam</p><p class="mt-3">Mengikuti paket yang dipilih untuk setiap kamar di bawah.</p></div>
                    </div>
                    <div x-show="mode === 'manual'" class="space-y-3"><p class="font-semibold">Total durasi: <span x-text="durationLabel"></span></p><div class="grid grid-cols-4 gap-2">@foreach ([3, 6, 12, 24] as $hours)<button type="button" @click="setHours({{ $hours }})" class="btn border border-white/50 px-1 text-white">{{ $hours }} jam</button>@endforeach</div><p class="text-xs text-white/80">Tarif per jam dibulatkan ke atas: <strong x-text="billableHours + ' jam'"></strong>. Jam keluar yang sama atau lebih awal dari jam masuk dihitung keesokan hari.</p></div>
                    <div x-show="mode === 'paket'" class="space-y-3"><template x-for="room in selectedRooms" :key="room.id"><div class="space-y-2 rounded-xl bg-white p-3 text-slate-800"><label :for="'package-' + room.id" class="block text-sm font-semibold">Paket kamar <span x-text="room.number"></span></label><select :id="'package-' + room.id" x-model="packageIds[room.id]" :required="mode === 'paket'" :disabled="mode !== 'paket'" class="form-input"><option value="">Pilih paket transit</option><template x-for="pkg in room.packages" :key="pkg.id"><option :value="pkg.id" x-text="pkg.name + ' · ' + pkg.hours + ' jam · ' + rupiah(pkg.price)"></option></template></select><p x-show="!room.packages.length" class="text-xs text-amber-700">Paket belum tersedia. Gunakan Tentukan waktu.</p><p class="text-xs text-slate-600">Selesai: <strong x-text="endLabel(room)"></strong></p><p class="text-xs text-slate-500" x-text="jamDenganPeriode(timeString(roomEnd(room)))"></p></div></template></div>
                    <p class="text-xs text-white/80">Format 24 jam: 06.00 = 6 pagi, 18.00 = 6 sore. Maksimal 24 jam per transit.</p>
                    <p x-show="scheduleError" x-text="scheduleError" role="alert" class="rounded-xl bg-white p-3 text-sm text-rose-700"></p>
                </section>

                <section class="card space-y-4 p-5 sm:p-6">
                    <h2 class="text-lg font-bold text-slate-900">Harga & pembayaran</h2>
                    <template x-for="room in selectedRooms" :key="room.id"><div class="space-y-3 rounded-xl bg-slate-50 p-3"><div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="text-sm font-semibold">Kamar <span x-text="room.number"></span></p><p class="text-xs text-slate-500" x-text="(mode === 'paket' ? (pkg(room)?.hours || 0) : billableHours) + ' jam · ' + endLabel(room)"></p></div><div class="shrink-0 text-right"><p class="text-sm font-bold text-brand-700" x-text="rupiah(roomPrice(room))"></p><button type="button" @click="editRoomPrice(room)" :aria-label="'Ubah harga kamar ' + room.number" class="mt-1 min-h-[32px] text-xs font-semibold text-brand-700 underline">Ubah harga</button></div></div><div x-show="editingPrices[room.id]" class="space-y-2 border-t border-slate-200 pt-3"><label :for="'transit-price-' + room.id" class="block text-xs font-semibold">Harga transit kamar (Rp)</label><input :id="'transit-price-' + room.id" type="number" x-model="roomPrices[room.id]" min="0" max="1000000000" step="1" :required="!!editingPrices[room.id]" class="form-input"><p class="text-xs text-slate-500">Harga khusus untuk seluruh durasi reservasi ini. Harga master tetap.</p><button type="button" @click="resetRoomPrice(room)" class="min-h-[32px] text-xs font-semibold text-brand-700 underline">Pakai harga standar</button></div></div></template>
                    <dl class="space-y-3 text-sm"><div class="flex justify-between gap-3"><dt>Total kamar</dt><dd class="font-semibold" x-text="rupiah(roomTotal)"></dd></div><template x-for="item in selectedServices" :key="item.service_id"><div class="flex justify-between gap-3"><dt x-text="item.service.name + ' × ' + item.qty"></dt><dd class="shrink-0" x-text="rupiah(item.service.price * item.qty)"></dd></div></template><div class="flex justify-between gap-3 border-t border-slate-200 pt-3 text-lg font-bold"><dt>Total</dt><dd class="text-brand-700" x-text="rupiah(total)"></dd></div></dl>
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 font-semibold text-emerald-800"><span class="flex items-center gap-2"><x-icon name="check-circle" class="h-5 w-5" /> Lunas</span><span x-text="rupiah(total)"></span></div>
                    <p class="text-xs text-slate-500">Transit dibayar di depan. Semua kamar dan layanan masuk ke satu invoice.</p>
                    <x-payment-fields :methods="$methods" amount="total" :step="1" />
                    <button type="submit" :disabled="!ready || submitting" class="btn-primary w-full"><x-icon name="bolt" /><span x-text="submitting ? 'Menyimpan…' : 'Simpan Transit'"></span></button>
                </section>
            </div>

            <dialog x-ref="roomDialog" aria-labelledby="transit-room-title" class="m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-lg rounded-2xl border-0 bg-white p-5 shadow-xl backdrop:bg-slate-900/50"><h2 id="transit-room-title" class="text-lg font-bold">Pilih kamar tersedia</h2><div class="my-3 flex items-center justify-between gap-3 text-sm"><button type="button" @click="roomIds = rooms.map(room => String(room.id))" class="font-semibold text-brand-700">Pilih semua</button><button type="button" @click="roomIds = []" class="text-slate-500">Hapus pilihan</button></div><div class="grid grid-cols-2 gap-3">@foreach ($rooms as $room)<label class="min-w-0 cursor-pointer"><input type="checkbox" name="room_ids[]" value="{{ $room['id'] }}" x-model="roomIds" class="peer sr-only" aria-label="Kamar {{ $room['number'] }}"><span class="flex h-full flex-col rounded-xl border-2 border-slate-200 p-3 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"><span class="text-lg font-bold">{{ $room['number'] }}</span><span class="mt-1 text-xs text-slate-500">{{ $room['type'] }} · {{ $room['capacity'] }} orang</span><span class="mt-2 text-sm font-semibold text-brand-700">{{ rupiah($room['transit_price_per_hour']) }}<span class="text-xs font-normal">/jam</span></span></span></label>@endforeach</div><button type="button" @click="$refs.roomDialog.close()" class="btn-primary mt-5 w-full">Selesai <span x-text="'(' + selectedRooms.length + ' kamar)'"></span></button></dialog>
            <dialog x-ref="serviceDialog" aria-labelledby="transit-service-title" class="m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-lg rounded-2xl border-0 bg-white p-5 shadow-xl backdrop:bg-slate-900/50"><h2 id="transit-service-title" class="mb-4 text-lg font-bold">Tambah layanan</h2><div class="space-y-2">@foreach ($services as $item)<label class="flex min-h-touch cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3"><input type="checkbox" :checked="hasService({{ $item->id }})" @change="toggleService(@js($item))" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"><span class="min-w-0 flex-1 text-sm font-semibold">{{ $item->name }}</span><span class="text-sm text-brand-700">{{ rupiah($item->price) }}</span></label>@endforeach</div><button type="button" @click="$refs.serviceDialog.close()" class="btn-primary mt-5 w-full">Selesai</button></dialog>
        </form>
    </div>
</x-app-layout>
