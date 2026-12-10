<x-app-layout title="Tamu Cekin">
    <x-checkout-refresh :at="$nextCheckoutAt" />
    <div class="mx-auto max-w-5xl space-y-4 pb-24 lg:pb-0">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-slate-500">Tamu yang sedang menginap dan transit. Saat jadwalnya tiba, tamu otomatis masuk daftar Cekout.</p>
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

        @php
            $bills = $stays->getCollection()->mapWithKeys(fn ($stay) => [$stay->id => $billing->forStay($stay)]);
            [$paidStays, $unpaidStays] = $stays->getCollection()->partition(fn ($stay) => $bills[$stay->id]['due'] === 0);
        @endphp
        <div class="grid grid-cols-2 items-start gap-2 sm:gap-4">
            @foreach (['paid' => $paidStays, 'unpaid' => $unpaidStays] as $status => $columnStays)
                <section class="min-w-0 space-y-3" aria-labelledby="{{ $status }}-heading" data-payment-status="{{ $status }}">
                    <h2 id="{{ $status }}-heading" @class([
                        'rounded-xl border px-3 py-3 text-sm font-bold sm:text-base',
                        'border-emerald-200 bg-emerald-100 text-emerald-800' => $status === 'paid',
                        'border-rose-200 bg-rose-100 text-rose-800' => $status === 'unpaid',
                    ])>{{ $status === 'paid' ? 'Lunas' : 'Belum lunas' }}</h2>
                    @foreach ($columnStays as $stay)
                        @include('checkins._stay-card', ['bill' => $bills[$stay->id]])
                    @endforeach
                    @if ($columnStays->isEmpty() && $stays->isNotEmpty())
                        <p class="rounded-xl border border-dashed border-slate-200 p-3 text-center text-xs text-slate-500 sm:text-sm">{{ $status === 'paid' ? 'Tidak ada tamu lunas di halaman ini.' : 'Tidak ada tamu belum lunas di halaman ini.' }}</p>
                    @endif
                </section>
            @endforeach
            @if ($stays->isEmpty())
                <div class="card col-span-2 px-5 py-12 text-center">
                    <x-icon name="arrow-in" class="mx-auto mb-3 h-10 w-10 text-brand-300" />
                    <h2 class="font-bold text-slate-800">{{ $q || $date ? 'Tamu tidak ditemukan' : 'Belum ada tamu cekin' }}</h2>
                    <p class="mt-2 text-sm text-slate-500">{{ $q || $date ? 'Coba ubah pencarian atau tanggal cekin.' : 'Tambahkan tamu melalui Full Day atau Transit.' }}</p>
                </div>
            @endif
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
