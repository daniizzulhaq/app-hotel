<x-app-layout title="Cekout">
    <x-checkout-refresh :at="$nextCheckoutAt" />
    @php $filtered = request()->filled('q') || request()->filled('type'); @endphp
    <p class="mb-3 text-sm font-semibold text-brand-700">{{ $stays->total() }} tamu menunggu cekout{{ $filtered ? ' sesuai filter' : '' }}</p>
    <p class="mb-4 text-sm text-slate-500">Daftar ini berisi tamu yang jadwal cekoutnya sudah tiba atau dipindahkan lebih awal dari menu Cekin. Operator tetap perlu memproses cekout.</p>
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <x-search-bar :action="route('checkouts.index')" placeholder="Cari kamar, nama tamu, atau kode…" class="flex-1">
            <select name="type" class="form-input w-auto" aria-label="Jenis sewa">
                <option value="">Semua jenis</option>
                @foreach (\App\Enums\StayType::cases() as $t)
                    <option value="{{ $t->value }}" @selected($type === $t)>{{ $t->label() }}</option>
                @endforeach
            </select>
        </x-search-bar>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($stays as $stay)
            @php $overdue = $stay->planned_checkout_at->isPast(); @endphp
            <div @class(['card flex flex-col p-4', 'border-l-4 border-l-violet-500' => $stay->isTransit(), 'border-l-4 border-l-rose-500' => ! $stay->isTransit() && $overdue])>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-2xl font-bold text-slate-900">{{ $stay->room->number }}</p>
                        <p class="text-xs text-slate-500">{{ $stay->room->roomType->name }} · {{ $stay->code }}</p>
                    </div>
                    <x-badge :tone="$stay->isTransit() ? 'violet' : 'brand'">{{ $stay->type->label() }}</x-badge>
                </div>
                <p class="mt-3 font-semibold text-slate-800">{{ $stay->guest->name }}</p>
                <p class="text-sm text-slate-500">Cekin {{ tanggal_jam($stay->checked_in_at) }}</p>
                <div class="mt-1 text-sm">
                    @if ($stay->isTransit())
                        <span x-data="countdown('{{ $stay->planned_checkout_at->toIso8601String() }}', {{ (int) $warnMinutes }})" :class="classes" x-text="text"
                              class="inline-block rounded-md px-2 py-0.5 text-xs font-bold tabular-nums"></span>
                    @else
                        <span @class(['font-semibold', 'text-rose-600' => $overdue, 'text-slate-700' => ! $overdue])>
                            Jadwal cekout {{ tanggal_jam($stay->planned_checkout_at) }}{{ $overdue ? ' (terlambat)' : '' }}
                        </span>
                    @endif
                </div>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('stay-services.index', ['stay' => $stay->id]) }}" class="btn-secondary flex-1">Layanan</a>
                    <a href="{{ route('checkouts.show', $stay) }}" class="btn-primary flex-1"><x-icon name="arrow-out" /> Cekout</a>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center sm:col-span-2 xl:col-span-3">
                <x-icon name="check-circle" class="mx-auto mb-3 h-12 w-12 text-emerald-400" />
                <p class="font-semibold text-slate-700">{{ $filtered ? 'Tamu tidak ditemukan' : 'Belum ada tamu menunggu cekout' }}</p>
                <p class="text-sm text-slate-500">{{ $filtered ? 'Tidak ada tamu menunggu cekout yang sesuai pencarian atau jenis sewa yang dipilih.' : 'Tamu tetap berada di menu Cekin sampai jadwal cekout tiba. Untuk pulang lebih awal, pilih Pindahkan ke Cekout di menu Cekin.' }}</p>
                @if ($filtered)
                    <a href="{{ route('checkouts.index') }}" class="btn-primary mt-4">Tampilkan semua tamu menunggu cekout</a>
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $stays->links() }}</div>
</x-app-layout>
