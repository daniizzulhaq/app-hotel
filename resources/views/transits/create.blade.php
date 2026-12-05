<x-app-layout title="Cekin Transit">
    <x-checkin-navigation :transit="true" />
    @if ($rooms->isEmpty())
        <div class="card mx-auto max-w-lg p-8 text-center">
            <x-icon name="key" class="mx-auto mb-3 h-12 w-12 text-slate-300" />
            <p class="font-semibold text-slate-700">Tidak ada kamar tersedia</p>
            <a href="{{ route('board.index') }}" class="btn-secondary mt-5">Lihat status kamar</a>
        </div>
    @else
        <form method="POST" action="{{ route('transits.store') }}" class="grid gap-5 lg:grid-cols-5"
              x-data="{
                  rooms: @js($rooms),
                  roomIds: @js(array_map('strval', old('room_ids', $selectedRoom ? [$selectedRoom] : []))),
                  mode: @js(old('mode', 'paket')),
                  packageIds: @js((object) old('packages', [])),
                  hours: {{ (int) old('hours', 1) }},
                  get selectedRooms() { return this.rooms.filter(r => this.roomIds.includes(String(r.id))) },
                  pkg(room) { return room.packages.find(p => p.id === Number(this.packageIds[room.id])) },
                  duration(room) { return this.mode === 'paket' ? (this.pkg(room)?.hours || 0) : (Number(this.hours) || 0) },
                  roomPrice(room) { return this.mode === 'paket' ? (this.pkg(room)?.price || 0) : this.duration(room) * room.transit_price_per_hour },
                  get price() { return this.selectedRooms.reduce((sum, room) => sum + this.roomPrice(room), 0) },
                  get ready() { return this.selectedRooms.length > 0 && this.selectedRooms.every(room => this.roomPrice(room) > 0 && this.duration(room) >= 1 && this.duration(room) <= 24) },
                  endTime(room) { const d = new Date(new Date(document.querySelector('meta[name=server-time]').content).getTime() + this.duration(room) * 3600000); return d.toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) },
              }">
            @csrf
            <div class="min-w-0 space-y-4 lg:col-span-3">
                <x-checkin-rooms :rooms="$rooms" :transit="true" />
                <section class="card min-w-0 space-y-4 p-4 sm:p-5">
                    <h2 class="text-base font-bold text-slate-900">2. Data tamu</h2>
                    <x-guest-picker :selected="$selectedGuest" :quick="true" />
                </section>
                <section class="card min-w-0 space-y-4 p-4 sm:p-5">
                    <h2 class="text-base font-bold text-slate-900">3. Durasi transit</h2>
                    <div class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1">
                        <label class="cursor-pointer"><input type="radio" name="mode" value="paket" x-model="mode" class="peer sr-only"><span class="flex min-h-touch items-center justify-center rounded-lg text-sm font-semibold text-slate-500 peer-checked:bg-white peer-checked:text-emerald-700 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500">Paket Jam</span></label>
                        <label class="cursor-pointer"><input type="radio" name="mode" value="manual" x-model="mode" class="peer sr-only"><span class="flex min-h-touch items-center justify-center rounded-lg text-sm font-semibold text-slate-500 peer-checked:bg-white peer-checked:text-emerald-700 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500">Jam Manual</span></label>
                    </div>
                    <div x-show="mode === 'paket'" class="space-y-3">
                        <p x-show="!selectedRooms.length" class="text-sm text-slate-500">Pilih kamar untuk melihat paket yang tersedia.</p>
                        <template x-for="room in selectedRooms" :key="room.id">
                            <div class="rounded-xl border border-slate-200 p-3">
                                <label :for="'package-' + room.id" class="mb-2 block text-sm font-semibold">Kamar <span x-text="room.number"></span> · <span x-text="room.type"></span></label>
                                <select :id="'package-' + room.id" :name="'packages[' + room.id + ']'" x-model="packageIds[room.id]" class="form-input" :disabled="mode !== 'paket'" :required="mode === 'paket'">
                                    <option value="">Pilih paket transit</option>
                                    <template x-for="p in room.packages" :key="p.id"><option :value="p.id" x-text="p.name + ' · ' + p.hours + ' jam · ' + rupiah(p.price)"></option></template>
                                </select>
                                <p x-show="!room.packages.length" class="mt-2 text-xs text-amber-700">Belum ada paket untuk tipe ini. Gunakan Jam Manual.</p>
                            </div>
                        </template>
                        <x-input-error :messages="\Illuminate\Support\Arr::flatten($errors->get('packages.*'))" />
                        <x-input-error :messages="$errors->get('transit_package_id')" />
                    </div>
                    <div x-show="mode === 'manual'" x-cloak>
                        <x-input-label for="hours" value="Jumlah jam untuk setiap kamar" />
                        <div class="flex items-center gap-2">
                            <button type="button" class="btn-secondary w-12 px-0 text-lg" @click="hours = Math.max(1, hours - 1)" aria-label="Kurangi jam">−</button>
                            <input id="hours" type="number" name="hours" min="1" max="24" x-model.number="hours" class="form-input w-24 text-center text-lg font-bold" :disabled="mode !== 'manual'" :required="mode === 'manual'">
                            <button type="button" class="btn-secondary w-12 px-0 text-lg" @click="hours = Math.min(24, hours + 1)" aria-label="Tambah jam">+</button>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Harga mengikuti tarif per jam masing-masing tipe kamar.</p>
                        <x-input-error :messages="$errors->get('hours')" />
                    </div>
                </section>
            </div>
            <aside class="min-w-0 lg:col-span-2">
                <section class="card min-w-0 space-y-4 p-4 sm:p-5 lg:sticky lg:top-24">
                    <h2 class="text-base font-bold text-slate-900">4. Rincian & pembayaran</h2>
                    <p x-show="!selectedRooms.length" class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500">Pilih kamar untuk melihat rincian.</p>
                    <template x-for="room in selectedRooms" :key="room.id">
                        <div class="rounded-xl bg-slate-50 p-3 text-sm">
                            <div class="flex justify-between gap-3"><span class="font-semibold">Kamar <span x-text="room.number"></span></span><strong class="shrink-0 tabular-nums" x-text="rupiah(roomPrice(room))"></strong></div>
                            <p class="mt-1 text-xs text-slate-500" x-text="duration(room) ? duration(room) + ' jam · Selesai ' + endTime(room) : 'Pilih paket transit'"></p>
                        </div>
                    </template>
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-emerald-600 p-4 text-white">
                        <span class="text-sm font-semibold">Total bayar</span>
                        <span class="text-xl font-bold tabular-nums" x-text="rupiah(price)"></span>
                    </div>
                    <p class="text-xs text-slate-500">Transit dibayar di depan. Semua kamar tercantum dalam satu invoice.</p>
                    <x-payment-fields :methods="$methods" amount="price" />
                    <button type="submit" class="btn w-full bg-emerald-600 text-base text-white hover:bg-emerald-700 focus:ring-emerald-500" :disabled="!ready"><x-icon name="bolt" /> Mulai Transit</button>
                </section>
            </aside>
        </form>
    @endif
</x-app-layout>
