<x-app-layout title="Riwayat Transaksi">
    <x-period-filter :period="$period" :action="route('history.index')" class="mb-4">
        <div>
            <x-input-label for="type" value="Jenis" />
            <select id="type" name="type" class="form-input">
                <option value="">Semua</option>
                @foreach (\App\Enums\StayType::cases() as $t)
                    <option value="{{ $t->value }}" @selected(request('type') === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-input-label for="status" value="Status" />
            <select id="status" name="status" class="form-input">
                <option value="">Semua</option>
                @foreach (\App\Enums\StayStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-input-label for="q" value="Cari" />
            <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Kode, tamu, kamar" class="form-input">
        </div>
    </x-period-filter>

    @php $exportQuery = $period->query() + array_filter(request()->only(['type', 'status', 'q'])); @endphp
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">{{ $totals->jumlah }} transaksi · nilai {{ rupiah($totals->nilai) }} · {{ $period->label() }}</p>
        <div class="flex gap-2">
            <a href="{{ route('history.pdf', $exportQuery) }}" class="btn-secondary"><x-icon name="document-text" /> PDF</a>
            <a href="{{ route('history.excel', $exportQuery) }}" class="btn-secondary"><x-icon name="squares" /> Excel</a>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Kode</th><th>Tamu</th><th>Kamar</th><th>Jenis</th><th>Cekin</th><th>Cekout</th><th>Status</th><th class="text-right">Total</th><th></th></tr></thead>
                <tbody>
                    @forelse ($stays as $stay)
                        <tr>
                            <td><a href="{{ route('history.show', $stay) }}" class="link font-mono text-xs">{{ $stay->code }}</a></td>
                            <td>{{ $stay->guest->name }}</td>
                            <td class="font-semibold">{{ $stay->room->number }}</td>
                            <td><x-badge :tone="$stay->isTransit() ? 'violet' : 'brand'">{{ $stay->type->label() }} {{ $stay->duration }} {{ $stay->type->unit() }}</x-badge></td>
                            <td class="whitespace-nowrap">{{ tanggal_jam($stay->checked_in_at) }}</td>
                            <td class="whitespace-nowrap">{{ $stay->checked_out_at ? tanggal_jam($stay->checked_out_at) : '-' }}</td>
                            <td>@if ($stay->status === \App\Enums\StayStatus::Aktif)<x-badge tone="emerald">Aktif</x-badge>@else<x-badge>Selesai</x-badge>@endif</td>
                            <td class="text-right tabular-nums">{{ rupiah($stay->total) }}</td>
                            <td class="text-right"><a href="{{ route('history.show', $stay) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-10 text-center text-slate-500">Tidak ada transaksi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $stays->links() }}</div>
</x-app-layout>
