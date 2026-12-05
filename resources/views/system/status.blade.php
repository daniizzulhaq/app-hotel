<x-app-layout title="Status Aplikasi">
    <div class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-2">
        <section class="card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Lisensi</h2>
                @if ($daysLeft < 0)
                    <x-badge tone="rose">Kedaluwarsa</x-badge>
                @elseif ($daysLeft <= 30)
                    <x-badge tone="amber">Segera habis</x-badge>
                @else
                    <x-badge tone="emerald">Aktif</x-badge>
                @endif
            </div>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Pemilik</dt><dd class="font-semibold">{{ $license['owner'] }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Jenis</dt><dd>{{ $license['type'] }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Kunci</dt><dd class="font-mono text-xs">{{ \Illuminate\Support\Str::mask($license['key'], '*', 5, max(0, strlen($license['key']) - 9)) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Berlaku sampai</dt><dd>{{ tanggal($expiresAt) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Sisa</dt><dd @class(['font-semibold', 'text-rose-600' => $daysLeft < 30])>{{ $daysLeft >= 0 ? $daysLeft.' hari' : 'lewat '.abs($daysLeft).' hari' }}</dd></div>
            </dl>
            <p class="mt-4 text-xs text-slate-400">Data lisensi diatur di file <code>.env</code> (LICENSE_*).</p>
        </section>

        <section class="card p-6">
            <h2 class="mb-4 text-base font-bold text-slate-900">Aplikasi</h2>
            <dl class="space-y-3 text-sm">
                @foreach ($appInfo as $label => $value)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="card p-6 lg:col-span-2">
            <h2 class="mb-4 text-base font-bold text-slate-900">Pemeriksaan Sistem</h2>
            <ul class="divide-y divide-slate-100">
                @foreach ($checks as [$label, $ok, $detail])
                    <li class="flex items-center gap-3 py-3">
                        <span @class(['flex h-8 w-8 shrink-0 items-center justify-center rounded-full', 'bg-emerald-100 text-emerald-600' => $ok, 'bg-amber-100 text-amber-600' => ! $ok])>
                            <x-icon :name="$ok ? 'check-circle' : 'exclamation'" class="h-5 w-5" />
                        </span>
                        <span class="flex-1 text-sm font-medium text-slate-800">{{ $label }}</span>
                        <span class="text-right text-xs text-slate-500">{{ $detail }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-app-layout>
