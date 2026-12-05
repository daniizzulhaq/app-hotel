<x-app-layout title="Layanan Tamu">
    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Pilih tamu aktif --}}
        <section class="card p-5">
            <h2 class="mb-3 text-base font-bold text-slate-900">Tamu aktif</h2>
            <div class="space-y-2">
                @forelse ($activeStays as $stay)
                    <a href="{{ route('stay-services.index', ['stay' => $stay->id]) }}"
                       @class(['flex min-h-touch items-center gap-3 rounded-xl border-2 p-3 transition',
                               'border-brand-500 bg-brand-50' => $selected?->id === $stay->id,
                               'border-slate-100 hover:border-slate-200' => $selected?->id !== $stay->id])>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 font-bold text-slate-700">{{ $stay->room->number }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $stay->guest->name }}</span>
                            <span class="block text-xs text-slate-500">{{ $stay->code }}</span>
                        </span>
                        <x-badge :tone="$stay->isTransit() ? 'violet' : 'brand'">{{ $stay->type->label() }}</x-badge>
                    </a>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">Tidak ada tamu aktif.</p>
                @endforelse
            </div>
        </section>

        <div class="space-y-6 lg:col-span-2">
            @if ($selected)
                <form method="POST" action="{{ route('stay-services.store') }}" class="card space-y-4 p-5"
                      x-data="{ services: @js($services), serviceId: '{{ old('service_id') }}', qty: {{ (int) old('qty', 1) }},
                                get price() { const s = this.services.find(s => s.id === Number(this.serviceId)); return s ? s.price : 0 } }">
                    @csrf
                    <input type="hidden" name="stay_id" value="{{ $selected->id }}">
                    <h2 class="text-base font-bold text-slate-900">Tambah layanan · Kamar {{ $selected->room->number }} ({{ $selected->guest->name }})</h2>

                    <div>
                        <x-input-label value="Layanan" />
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach ($services as $service)
                                <label class="cursor-pointer">
                                    <input type="radio" name="service_id" value="{{ $service->id }}" x-model="serviceId" class="peer sr-only">
                                    <span class="flex h-full flex-col rounded-xl border-2 border-slate-200 p-3 peer-checked:border-brand-500 peer-checked:bg-brand-50">
                                        <span class="text-sm font-semibold text-slate-800">{{ $service->name }}</span>
                                        <span class="text-xs tabular-nums text-slate-500">{{ rupiah($service->price) }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('service_id')" />
                    </div>

                    <div class="flex flex-wrap items-end gap-4">
                        <div>
                            <x-input-label for="qty" value="Jumlah" />
                            <div class="flex items-center gap-2">
                                <button type="button" class="btn-secondary w-12 px-0 text-lg" @click="qty = Math.max(1, qty - 1)" aria-label="Kurangi">−</button>
                                <input id="qty" type="number" name="qty" min="1" max="100" x-model.number="qty" class="form-input w-20 text-center font-bold" required>
                                <button type="button" class="btn-secondary w-12 px-0 text-lg" @click="qty = Math.min(100, qty + 1)" aria-label="Tambah">+</button>
                            </div>
                            <x-input-error :messages="$errors->get('qty')" />
                        </div>
                        <div class="rounded-xl bg-slate-50 px-4 py-2">
                            <p class="text-xs text-slate-500">Subtotal</p>
                            <p class="text-lg font-bold tabular-nums" x-text="rupiah(price * qty)"></p>
                        </div>
                        <button type="submit" class="btn-primary ml-auto" :disabled="!serviceId">Tambahkan</button>
                    </div>
                    <p class="text-xs text-slate-500">Layanan ditagihkan saat cekout.</p>
                </form>

                <section class="card overflow-hidden">
                    <h3 class="px-5 pt-5 text-base font-bold text-slate-900">Layanan yang sudah ditambahkan</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="table">
                            <thead><tr><th>Layanan</th><th class="text-center">Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th><th>Waktu</th><th></th></tr></thead>
                            <tbody>
                                @forelse ($selected->services as $item)
                                    <tr>
                                        <td class="font-medium">{{ $item->service->name }}</td>
                                        <td class="text-center">{{ $item->qty }}</td>
                                        <td class="text-right tabular-nums">{{ rupiah($item->price) }}</td>
                                        <td class="text-right font-semibold tabular-nums">{{ rupiah($item->subtotal) }}</td>
                                        <td class="whitespace-nowrap text-xs text-slate-500">{{ tanggal_jam($item->created_at) }}</td>
                                        <td class="text-right">
                                            <x-confirm-form :action="route('stay-services.destroy', $item)" :title="'Hapus '.$item->service->name.'?'" confirm="Hapus">Hapus</x-confirm-form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada layanan.</td></tr>
                                @endforelse
                            </tbody>
                            @if ($selected->services->isNotEmpty())
                                <tfoot><tr><td colspan="3" class="px-4 py-3 text-right font-bold">Total layanan</td><td class="px-4 py-3 text-right font-bold tabular-nums">{{ rupiah($selected->services->sum('subtotal')) }}</td><td colspan="2"></td></tr></tfoot>
                            @endif
                        </table>
                    </div>
                    <div class="flex justify-end border-t border-slate-100 p-4">
                        <a href="{{ route('checkouts.show', $selected) }}" class="btn-secondary"><x-icon name="arrow-out" /> Ke Cekout</a>
                    </div>
                </section>
            @else
                <div class="card p-10 text-center">
                    <x-icon name="plus-circle" class="mx-auto mb-3 h-12 w-12 text-slate-300" />
                    <p class="font-semibold text-slate-700">Pilih tamu aktif</p>
                    <p class="text-sm text-slate-500">Pilih kamar di sebelah kiri untuk menambahkan layanan (berlaku untuk menginap & transit).</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
