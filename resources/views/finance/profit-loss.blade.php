<x-app-layout title="Laba Rugi">
    <x-period-filter :period="$period" :action="route('profit-loss.index')" class="mb-4" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Periode: <strong class="text-slate-800">{{ $period->label() }}</strong></p>
        <div class="flex gap-2">
            <a href="{{ route('profit-loss.pdf', $period->query()) }}" class="btn-secondary"><x-icon name="document-text" /> PDF</a>
            <a href="{{ route('profit-loss.excel', $period->query()) }}" class="btn-secondary"><x-icon name="squares" /> Excel</a>
        </div>
    </div>

    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        <x-stat-card label="Total pemasukan" :value="rupiah($totalIncome)" icon="trending-up" tone="emerald" />
        <x-stat-card label="Total pengeluaran" :value="rupiah($totalExpense)" icon="trending-down" tone="rose" />
        <div @class(['card p-4', 'bg-emerald-600 text-white' => $profit >= 0, 'bg-rose-600 text-white' => $profit < 0])>
            <p class="text-sm opacity-80">{{ $profit >= 0 ? 'Laba bersih' : 'Rugi bersih' }}</p>
            <p class="mt-3 text-2xl font-bold tabular-nums">{{ rupiah(abs($profit)) }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card p-5">
            <h3 class="mb-4 text-base font-bold text-slate-900">Pemasukan per kategori</h3>
            <div class="space-y-3">
                @foreach ($income as $cat => $value)
                    @php $pct = $totalIncome > 0 ? $value / $totalIncome * 100 : 0; @endphp
                    <div>
                        <div class="mb-1 flex justify-between text-sm"><span>{{ $cat }}</span><span class="font-semibold tabular-nums">{{ rupiah($value) }}</span></div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex justify-between border-t border-slate-100 pt-3 font-bold"><span>Total</span><span class="tabular-nums">{{ rupiah($totalIncome) }}</span></div>
        </section>

        <section class="card p-5">
            <h3 class="mb-4 text-base font-bold text-slate-900">Pengeluaran per kategori</h3>
            <div class="space-y-3">
                @forelse ($expense as $cat => $value)
                    @php $pct = $totalExpense > 0 ? $value / $totalExpense * 100 : 0; @endphp
                    <div>
                        <div class="mb-1 flex justify-between text-sm"><span>{{ $cat }}</span><span class="font-semibold tabular-nums">{{ rupiah($value) }}</span></div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-rose-500" style="width: {{ $pct }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada pengeluaran pada periode ini.</p>
                @endforelse
            </div>
            <div class="mt-4 flex justify-between border-t border-slate-100 pt-3 font-bold"><span>Total</span><span class="tabular-nums">{{ rupiah($totalExpense) }}</span></div>
        </section>
    </div>
</x-app-layout>
