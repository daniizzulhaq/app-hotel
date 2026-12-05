<x-app-layout title="Uang Tunai">
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card bg-brand-500 p-5 text-white sm:col-span-2 xl:col-span-1">
            <p class="text-sm opacity-80">Saldo kas tunai saat ini</p>
            <p class="mt-1 text-3xl font-bold tabular-nums">{{ rupiah($balance) }}</p>
            <p class="mt-1 text-xs opacity-80">Total masuk tunai − total keluar tunai</p>
        </div>
        <x-stat-card label="Saldo awal periode" :value="rupiah($opening)" icon="wallet" tone="brand" :hint="'Sebelum '.tanggal($period->from)" />
        <x-stat-card label="Masuk tunai" :value="rupiah($cashIn)" icon="trending-up" tone="emerald" :hint="$period->label()" />
        <x-stat-card label="Keluar tunai" :value="rupiah($cashOut)" icon="trending-down" tone="rose" :hint="'Saldo akhir '.rupiah($opening + $cashIn - $cashOut)" />
    </div>

    <x-period-filter :period="$period" :action="route('cash.index')" class="mb-4" />

    <div class="card overflow-hidden">
        <h3 class="px-5 pt-5 text-base font-bold text-slate-900">Mutasi kas tunai</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Oleh</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th><th class="text-right">Saldo</th></tr></thead>
                <tbody>
                    <tr class="bg-slate-50"><td colspan="6" class="font-semibold text-slate-600">Saldo awal</td><td class="text-right font-semibold tabular-nums">{{ rupiah($opening) }}</td></tr>
                    @forelse ($rows as ['tx' => $tx, 'balance' => $running])
                        <tr>
                            <td class="whitespace-nowrap">{{ tanggal($tx->date, 'j M Y') }}</td>
                            <td>{{ $tx->category }}</td>
                            <td class="max-w-xs truncate">{{ $tx->description ?? '-' }}</td>
                            <td class="text-slate-500">{{ $tx->user->name }}</td>
                            <td class="text-right tabular-nums text-emerald-700">{{ $tx->type === \App\Enums\CashType::Masuk ? rupiah($tx->amount) : '' }}</td>
                            <td class="text-right tabular-nums text-rose-700">{{ $tx->type === \App\Enums\CashType::Keluar ? rupiah($tx->amount) : '' }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ rupiah($running) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Tidak ada mutasi tunai pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $mutations->links() }}</div>
    </div>
</x-app-layout>
