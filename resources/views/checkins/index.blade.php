<x-app-layout title="Tamu Cekin">
    <div class="mx-auto max-w-5xl space-y-4 pb-24 lg:pb-0">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-slate-500">Tamu yang sedang menginap dan transit</p>
                <p class="mt-1 text-sm font-semibold text-brand-700">{{ $stays->total() }} kamar aktif</p>
            </div>
            <div class="hidden gap-2 lg:flex">
                <a href="{{ route('checkins.create') }}" class="btn-primary"><x-icon name="plus-circle" /> Full Day</a>
                <a href="{{ route('transits.create') }}" class="btn bg-emerald-600 text-white hover:bg-emerald-700"><x-icon name="plus-circle" /> Transit</a>
            </div>
        </div>

        <form method="GET" action="{{ route('checkins.index') }}" class="card grid min-w-0 gap-3 p-3 sm:grid-cols-[1fr_auto_auto]">
            <div class="min-w-0">
                <label for="q" class="sr-only">Cari tamu, kamar, atau kode</label>
                <input id="q" name="q" value="{{ $q }}" type="search" class="form-input" placeholder="Cari tamu, kamar, atau kode…">
            </div>
            <div class="grid min-w-0 grid-cols-[1fr_auto] gap-2 sm:contents">
                <div class="min-w-0">
                    <label for="date" class="sr-only">Tanggal cekin</label>
                    <input id="date" type="date" name="date" value="{{ $date }}" class="form-input min-w-0" aria-label="Tanggal cekin">
                </div>
                <button class="btn-primary" type="submit">Tampilkan</button>
            </div>
            @if ($q || $date)<a href="{{ route('checkins.index') }}" class="link text-xs sm:col-span-3">Tampilkan semua tamu aktif</a>@endif
        </form>

        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($stays as $stay)
                @php $bill = $billing->forStay($stay); @endphp
                <article class="min-w-0 overflow-hidden rounded-2xl border border-brand-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-brand-500 px-4 py-3 text-white">
                        <h2 class="text-lg font-bold">Kamar {{ $stay->room->number }}</h2>
                        <span class="break-all font-mono text-xs">{{ $stay->code }}</span>
                    </div>
                    <div class="space-y-3 p-4">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600"><x-icon name="user" /></span>
                            <div class="min-w-0">
                                <a href="{{ route('guests.show', $stay->guest_id) }}" class="break-words text-base font-bold text-slate-900">{{ $stay->guest->name }}</a>
                                <p class="mt-0.5 text-sm text-slate-500">{{ $stay->room->roomType->name }} · {{ $stay->duration }} {{ $stay->type->unit() }}</p>
                            </div>
                            <span class="ml-auto shrink-0 rounded-full px-2 py-1 text-[11px] font-semibold {{ $stay->isTransit() ? 'bg-emerald-50 text-emerald-700' : 'bg-brand-50 text-brand-700' }}">{{ $stay->isTransit() ? 'Transit' : 'Full Day' }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="font-bold tabular-nums {{ $bill['due'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ rupiah($bill['total']) }}</span>
                            <span class="rounded-lg px-2 py-1 text-xs font-semibold {{ $bill['due'] > 0 ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $bill['due'] > 0 ? 'Belum lunas · sisa '.rupiah($bill['due']) : 'Lunas' }}</span>
                        </div>
                        <dl class="grid grid-cols-2 gap-3 rounded-xl border border-brand-100 bg-brand-50/50 p-3 text-xs">
                            <div class="min-w-0"><dt class="text-slate-500">Cekin</dt><dd class="mt-1 font-semibold text-slate-800">{{ tanggal($stay->checked_in_at, 'd-m-Y') }}<span class="mt-0.5 block text-slate-500">{{ $stay->checked_in_at->format('H:i') }}</span></dd></div>
                            <div class="min-w-0"><dt class="text-slate-500">Jadwal cekout</dt><dd class="mt-1 font-semibold text-slate-800">{{ tanggal($stay->planned_checkout_at, 'd-m-Y') }}<span class="mt-0.5 block text-slate-500">{{ $stay->planned_checkout_at->format('H:i') }}</span></dd></div>
                        </dl>
                        <div class="grid grid-cols-2 gap-2 border-t border-slate-100 pt-3">
                            <a href="{{ route('stays.invoice', $stay) }}" class="btn-secondary px-2"><x-icon name="document-text" class="h-4 w-4" /> Invoice{{ $stay->invoice_group ? ' gabungan' : '' }}</a>
                            <a href="{{ route('checkouts.show', $stay) }}" class="btn-primary px-2"><x-icon name="arrow-out" class="h-4 w-4" /> Cekout</a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="card px-5 py-12 text-center md:col-span-2">
                    <x-icon name="arrow-in" class="mx-auto mb-3 h-10 w-10 text-brand-300" />
                    <h2 class="font-bold text-slate-800">{{ $q || $date ? 'Tamu tidak ditemukan' : 'Belum ada tamu cekin' }}</h2>
                    <p class="mt-2 text-sm text-slate-500">{{ $q || $date ? 'Coba ubah pencarian atau tanggal cekin.' : 'Tambahkan tamu melalui Full Day atau Transit.' }}</p>
                </div>
            @endforelse
        </div>
        {{ $stays->links() }}
    </div>

    <div class="fixed inset-x-0 bottom-[calc(74px+env(safe-area-inset-bottom))] z-20 px-4 lg:hidden">
        <div class="mx-auto grid max-w-md grid-cols-2 gap-3 rounded-2xl border border-white bg-white/95 p-2 shadow-lg backdrop-blur">
            <a href="{{ route('checkins.create') }}" class="btn-primary min-h-[52px]"><x-icon name="plus-circle" class="h-6 w-6" /> Full Day</a>
            <a href="{{ route('transits.create') }}" class="btn min-h-[52px] bg-emerald-600 text-white hover:bg-emerald-700"><x-icon name="plus-circle" class="h-6 w-6" /> Transit</a>
        </div>
    </div>
</x-app-layout>
