<x-app-layout :title="'Kamar '.$room->number">
    <a href="{{ route('board.index') }}" class="mb-4 inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700">
        <x-icon name="chevron-left" class="h-4 w-4" /> Kembali ke status kamar
    </a>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Info kamar --}}
        <section class="card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-3xl font-bold text-slate-900">{{ $room->number }}</p>
                    <p class="text-sm text-slate-500">{{ $room->roomType->name }} · Lantai {{ $room->floor }}</p>
                </div>
                <span class="rounded-lg px-2.5 py-1 text-xs font-bold {{ $room->status->badgeClasses() }}">{{ $room->status->label() }}</span>
            </div>

            <dl class="mt-5 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Harga / malam</dt><dd class="font-semibold tabular-nums">{{ rupiah($room->roomType->price_per_night) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Transit / jam</dt><dd class="font-semibold tabular-nums">{{ rupiah($room->roomType->transit_price_per_hour) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Jam tambahan</dt><dd class="font-semibold tabular-nums">{{ rupiah($room->roomType->extra_hour_price) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Kapasitas</dt><dd class="font-semibold">{{ $room->roomType->capacity }} orang</dd></div>
            </dl>

            @if ($room->roomType->activeTransitPackages->isNotEmpty())
                <h4 class="mt-5 mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Paket Transit</h4>
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($room->roomType->activeTransitPackages as $package)
                        <div class="rounded-xl bg-violet-50 p-2 text-center">
                            <p class="text-xs font-semibold text-violet-700">{{ $package->name }}</p>
                            <p class="text-sm font-bold tabular-nums text-slate-900">{{ rupiah($package->price) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Tamu saat ini --}}
        <section class="card p-5 lg:col-span-2">
            <h3 class="mb-4 text-base font-bold text-slate-900">Tamu Saat Ini</h3>

            @if ($stay)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-lg font-bold text-slate-900">{{ $stay->guest->name }}</span>
                    <span @class(['rounded-md px-2 py-0.5 text-xs font-bold',
                                  'bg-violet-600 text-white' => $stay->isTransit(),
                                  'bg-brand-100 text-brand-700' => ! $stay->isTransit()])>
                        {{ $stay->type->label() }}
                    </span>
                    @if ($stay->isTransit())
                        <span x-data="countdown('{{ $stay->planned_checkout_at->toIso8601String() }}', {{ (int) $warnMinutes }})"
                              :class="classes" x-text="text" class="rounded-md px-2 py-0.5 text-xs font-bold tabular-nums"></span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ $stay->code }} · {{ $stay->guest->phone ?? 'Tanpa no. HP' }}</p>

                <dl class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Cekin</dt>
                        <dd class="font-semibold">{{ tanggal_jam($stay->checked_in_at) }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Rencana cekout</dt>
                        <dd class="font-semibold">{{ tanggal_jam($stay->planned_checkout_at) }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Durasi</dt>
                        <dd class="font-semibold">
                            {{ $stay->duration }} {{ $stay->type->unit() }}
                            @if ($stay->transitPackage) <span class="text-slate-500">(Paket {{ $stay->transitPackage->name }})</span> @endif
                        </dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Harga kamar · Dibayar di muka</dt>
                        <dd class="font-semibold tabular-nums">{{ rupiah($stay->room_price) }} · {{ rupiah($stay->down_payment) }}</dd>
                    </div>
                </dl>

                @if ($stay->services->isNotEmpty())
                    <h4 class="mt-5 mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Layanan</h4>
                    <ul class="divide-y divide-slate-100 rounded-xl border border-slate-100 text-sm">
                        @foreach ($stay->services as $item)
                            <li class="flex justify-between px-3 py-2">
                                <span>{{ $item->service->name }} × {{ $item->qty }}</span>
                                <span class="font-semibold tabular-nums">{{ rupiah($item->subtotal) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="{{ route('stays.payment', $stay) }}" class="btn-secondary">Pembayaran / Bayar sisa</a>
                    <a href="{{ route('checkouts.show', $stay) }}" class="btn-primary"><x-icon name="arrow-out" /> Cekout</a>
                    <a href="{{ route('stay-services.index', ['stay' => $stay->id]) }}" class="btn-secondary"><x-icon name="plus-circle" /> Layanan</a>
                    @if ($stay->isTransit())
                        <a href="{{ route('transits.index') }}" class="btn-secondary"><x-icon name="bolt" /> Perpanjang / Ubah</a>
                    @else
                        <a href="{{ route('checkouts.show', $stay) }}" class="btn-secondary"><x-icon name="calendar-days" /> Ubah jadwal cekout</a>
                    @endif
                    <a href="{{ route('stays.receipt', $stay) }}" class="btn-secondary">Cetak bukti</a>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
                    Kamar tidak sedang ditempati.
                    @if ($room->status === \App\Enums\RoomStatus::Tersedia)
                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                            <a href="{{ route('checkins.create', ['room' => $room->id]) }}" class="btn-primary"><x-icon name="arrow-in" /> Cekin Menginap</a>
                            <a href="{{ route('transits.create', ['room' => $room->id]) }}" class="btn bg-violet-600 text-white hover:bg-violet-700 focus:ring-violet-500"><x-icon name="bolt" /> Transit</a>
                        </div>
                    @elseif ($room->status === \App\Enums\RoomStatus::Dipesan)
                        <p class="mt-2">Kamar dipesan untuk tamu booking hari ini.</p>
                        <a href="{{ route('bookings.index', ['date' => today()->toDateString()]) }}" class="btn-secondary mt-3">Lihat booking hari ini</a>
                    @elseif ($room->status === \App\Enums\RoomStatus::Dibersihkan)
                        <p class="mt-2">Menunggu housekeeping selesai membersihkan.</p>
                        <div class="mx-auto mt-4 max-w-xs">
                            <x-room-clean-action :room="$room" />
                        </div>
                    @endif
                </div>
            @endif
        </section>

        {{-- Booking mendatang --}}
        <section class="card p-5 lg:col-span-1">
            <h3 class="mb-3 text-base font-bold text-slate-900">Booking Mendatang</h3>
            <ul class="space-y-2">
                @forelse ($room->upcomingBookings as $booking)
                    <li class="rounded-xl bg-indigo-50 p-3 text-sm">
                        <p class="font-semibold text-slate-900">{{ $booking->guest->name }}</p>
                        <p class="text-xs text-slate-600">{{ tanggal($booking->check_in_date, 'j M') }} – {{ tanggal($booking->check_out_date, 'j M Y') }} · {{ $booking->code }}</p>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada booking.</li>
                @endforelse
            </ul>
        </section>

        {{-- Riwayat terakhir --}}
        <section class="card p-5 lg:col-span-2">
            <h3 class="mb-3 text-base font-bold text-slate-900">5 Tamu Terakhir</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wider text-slate-400">
                        <tr><th class="py-2 pr-3">Kode</th><th class="py-2 pr-3">Tamu</th><th class="py-2 pr-3">Tipe</th><th class="py-2 pr-3">Cekin</th><th class="py-2 text-right">Total</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentStays as $recent)
                            <tr>
                                <td class="py-2 pr-3 font-mono text-xs">{{ $recent->code }}</td>
                                <td class="py-2 pr-3">{{ $recent->guest->name }}</td>
                                <td class="py-2 pr-3">{{ $recent->type->label() }}</td>
                                <td class="py-2 pr-3 whitespace-nowrap">{{ tanggal_jam($recent->checked_in_at) }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $recent->status === \App\Enums\StayStatus::Selesai ? rupiah($recent->total) : 'Aktif' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada riwayat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
