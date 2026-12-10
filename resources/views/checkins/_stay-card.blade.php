@php $isPaid = $bill['due'] === 0; @endphp
<article @class([
    'min-w-0 overflow-hidden rounded-2xl border bg-white shadow-sm',
    'border-emerald-200' => $isPaid,
    'border-rose-200' => ! $isPaid,
])>
    <div @class([
        'flex flex-wrap items-center justify-between gap-2 px-2 py-3 text-white sm:px-4',
        'bg-emerald-600' => $isPaid,
        'bg-rose-600' => ! $isPaid,
    ])>
        <h3 class="text-sm font-bold sm:text-lg">Kamar {{ $stay->room->number }}</h3>
        <span class="min-w-0 break-all font-mono text-[10px] sm:text-xs">{{ $stay->code }}</span>
    </div>
    <div class="space-y-3 p-2 sm:p-4">
        <div class="flex flex-wrap items-start gap-2 sm:gap-3">
            <span @class([
                'hidden h-10 w-10 shrink-0 items-center justify-center rounded-full sm:flex',
                'bg-emerald-50 text-emerald-600' => $isPaid,
                'bg-rose-50 text-rose-600' => ! $isPaid,
            ])><x-icon name="user" /></span>
            <div class="min-w-0 flex-1">
                <a href="{{ route('guests.show', $stay->guest_id) }}" class="break-words text-sm font-bold text-slate-900 sm:text-base">{{ $stay->guest->name }}</a>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">{{ $stay->room->roomType->name }} · {{ $stay->duration }} {{ $stay->type->unit() }}</p>
            </div>
            <span class="shrink-0 rounded-full bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600">{{ $stay->isTransit() ? 'Transit' : 'Full Day' }}</span>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
            <span class="break-words font-bold tabular-nums {{ $isPaid ? 'text-emerald-600' : 'text-rose-600' }}">{{ rupiah($bill['total']) }}</span>
            <span class="rounded-lg px-2 py-1 text-xs font-semibold {{ $isPaid ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $isPaid ? 'Lunas' : 'Belum lunas · sisa '.rupiah($bill['due']) }}</span>
        </div>
        <dl @class([
            'grid gap-3 rounded-xl border p-2 text-xs sm:grid-cols-2 sm:p-3',
            'border-emerald-100 bg-emerald-50/50' => $isPaid,
            'border-rose-100 bg-rose-50/50' => ! $isPaid,
        ])>
            <div class="min-w-0"><dt class="text-slate-500">Cekin</dt><dd class="mt-1 font-semibold text-slate-800">{{ tanggal($stay->checked_in_at, 'd-m-Y') }}<span class="mt-0.5 block text-slate-500">{{ $stay->checked_in_at->format('H:i') }}</span></dd></div>
            <div class="min-w-0"><dt class="text-slate-500">Jadwal cekout</dt><dd class="mt-1 font-semibold text-slate-800">{{ tanggal($stay->planned_checkout_at, 'd-m-Y') }}<span class="mt-0.5 block text-slate-500">{{ $stay->planned_checkout_at->format('H:i') }}</span></dd></div>
        </dl>
        <div class="grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-2">
            @if (! $isPaid)
                <a href="{{ route('stays.payment', $stay) }}" class="btn w-full bg-emerald-600 px-2 text-xs text-white hover:bg-emerald-700 sm:col-span-2 sm:text-sm">Bayar sisa</a>
            @endif
            <a href="{{ route('stays.invoice', $stay) }}" class="btn-secondary px-2 text-xs sm:text-sm"><x-icon name="document-text" class="h-4 w-4 shrink-0" /><span>Invoice{{ $stay->invoice_group ? ' gabungan' : '' }}</span></a>
            <form method="POST" action="{{ route('checkouts.request', $stay) }}" class="sm:col-span-2">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn-primary w-full px-2 text-xs sm:text-sm"><x-icon name="arrow-out" class="h-4 w-4 shrink-0" /> Pindahkan ke Cekout</button>
            </form>
        </div>
    </div>
</article>
