<x-app-layout :title="$isAdmin ? 'Kinerja Housekeeping' : 'Kinerja Saya'">
    <x-period-filter :period="$period" :action="route('performance.index')" class="mb-6">
        @if ($detailUser && $isAdmin)
            <input type="hidden" name="user" value="{{ $detailUser->id }}">
        @endif
    </x-period-filter>

    <p class="mb-3 text-sm text-slate-500">Periode: <strong class="text-slate-700">{{ $period->label() }}</strong></p>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($staff as $person)
            @php $s = $summary->get($person->id, ['count' => 0, 'avg_minutes' => 0, 'fastest' => 0]); @endphp
            <a href="{{ route('performance.index', $period->query() + ['user' => $person->id]) }}"
               @class(['card block p-5 transition hover:border-brand-300', 'ring-2 ring-brand-400' => $detailUser?->id === $person->id])>
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-amber-100 font-bold text-amber-700">{{ mb_strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900">{{ $person->name }}</p>
                        @unless ($person->is_active)<x-badge>Nonaktif</x-badge>@endunless
                    </div>
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-xl bg-slate-50 p-2"><dt class="text-[11px] text-slate-500">Kamar</dt><dd class="text-xl font-bold">{{ $s['count'] }}</dd></div>
                    <div class="rounded-xl bg-slate-50 p-2"><dt class="text-[11px] text-slate-500">Rata-rata</dt><dd class="text-xl font-bold">{{ $s['avg_minutes'] }}<span class="text-xs font-normal"> mnt</span></dd></div>
                    <div class="rounded-xl bg-slate-50 p-2"><dt class="text-[11px] text-slate-500">Tercepat</dt><dd class="text-xl font-bold">{{ $s['fastest'] }}<span class="text-xs font-normal"> mnt</span></dd></div>
                </dl>
            </a>
        @empty
            <div class="card p-8 text-center text-sm text-slate-500 sm:col-span-2 xl:col-span-3">Belum ada karyawan housekeeping.</div>
        @endforelse
    </div>

    @if ($details)
        <section class="card mt-6 overflow-hidden">
            <h3 class="px-5 pt-5 text-base font-bold text-slate-900">Rincian · {{ $detailUser?->name }}</h3>
            <div class="mt-3 overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Kamar</th><th>Asal</th><th>Mulai</th><th>Selesai</th><th class="text-right">Durasi</th></tr></thead>
                    <tbody>
                        @forelse ($details as $row)
                            <tr>
                                <td class="font-semibold">{{ $row->room->number }}</td>
                                <td>@if ($row->stay?->isTransit())<x-badge tone="violet">Transit</x-badge>@elseif ($row->stay)<x-badge tone="brand">Menginap</x-badge>@else - @endif</td>
                                <td class="whitespace-nowrap">{{ tanggal_jam($row->started_at) }}</td>
                                <td class="whitespace-nowrap">{{ tanggal_jam($row->finished_at) }}</td>
                                <td class="text-right tabular-nums">{{ (int) $row->started_at->diffInMinutes($row->finished_at) }} menit</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada kamar dibersihkan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $details->links() }}</div>
        </section>
    @endif
</x-app-layout>
