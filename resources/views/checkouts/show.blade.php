<x-app-layout :title="'Cekout Kamar '.$stay->room->number">
    <a href="{{ $stay->isTransit() ? route('transits.index') : route('checkouts.index') }}" class="mb-4 inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700">
        <x-icon name="chevron-left" class="h-4 w-4" /> Kembali
    </a>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Rincian tagihan --}}
        <section class="card p-5 lg:col-span-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500">{{ $stay->code }}</p>
                    <h2 class="text-xl font-bold text-slate-900">{{ $stay->guest->name }}</h2>
                    <p class="text-sm text-slate-500">Kamar {{ $stay->room->number }} · {{ $stay->room->roomType->name }}</p>
                </div>
                <x-badge :tone="$stay->isTransit() ? 'violet' : 'brand'" class="text-sm">
                    {{ $stay->type->label() }} · {{ $stay->duration }} {{ $stay->type->unit() }}
                    @if ($stay->transitPackage) (Paket {{ $stay->transitPackage->name }}) @endif
                </x-badge>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-500">Cekin</p><p class="text-sm font-semibold">{{ tanggal_jam($stay->checked_in_at) }}</p></div>
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-500">Jadwal cekout</p><p class="text-sm font-semibold">{{ tanggal_jam($stay->planned_checkout_at) }}</p></div>
                <div @class(['rounded-xl p-3', 'bg-rose-50 text-rose-700' => $bill['over_minutes'] > 0, 'bg-emerald-50 text-emerald-700' => $bill['over_minutes'] === 0])>
                    <p class="text-xs">Cekout sekarang</p>
                    <p class="text-sm font-semibold">{{ now()->format('H:i') }} · {{ $bill['over_minutes'] > 0 ? 'lewat '.$bill['over_minutes'].' menit' : 'tepat waktu' }}</p>
                </div>
            </div>

            @unless ($stay->isTransit())
                <div x-data="{ open: {{ $errors->hasAny(['checkout_date', 'checkout_time']) ? 'true' : 'false' }} }" class="mt-3">
                    <button type="button" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200" @click="open = !open">
                        <x-icon name="calendar-days" class="h-4 w-4" /> Ubah jadwal cekout
                    </button>
                    <form x-show="open" x-cloak method="POST" action="{{ route('stays.schedule', $stay) }}" x-data="{ checkoutAt: @js(old('checkout_time', $stay->planned_checkout_at->format('H:i'))) }" class="mt-3 space-y-3 rounded-xl border border-slate-200 p-4">
                        @csrf
                        @method('PATCH')
                        <p class="text-sm text-slate-600">Untuk late checkout atau tamu menambah/mengurangi malam. Jumlah malam & harga kamar dihitung ulang otomatis.</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-field label="Tanggal cekout" name="checkout_date" type="date" :value="$stay->planned_checkout_at->toDateString()" :min="today()->toDateString()" required />
                            <x-field label="Jam cekout (paling lambat)" name="checkout_time" type="time" x-model="checkoutAt" :value="$stay->planned_checkout_at->format('H:i')" min="12:00" required
                                hint="Standar 12.00. Biaya undur cekout bisa diisi sendiri di bawah." />
                        </div>
                        <div class="space-y-1 text-xs" aria-live="polite">
                            <p class="font-semibold text-brand-700" x-text="jamDenganPeriode(checkoutAt)"></p>
                            <p class="text-slate-500">Format 24 jam. Untuk pukul 6 sore, isi <strong>18.00</strong>.</p>
                        </div>
                        <x-field label="Biaya undur cekout per kamar (opsional)" name="checkout_extension_fee" type="number" :value="$stay->checkout_extension_hours > 0 ? $stay->checkout_extension_fee : null" x-bind:disabled="checkoutAt === '12:00'" min="0" step="1" placeholder="Isi biaya, 0 untuk gratis" hint="Kosongkan untuk memakai tarif per jam. Jika jam tetap sama, biaya sebelumnya tetap dipakai." />
                        <div class="flex justify-end gap-2">
                            <button type="button" class="btn-secondary" @click="open = false">Batal</button>
                            <x-primary-button>Simpan Jadwal</x-primary-button>
                        </div>
                    </form>
                </div>
            @endunless

            <h3 class="mb-2 mt-6 text-xs font-semibold uppercase tracking-wider text-slate-400">Rincian Tagihan</h3>
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="flex justify-between py-2">
                    <dt>
                        @if ($stay->isTransit())
                            Sewa transit {{ $stay->duration }} jam {{ $stay->transitPackage ? '(paket)' : '' }}
                        @else
                            Kamar {{ $stay->duration }} malam × {{ rupiah($stay->nightlyRate()) }}
                        @endif
                    </dt>
                    <dd class="font-semibold tabular-nums">{{ rupiah($bill['room_price']) }}</dd>
                </div>
                @foreach ($stay->services as $item)
                    <div class="flex justify-between py-2"><dt class="text-slate-600">{{ $item->service->name }} × {{ $item->qty }}</dt><dd class="tabular-nums">{{ rupiah($item->subtotal) }}</dd></div>
                @endforeach
                @if ($bill['extra_hours'] > 0)
                    <div class="flex justify-between py-2 text-rose-700"><dt>Jam tambahan {{ $bill['extra_hours'] }} jam × {{ rupiah($stay->room->roomType->extra_hour_price) }}</dt><dd class="tabular-nums">{{ rupiah($bill['extra_hour_fee']) }}</dd></div>
                @endif
                @if ($bill['late_fee'] > 0)
                    <div class="flex justify-between py-2 text-rose-700"><dt>Denda telat {{ $bill['late_hours'] }} jam × {{ rupiah($setting->late_fee_per_hour) }}</dt><dd class="tabular-nums">{{ rupiah($bill['late_fee']) }}</dd></div>
                @endif
                @if ($bill['checkout_extension_fee'] > 0)
                    <div class="flex justify-between py-2"><dt>Perpanjangan cekout {{ $bill['checkout_extension_hours'] }} jam</dt><dd class="tabular-nums">{{ rupiah($bill['checkout_extension_fee']) }}</dd></div>
                @endif
                @if ($bill['discount_amount'] > 0)
                    <div class="flex justify-between py-2 text-emerald-700"><dt>Diskon</dt><dd class="tabular-nums">− {{ rupiah($bill['discount_amount']) }}</dd></div>
                @endif
                <div class="flex justify-between py-2 text-base"><dt class="font-bold">Total</dt><dd class="font-bold tabular-nums">{{ rupiah($bill['total']) }}</dd></div>
                <div class="flex justify-between py-2 text-emerald-700"><dt>{{ $stay->isTransit() ? 'Sudah dibayar di depan' : 'DP / sudah dibayar' }}</dt><dd class="tabular-nums">− {{ rupiah($bill['paid']) }}</dd></div>
            </dl>
            <div class="mt-2 flex items-center justify-between rounded-xl bg-brand-500 p-4 text-white">
                <span class="font-semibold">Sisa yang harus dibayar</span>
                <span class="text-2xl font-bold tabular-nums">{{ rupiah($bill['due']) }}</span>
            </div>
            @if ($bill['paid'] > $bill['total'])
                <p class="mt-2 text-sm text-amber-700">Pembayaran di muka melebihi total tagihan sebesar {{ rupiah($bill['paid'] - $bill['total']) }}.</p>
            @endif
        </section>

        {{-- Pembayaran --}}
        <aside class="lg:col-span-2">
            <form method="POST" action="{{ route('checkouts.store', $stay) }}" class="card space-y-4 p-5 lg:sticky lg:top-24" x-data="{ due: {{ $bill['due'] }} }">
                @csrf
                <h3 class="text-base font-bold text-slate-900">Pembayaran</h3>

                @if ($bill['due'] > 0)
                    <x-payment-fields :methods="$methods" amount="due" />
                @else
                    <input type="hidden" name="payment_method" value="tunai">
                    <p class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">Tagihan sudah lunas. Tidak ada pembayaran tambahan.</p>
                @endif

                <p class="text-xs text-slate-500">Setelah cekout, kamar berstatus <strong>Dibersihkan</strong> dan masuk antrian housekeeping.</p>

                <button type="submit" class="btn-primary w-full text-base"><x-icon name="arrow-out" /> Proses Cekout</button>
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('stay-services.index', ['stay' => $stay->id]) }}" class="btn-secondary">+ Layanan</a>
                    <a href="{{ route('stays.invoice', $stay) }}" target="_blank" class="btn-secondary">Pratinjau</a>
                </div>
            </form>
        </aside>
    </div>
</x-app-layout>
