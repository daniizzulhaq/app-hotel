@php $isIncome = $type === \App\Enums\CashType::Masuk; @endphp
<x-app-layout :title="$isIncome ? 'Pemasukan' : 'Pengeluaran'">
    <x-period-filter :period="$period" :action="route($prefix.'.index')" class="mb-4">
        <div>
            <x-input-label for="category" value="Kategori" />
            <select id="category" name="category" class="form-input">
                <option value="">Semua</option>
                @foreach ($categoryOptions as $c)
                    <option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-input-label for="method" value="Metode" />
            <select id="method" name="method" class="form-input">
                <option value="">Semua</option>
                @foreach (\App\Enums\PaymentMethod::options() as $v => $l)
                    <option value="{{ $v }}" @selected(request('method') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
    </x-period-filter>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <div @class(['card p-5 sm:col-span-1', 'bg-emerald-600 text-white' => $isIncome, 'bg-rose-600 text-white' => ! $isIncome])>
            <p class="text-sm opacity-80">Total {{ strtolower($type->label()) }} · {{ $period->label() }}</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ rupiah($total) }}</p>
        </div>
        <div class="card p-5 sm:col-span-2">
            <p class="mb-2 text-sm font-semibold text-slate-500">Per kategori</p>
            <div class="flex flex-wrap gap-2">
                @forelse ($byCategory as $cat => $sum)
                    <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-sm"><span class="text-slate-500">{{ $cat }}</span> <strong class="tabular-nums">{{ rupiah($sum) }}</strong></span>
                @empty
                    <span class="text-sm text-slate-400">Belum ada data.</span>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mb-3 flex justify-end">
        <a href="{{ route($prefix.'.create') }}" @class(['btn', 'bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-500' => $isIncome, 'bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-500' => ! $isIncome])>
            <x-icon name="plus-circle" /> Input {{ $type->label() }} Manual
        </a>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Metode</th><th>Oleh</th><th class="text-right">Jumlah</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="whitespace-nowrap">{{ tanggal($entry->date, 'j M Y') }}</td>
                            <td><x-badge :tone="$isIncome ? 'emerald' : 'rose'">{{ $entry->category }}</x-badge></td>
                            <td class="max-w-xs">
                                {{ $entry->description ?? '-' }}
                                @if ($entry->source_type)<span class="ml-1 text-[11px] font-semibold uppercase text-slate-400">otomatis</span>@endif
                            </td>
                            <td>{{ $entry->method?->label() ?? '-' }}</td>
                            <td class="text-slate-500">{{ $entry->user->name }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ rupiah($entry->amount) }}</td>
                            <td>
                                @unless ($entry->source_type)
                                    <div class="flex justify-end gap-1.5">
                                        <a href="{{ route($prefix.'.edit', $entry) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Ubah</a>
                                        <x-confirm-form :action="route($prefix.'.destroy', $entry)" :title="'Hapus '.strtolower($type->label()).' ini?'"
                                            :message="$entry->category.' · '.rupiah($entry->amount)" confirm="Hapus">Hapus</x-confirm-form>
                                    </div>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada data pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $entries->links() }}</div>
</x-app-layout>
