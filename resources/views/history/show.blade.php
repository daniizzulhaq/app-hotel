<x-app-layout :title="'Transaksi '.$stay->code">
    <a href="{{ route('history.index') }}" class="mb-4 inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700">
        <x-icon name="chevron-left" class="h-4 w-4" /> Riwayat
    </a>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-5">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge :tone="$stay->isTransit() ? 'violet' : 'brand'">{{ $stay->type->label() }}</x-badge>
                @if ($stay->status === \App\Enums\StayStatus::Aktif)<x-badge tone="emerald">Aktif</x-badge>@else<x-badge>Selesai</x-badge>@endif
            </div>
            <h2 class="mt-2 text-xl font-bold text-slate-900"><a href="{{ route('guests.show', $stay->guest) }}" class="hover:underline">{{ $stay->guest->name }}</a></h2>
            <p class="text-sm text-slate-500">{{ $stay->guest->phone ?? 'Tanpa no. HP' }}</p>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Kamar</dt><dd class="font-semibold">{{ $stay->room->number }} · {{ $stay->room->roomType->name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Durasi</dt><dd>{{ $stay->duration }} {{ $stay->type->unit() }}{{ $stay->transitPackage ? ' (Paket '.$stay->transitPackage->name.')' : '' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Cekin</dt><dd>{{ tanggal_jam($stay->checked_in_at) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Jadwal cekout</dt><dd>{{ tanggal_jam($stay->planned_checkout_at) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Cekout</dt><dd>{{ $stay->checked_out_at ? tanggal_jam($stay->checked_out_at) : '-' }}</dd></div>
                @if ($stay->booking)<div class="flex justify-between gap-3"><dt class="text-slate-500">Booking</dt><dd class="font-mono text-xs">{{ $stay->booking->code }}</dd></div>@endif
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Dibuat oleh</dt><dd>{{ $stay->creator->name }}</dd></div>
            </dl>
            <div class="mt-5 grid gap-2">
                @if ($stay->status === \App\Enums\StayStatus::Aktif)
                    <a href="{{ route('stays.payment', $stay) }}" class="btn-secondary">Pembayaran / Bayar sisa</a>
                    <a href="{{ route('checkouts.show', $stay) }}" class="btn-primary"><x-icon name="arrow-out" /> Cekout</a>
                    <a href="{{ route('stays.receipt', $stay) }}" class="btn-secondary">Cetak bukti cekin</a>
                @else
                    <a href="{{ route('stays.invoice', $stay) }}" class="btn-primary">Cetak ulang {{ $stay->isTransit() ? 'struk' : 'invoice' }}</a>
                    <a href="{{ route('stays.invoice.pdf', $stay) }}" class="btn-secondary">Unduh PDF</a>
                @endif
            </div>
        </section>

        <div class="space-y-6 lg:col-span-2">
            <section class="card p-5">
                <h3 class="mb-3 text-base font-bold text-slate-900">Rincian</h3>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between py-2"><dt>Harga {{ $stay->isTransit() ? 'sewa' : 'kamar' }}</dt><dd class="tabular-nums">{{ rupiah($stay->room_price) }}</dd></div>
                    @foreach ($stay->services as $item)
                        <div class="flex justify-between py-2"><dt class="text-slate-600">{{ $item->service->name }} × {{ $item->qty }}</dt><dd class="tabular-nums">{{ rupiah($item->subtotal) }}</dd></div>
                    @endforeach
                    @if ($stay->extra_hour_fee)<div class="flex justify-between py-2"><dt>Jam tambahan ({{ $stay->extra_hours }} jam)</dt><dd class="tabular-nums">{{ rupiah($stay->extra_hour_fee) }}</dd></div>@endif
                    @if ($stay->late_fee)<div class="flex justify-between py-2"><dt>Denda telat</dt><dd class="tabular-nums">{{ rupiah($stay->late_fee) }}</dd></div>@endif
                    @if ($stay->tax)<div class="flex justify-between py-2"><dt>Pajak</dt><dd class="tabular-nums">{{ rupiah($stay->tax) }}</dd></div>@endif
                    @if ($stay->service_charge)<div class="flex justify-between py-2"><dt>Service</dt><dd class="tabular-nums">{{ rupiah($stay->service_charge) }}</dd></div>@endif
                    @if ($stay->checkout_extension_fee)<div class="flex justify-between py-2"><dt>Perpanjangan cekout {{ $stay->checkout_extension_hours }} jam</dt><dd class="tabular-nums">{{ rupiah($stay->checkout_extension_fee) }}</dd></div>@endif
                    @if ($stay->discount_amount)<div class="flex justify-between py-2 text-emerald-700"><dt>Diskon</dt><dd class="tabular-nums">− {{ rupiah($stay->discount_amount) }}</dd></div>@endif
                    <div class="flex justify-between py-2 text-base font-bold"><dt>Total{{ $stay->status === \App\Enums\StayStatus::Aktif ? ' (estimasi)' : '' }}</dt><dd class="tabular-nums">{{ rupiah($stay->total) }}</dd></div>
                </dl>
            </section>

            <section class="card overflow-hidden">
                <h3 class="px-5 pt-5 text-base font-bold text-slate-900">Pembayaran</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Waktu</th><th>Metode</th><th>Keterangan</th><th>Diterima oleh</th><th class="text-right">Jumlah</th></tr></thead>
                        <tbody>
                            @forelse ($stay->payments->sortBy('paid_at') as $payment)
                                <tr>
                                    <td class="whitespace-nowrap">{{ tanggal_jam($payment->paid_at) }}</td>
                                    <td>{{ $payment->method->label() }}</td>
                                    <td>{{ $payment->booking_id ? 'DP booking' : 'Pembayaran stay' }}</td>
                                    <td>{{ $payment->receiver->name }}</td>
                                    <td class="text-right font-semibold tabular-nums">{{ rupiah($payment->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada pembayaran.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot><tr><td colspan="4" class="px-4 py-3 text-right font-bold">Total dibayar</td><td class="px-4 py-3 text-right font-bold tabular-nums">{{ rupiah($stay->payments->sum('amount')) }}</td></tr></tfoot>
                    </table>
                </div>
            </section>

            @if ($stay->cleanings->isNotEmpty())
                <section class="card p-5">
                    <h3 class="mb-3 text-base font-bold text-slate-900">Housekeeping</h3>
                    @foreach ($stay->cleanings as $cleaning)
                        <p class="text-sm text-slate-600">{{ $cleaning->status->label() }}{{ $cleaning->user ? ' · '.$cleaning->user->name : '' }}
                            {{ $cleaning->finished_at ? '· selesai '.tanggal_jam($cleaning->finished_at) : '' }}</p>
                    @endforeach
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
