<x-app-layout title="Transit">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <p class="flex-1 text-sm text-slate-500">
            {{ $stays->total() }} transit aktif ·
            <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>normal</span>
            <span class="ml-2 inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>≤ {{ $warnMinutes }} menit</span>
            <span class="ml-2 inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-rose-600"></span>waktu habis</span>
        </p>
        <a href="{{ route('transits.create') }}" class="btn-primary bg-violet-600 hover:bg-violet-700 focus:ring-violet-500"><x-icon name="bolt" /> Transit Baru</a>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($stays as $stay)
            @php
                $type = $stay->room->roomType;
                $paid = $stay->down_payment;
                $estimateNight = $type->price_per_night;
                $estimateTotal = $estimateNight + (int) round($estimateNight * $taxPercent / 100) + (int) round($estimateNight * $servicePercent / 100);
            @endphp
            <div class="card overflow-hidden"
                 x-data="countdown('{{ $stay->planned_checkout_at->toIso8601String() }}', {{ (int) $warnMinutes }})">
                <div class="h-1.5 w-full" :class="{ 'bg-emerald-500': state === 'ok', 'bg-amber-500': state === 'warn', 'bg-rose-600': state === 'over' }"></div>
                <div class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-3xl font-bold text-slate-900">{{ $stay->room->number }}</p>
                            <p class="text-xs text-slate-500">{{ $type->name }} · {{ $stay->code }}</p>
                        </div>
                        <div class="text-right">
                            <p class="rounded-xl px-3 py-1.5 text-lg font-bold tabular-nums" :class="classes" x-text="text"></p>
                            <p class="mt-1 text-xs text-slate-500">s/d {{ $stay->planned_checkout_at->format('H:i') }}</p>
                        </div>
                    </div>

                    <div class="mt-3 text-sm">
                        <p class="font-semibold text-slate-800">{{ $stay->guest->name }}</p>
                        <p class="text-slate-500">{{ $stay->guest->phone ?? 'Tanpa no. HP' }}</p>
                        <p class="mt-1 text-slate-600">Masuk {{ $stay->checked_in_at->format('H:i') }} · {{ $stay->duration }} jam
                            {{ $stay->transitPackage ? '(Paket '.$stay->transitPackage->name.')' : '(manual)' }} · dibayar {{ rupiah($paid) }}</p>
                        @if ($stay->services->isNotEmpty())
                            <p class="text-slate-600">Layanan: {{ rupiah($stay->services->sum('subtotal')) }}</p>
                        @endif
                        <p x-show="state === 'over'" x-cloak class="mt-1 font-semibold text-rose-600">
                            Jam tambahan {{ rupiah($type->extra_hour_price) }}/jam (dibulatkan ke atas).
                        </p>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2" x-data="{ extend: false, convert: false }">
                        <button type="button" class="btn-secondary" @click="extend = true">Perpanjang</button>
                        <a href="{{ route('checkouts.show', $stay) }}" class="btn-primary"><x-icon name="arrow-out" /> Cekout</a>
                        <a href="{{ route('stay-services.index', ['stay' => $stay->id]) }}" class="btn-secondary">+ Layanan</a>
                        <button type="button" class="btn-secondary" @click="convert = true">Ke Menginap</button>

                        {{-- Modal perpanjang --}}
                        <template x-teleport="body">
                            <div x-show="extend" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" @keydown.escape.window="extend = false">
                                <div class="absolute inset-0 bg-slate-900/50" @click="extend = false"></div>
                                <form method="POST" action="{{ route('transits.extend', $stay) }}" class="relative max-h-[92vh] w-full max-w-md space-y-4 overflow-y-auto rounded-t-3xl bg-white p-6 shadow-xl sm:rounded-2xl"
                                      x-data="{ mode: 'paket', packageId: null, hours: 1, packages: @js($type->activeTransitPackages->map->only(['id', 'name', 'hours', 'price'])->values()), hourly: {{ $type->transit_price_per_hour }},
                                                get price() { if (this.mode === 'paket') { const p = this.packages.find(p => p.id === Number(this.packageId)); return p ? p.price : 0 } return (Number(this.hours) || 0) * this.hourly } }">
                                    @csrf
                                    <h3 class="text-lg font-bold text-slate-900">Perpanjang transit kamar {{ $stay->room->number }}</h3>
                                    <div class="flex rounded-xl bg-slate-100 p-1">
                                        <label class="flex-1 cursor-pointer"><input type="radio" name="mode" value="paket" x-model="mode" class="peer sr-only"><span class="flex min-h-[40px] items-center justify-center rounded-lg text-sm font-semibold text-slate-500 peer-checked:bg-white peer-checked:text-violet-700 peer-checked:shadow-sm">Paket</span></label>
                                        <label class="flex-1 cursor-pointer"><input type="radio" name="mode" value="manual" x-model="mode" class="peer sr-only"><span class="flex min-h-[40px] items-center justify-center rounded-lg text-sm font-semibold text-slate-500 peer-checked:bg-white peer-checked:text-violet-700 peer-checked:shadow-sm">Tambah Jam</span></label>
                                    </div>
                                    <div x-show="mode === 'paket'" class="grid grid-cols-3 gap-2">
                                        <template x-for="p in packages" :key="p.id">
                                            <label class="cursor-pointer">
                                                <input type="radio" name="transit_package_id" :value="p.id" x-model="packageId" class="peer sr-only">
                                                <span class="flex flex-col rounded-xl border-2 border-slate-200 p-2 text-center peer-checked:border-violet-500 peer-checked:bg-violet-50">
                                                    <span class="text-sm font-bold" x-text="p.name"></span><span class="text-xs tabular-nums" x-text="rupiah(p.price)"></span>
                                                </span>
                                            </label>
                                        </template>
                                    </div>
                                    <div x-show="mode === 'manual'">
                                        <x-input-label value="Tambah berapa jam" />
                                        <input type="number" name="hours" min="1" max="24" x-model.number="hours" class="form-input" :disabled="mode !== 'manual'">
                                        <p class="mt-1 text-xs text-slate-500">{{ rupiah($type->transit_price_per_hour) }}/jam</p>
                                    </div>
                                    <div class="flex items-center justify-between rounded-xl bg-violet-50 p-3"><span class="text-sm text-violet-700">Bayar selisih</span><span class="text-lg font-bold tabular-nums" x-text="rupiah(price)"></span></div>
                                    <x-payment-fields :methods="$methods" amount="price" />
                                    <div class="flex gap-2"><button type="button" class="btn-secondary flex-1" @click="extend = false">Batal</button><button class="btn-primary flex-1" :disabled="price <= 0">Perpanjang</button></div>
                                </form>
                            </div>
                        </template>

                        {{-- Modal ubah ke menginap --}}
                        <template x-teleport="body">
                            <div x-show="convert" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" @keydown.escape.window="convert = false">
                                <div class="absolute inset-0 bg-slate-900/50" @click="convert = false"></div>
                                <form method="POST" action="{{ route('transits.convert', $stay) }}" class="relative w-full max-w-md space-y-4 rounded-t-3xl bg-white p-6 shadow-xl sm:rounded-2xl"
                                      x-data="{ nights: 1, price: {{ $estimateNight }}, total1: {{ $estimateTotal }}, paid: {{ $paid }} }">
                                    @csrf
                                    <h3 class="text-lg font-bold text-slate-900">Ubah kamar {{ $stay->room->number }} ke menginap</h3>
                                    <p class="text-sm text-slate-600">Harga disesuaikan ke tarif per malam ({{ rupiah($estimateNight) }}). Uang transit yang sudah dibayar (<strong>{{ rupiah($paid) }}</strong>) dihitung sebagai DP.</p>
                                    <div>
                                        <x-input-label value="Jumlah malam" />
                                        <input type="number" name="nights" min="1" max="60" x-model.number="nights" class="form-input" required>
                                    </div>
                                    <dl class="space-y-1 rounded-xl bg-slate-50 p-3 text-sm">
                                        <div class="flex justify-between"><dt>Estimasi total (+pajak & service)</dt><dd class="font-semibold tabular-nums" x-text="rupiah(total1 * nights)"></dd></div>
                                        <div class="flex justify-between text-emerald-700"><dt>DP dari transit</dt><dd class="tabular-nums">− {{ rupiah($paid) }}</dd></div>
                                        <div class="flex justify-between font-bold"><dt>Sisa saat cekout</dt><dd class="tabular-nums" x-text="rupiah(Math.max(0, total1 * nights - paid))"></dd></div>
                                    </dl>
                                    <div class="flex gap-2"><button type="button" class="btn-secondary flex-1" @click="convert = false">Batal</button><button class="btn-primary flex-1">Ubah ke Menginap</button></div>
                                </form>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center md:col-span-2 xl:col-span-3">
                <x-icon name="bolt" class="mx-auto mb-3 h-12 w-12 text-slate-300" />
                <p class="font-semibold text-slate-700">Tidak ada transit aktif</p>
                <a href="{{ route('transits.create') }}" class="btn-primary mt-4">Mulai Transit</a>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $stays->links() }}</div>
</x-app-layout>
