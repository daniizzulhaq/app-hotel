<x-app-layout title="Booking Baru">
    {{-- Langkah 1: tanggal --}}
    <form method="GET" action="{{ route('bookings.create') }}" class="card mb-6 flex flex-wrap items-end gap-3 p-5">
        <input type="hidden" name="scheduled" value="1">
        <div>
            <x-input-label for="ci" value="Tanggal masuk" />
            <input id="ci" type="date" name="check_in_date" value="{{ $from }}" min="{{ today()->toDateString() }}" class="form-input" required>
        </div>
        <div>
            <x-input-label for="co" value="Tanggal keluar" />
            <input id="co" type="date" name="check_out_date" value="{{ $to }}" min="{{ today()->addDay()->toDateString() }}" class="form-input" required>
        </div>
        <button type="submit" class="btn-primary">Cari Kamar Kosong</button>
        @if ($searched && ! $valid)
            <p class="w-full text-sm text-rose-600">Tanggal keluar harus setelah tanggal masuk, dan tanggal masuk tidak boleh sebelum hari ini.</p>
        @endif
    </form>

    @if ($valid)
        @if ($rooms->isEmpty())
            <div class="card p-10 text-center">
                <p class="font-semibold text-slate-700">Tidak ada kamar kosong</p>
                <p class="text-sm text-slate-500">Semua kamar sudah dibooking/terisi pada {{ tanggal($from) }} – {{ tanggal($to) }}. Coba tanggal lain.</p>
            </div>
        @else
            <form method="POST" action="{{ route('bookings.store') }}" class="grid gap-6 lg:grid-cols-5"
                  x-data="{ rooms: @js($rooms->map(fn ($r) => ['id' => $r->id, 'price' => $r->roomType->price_per_night])), roomId: {{ (int) old('room_id') ?: 'null' }},
                            nights: {{ $nights }}, dp: '{{ old('down_payment', '') }}',
                            get price() { const r = this.rooms.find(r => r.id === Number(this.roomId)); return r ? r.price * this.nights : 0 },
                            get dpAmount() { return Math.max(0, Number(this.dp) || 0) } }">
                @csrf
                <input type="hidden" name="check_in_date" value="{{ $from }}">
                <input type="hidden" name="check_out_date" value="{{ $to }}">

                <section class="card p-5 lg:col-span-3">
                    <h2 class="mb-1 text-base font-bold text-slate-900">Kamar kosong · {{ tanggal($from, 'j M') }} – {{ tanggal($to, 'j M Y') }} ({{ $nights }} malam)</h2>
                    @php $hs = \App\Models\HotelSetting::current(); @endphp
                    <div class="mb-4 grid grid-cols-2 overflow-hidden rounded-2xl border border-slate-200 text-sm">
                        <div class="p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">Cekin mulai</p>
                            <p class="font-semibold text-slate-900">{{ tanggal($from, 'l, j F Y') }}</p>
                            <p class="text-xl font-bold">{{ $hs->checkinHour() }}</p>
                        </div>
                        <div class="border-l border-slate-200 bg-amber-50/60 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Cekout paling lambat</p>
                            <p class="font-semibold text-slate-900">{{ tanggal($to, 'l, j F Y') }}</p>
                            <p class="text-xl font-bold">{{ $hs->checkoutHour() }}</p>
                        </div>
                    </div>
                    <p class="mb-4 text-sm text-slate-500">Hanya kamar yang tidak bentrok dengan booking/tamu lain yang ditampilkan.</p>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($rooms as $room)
                            <label class="cursor-pointer">
                                <input type="radio" name="room_id" value="{{ $room->id }}" x-model.number="roomId" class="peer sr-only">
                                <span class="flex h-full flex-col rounded-2xl border-2 border-slate-200 bg-white p-3 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                    <span class="flex items-center justify-between">
                                        <span class="text-xl font-bold text-slate-900">{{ $room->number }}</span>
                                        <span class="h-2.5 w-2.5 rounded-full {{ $room->status->dotClasses() }}" title="Status saat ini: {{ $room->status->label() }}"></span>
                                    </span>
                                    <span class="text-xs text-slate-500">{{ $room->roomType->name }} · {{ $room->roomType->capacity }} org</span>
                                    <span class="mt-2 text-sm font-semibold tabular-nums text-brand-700">{{ rupiah($room->roomType->price_per_night) }}<span class="text-xs font-normal text-slate-500">/malam</span></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('room_id')" />
                </section>

                <aside class="space-y-4 lg:col-span-2">
                    <section class="card space-y-4 p-5">
                        <x-guest-picker :selected="$selectedGuest" />
                        <x-field-textarea label="Catatan (opsional)" name="notes" rows="2" maxlength="500" placeholder="Mis. minta kamar non-smoking" />
                    </section>
                    <section class="card space-y-4 p-5">
                        <div class="flex justify-between text-sm"><span class="text-slate-500">Estimasi harga kamar</span><span class="font-bold tabular-nums" x-text="rupiah(price)"></span></div>
                        <x-field label="DP / pembayaran awal (opsional)" name="down_payment" type="number" min="0" step="1" prefix="Rp" inputmode="numeric" x-model="dp" x-bind:max="price" placeholder="0" hint="Bayar DP dulu, lalu lanjutkan lewat tombol Bayar sisa di daftar booking." />
                        <div class="flex justify-between gap-3 text-sm"><span class="text-slate-500">Sisa pembayaran</span><span class="font-bold tabular-nums text-rose-600" x-text="rupiah(Math.max(0, price - dpAmount))"></span></div>
                        <div x-show="dpAmount > 0" x-cloak>
                            <x-payment-fields :methods="$methods" amount="dpAmount" label="Metode bayar DP" :step="1" />
                        </div>
                        <button type="submit" class="btn-primary w-full" :disabled="!roomId || dpAmount > price">Simpan Booking</button>
                    </section>
                </aside>
            </form>
        @endif
    @endif
</x-app-layout>
