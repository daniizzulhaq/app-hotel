<x-app-layout :title="$guest->name">
    <a href="{{ route('guests.index') }}" class="mb-4 inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700">
        <x-icon name="chevron-left" class="h-4 w-4" /> Buku Tamu
    </a>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-5">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xl font-bold text-brand-700">{{ mb_strtoupper(mb_substr($guest->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <h2 class="truncate text-lg font-bold text-slate-900">{{ $guest->name }}</h2>
                    <p class="text-sm text-slate-500">Tamu sejak {{ tanggal($guest->created_at) }}</p>
                </div>
            </div>
            <dl class="mt-5 space-y-3 text-sm">
                <div><dt class="text-xs text-slate-500">No. HP</dt><dd class="font-medium">{{ $guest->phone ?? '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Identitas</dt><dd class="font-medium">{{ $guest->id_type ? $guest->id_type->value.' · '.$guest->id_number : '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Alamat</dt><dd class="font-medium">{{ $guest->address ?? '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Jumlah tamu</dt><dd class="font-medium">{{ $guest->guest_count }} orang</dd></div>
            </dl>
            <div class="mt-5 grid grid-cols-2 gap-2">
                <div class="rounded-xl bg-brand-50 p-3">
                    <p class="text-xs text-brand-700">Menginap</p>
                    <p class="text-lg font-bold">{{ $summary->get('menginap')?->jumlah ?? 0 }}×</p>
                </div>
                <div class="rounded-xl bg-violet-50 p-3">
                    <p class="text-xs text-violet-700">Transit</p>
                    <p class="text-lg font-bold">{{ $summary->get('transit')?->jumlah ?? 0 }}×</p>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('guests.edit', $guest) }}" class="btn-secondary flex-1">Ubah</a>
                <a href="{{ route('checkins.create', ['guest' => $guest->id]) }}" class="btn-primary flex-1">Cekin</a>
                <a href="{{ route('transits.create', ['guest' => $guest->id]) }}" class="btn flex-1 bg-violet-600 text-white hover:bg-violet-700 focus:ring-violet-500">Transit</a>
            </div>
        </section>

        <div class="space-y-6 lg:col-span-2">
            <section class="card overflow-hidden">
                <h3 class="px-5 pt-5 text-base font-bold text-slate-900">Riwayat Menginap & Transit</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Kode</th><th>Jenis</th><th>Kamar</th><th>Cekin</th><th>Cekout</th><th class="text-right">Total</th></tr></thead>
                        <tbody>
                            @forelse ($stays as $stay)
                                <tr>
                                    <td><a href="{{ route('history.show', $stay) }}" class="link font-mono text-xs">{{ $stay->code }}</a><a href="{{ route('stays.invoice', $stay) }}" class="mt-1 block text-xs font-semibold text-brand-600">{{ $stay->invoice_group ? 'Invoice gabungan' : 'Invoice' }}</a></td>
                                    <td><x-badge :tone="$stay->isTransit() ? 'violet' : 'brand'">{{ $stay->type->label() }} · {{ $stay->duration }} {{ $stay->type->unit() }}</x-badge></td>
                                    <td>{{ $stay->room->number }} <span class="text-xs text-slate-400">{{ $stay->room->roomType->name }}</span></td>
                                    <td class="whitespace-nowrap">{{ tanggal_jam($stay->checked_in_at) }}</td>
                                    <td class="whitespace-nowrap">{!! $stay->checked_out_at ? e(tanggal_jam($stay->checked_out_at)) : '<span class="font-semibold text-emerald-600">Masih aktif</span>' !!}</td>
                                    <td class="text-right tabular-nums">{{ rupiah($stay->total) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada riwayat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4">{{ $stays->links() }}</div>
            </section>

            <section class="card p-5">
                <h3 class="mb-3 text-base font-bold text-slate-900">Booking</h3>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($bookings as $booking)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span><span class="font-mono text-xs">{{ $booking->code }}</span> · Kamar {{ $booking->room->number }} ·
                                {{ tanggal($booking->check_in_date, 'j M') }} – {{ tanggal($booking->check_out_date, 'j M Y') }}</span>
                            <span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ $booking->status->badgeClasses() }}">{{ $booking->status->label() }}</span>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">Belum pernah booking.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>
