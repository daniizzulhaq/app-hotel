<x-app-layout title="Dashboard" :mobile-title="false">
    <x-checkout-refresh :at="$stats['next_checkout_at']" />
    @php
        $incomeTotal = max(1, $income['menginap'] + $income['transit']);
    @endphp

    {{-- Sapaan --}}
    <div class="-mt-1 mb-2.5 px-0.5 lg:mb-6">
        <p class="text-[19px] leading-tight text-slate-900 lg:text-sm lg:text-slate-500">
            <span class="lg:hidden">Halo..</span>
            <span class="hidden lg:inline">{{ tanggal(now(), 'l, j F Y') }}</span>
        </p>
        <h2 class="text-[27px] font-normal leading-tight text-brand-500 lg:text-2xl lg:font-bold lg:text-slate-900">
            <span class="hidden lg:inline">Halo, </span>{{ auth()->user()->name }}
        </h2>
    </div>

    {{-- Kotak ringkasan (gaya aplikasi mobile) --}}
    @php
        $tiles = [
            ['Cekin', $stats['checkin_active'], route('checkins.index')],
            ['Cekout', $stats['checkout_active'], route('checkouts.index')],
            ['Terisi', $stats['rooms']['terisi'], route('board.index', ['status' => 'terisi'])],
            ['Tersedia', $stats['rooms']['tersedia'], route('board.index', ['status' => 'tersedia'])],
            ['Dibersihkan', $stats['rooms']['dibersihkan'], route('board.index', ['status' => 'dibersihkan'])],
        ];
    @endphp
    <div class="-mx-2 grid grid-cols-2 gap-x-4 gap-y-2.5 lg:mx-0 lg:grid-cols-5 lg:gap-4">
        @foreach ($tiles as $i => [$label, $value, $url])
            <a href="{{ $url }}"
               @class(['flex h-14 items-center justify-between rounded-md bg-gradient-to-r from-[#0BBCD6] to-brand-500 pl-4 pr-6 text-white shadow-sm transition active:scale-[.98] lg:h-20 lg:rounded-xl',
                       'col-span-2 lg:col-span-1' => $i === 4])>
                <span class="text-lg tracking-wide">{{ $label }}</span>
                <span class="text-lg font-bold tabular-nums lg:text-2xl">{{ $value }}</span>
            </a>
        @endforeach
    </div>

    {{-- Menu grid berikon (HP / tablet portrait) --}}
    <div class="-mx-2 mt-5 space-y-5 lg:hidden">
        @foreach ($mobileMenu as $group)
            <section>
                <h3 class="mb-3 px-2.5 text-[15px] text-slate-900">{{ $group['label'] }}</h3>
                <div class="grid grid-cols-4 gap-y-4">
                    @foreach ($group['items'] as $item)
                        @php $tag = $item['available'] ? 'a' : 'span'; @endphp
                        <{{ $tag }} @if ($item['available']) href="{{ $item['url'] }}" @endif
                            @class(['flex flex-col items-center gap-2 text-center', 'opacity-40' => ! $item['available']])>
                            <span class="relative flex h-[52px] w-[60px] items-center justify-center rounded-xl bg-[#DDF4F8] text-brand-500 transition active:bg-brand-100">
                                <x-micon :name="$item['icon']" class="h-[22px] w-[22px]" />
                                <x-menu-count :count="$item['badge']" class="absolute -right-1 -top-1" />
                            </span>
                            <span class="text-[15px] leading-tight text-slate-900">{{ $item['label'] }}</span>
                        </{{ $tag }}>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div class="mt-6 hidden gap-6 lg:grid xl:grid-cols-3">
        {{-- Pendapatan hari ini --}}
        <section class="card p-5 xl:col-span-1">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-500">Pendapatan Hari Ini</h3>
                    <p class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ rupiah($income['total']) }}</p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <x-icon name="banknotes" class="h-5 w-5" />
                </span>
            </div>

            {{-- Bar perbandingan menginap vs transit --}}
            <div class="mt-5 flex h-3 overflow-hidden rounded-full bg-slate-100" role="img"
                 aria-label="Menginap {{ rupiah($income['menginap']) }}, Transit {{ rupiah($income['transit']) }}">
                <div class="bg-brand-500" style="width: {{ $income['menginap'] / $incomeTotal * 100 }}%"></div>
                <div class="bg-violet-500" style="width: {{ $income['transit'] / $incomeTotal * 100 }}%"></div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-brand-50 p-3">
                    <dt class="flex items-center gap-1.5 text-xs font-medium text-brand-700">
                        <span class="h-2 w-2 rounded-full bg-brand-500"></span> Menginap
                    </dt>
                    <dd class="mt-1 text-base font-bold tabular-nums text-slate-900">{{ rupiah($income['menginap']) }}</dd>
                </div>
                <div class="rounded-xl bg-violet-50 p-3">
                    <dt class="flex items-center gap-1.5 text-xs font-medium text-violet-700">
                        <span class="h-2 w-2 rounded-full bg-violet-500"></span> Transit
                    </dt>
                    <dd class="mt-1 text-base font-bold tabular-nums text-slate-900">{{ rupiah($income['transit']) }}</dd>
                </div>
            </dl>

            <div class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Layanan tamu</span><span class="font-semibold tabular-nums">{{ rupiah($income['layanan']) }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Lain-lain</span><span class="font-semibold tabular-nums">{{ rupiah($income['lainnya']) }}</span>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-400">Menginap termasuk DP booking.</p>
        </section>

        {{-- Grid status kamar --}}
        <section class="card p-5 xl:col-span-2">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-base font-bold text-slate-900">Status Kamar</h3>
                <a href="{{ route('board.index') }}" class="inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700">
                    Lihat semua <x-icon name="chevron-right" class="h-4 w-4" />
                </a>
            </div>
            <x-room-legend class="mb-4" />
            <x-room-grid :floors="$floors" :warn-minutes="$warnMinutes" />
        </section>
    </div>
</x-app-layout>
