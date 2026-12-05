<x-app-layout title="Kamar Harus Dibersihkan">
    <div class="mb-4 grid grid-cols-2 gap-3 sm:max-w-md">
        <div class="card p-4">
            <p class="text-xs text-slate-500">Menunggu / proses</p>
            <p class="text-2xl font-bold text-amber-600">{{ $cleanings->total() }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500">Selesai oleh saya hari ini</p>
            <p class="text-2xl font-bold text-emerald-600">{{ $doneToday }}</p>
        </div>
    </div>

    <div class="space-y-3">
        @forelse ($cleanings as $cleaning)
            @php
                $fromTransit = $cleaning->stay?->type === \App\Enums\StayType::Transit;
                $inProgress = $cleaning->status === \App\Enums\CleaningStatus::Proses;
                $mine = $cleaning->user_id === auth()->id();
            @endphp
            <div @class(['card p-4', 'border-l-4 border-l-violet-500' => $fromTransit, 'ring-2 ring-brand-300' => $inProgress && $mine])>
                <div class="flex items-center gap-4">
                    <div @class(['flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl text-2xl font-bold',
                                 'bg-amber-50 text-amber-700' => ! $inProgress, 'bg-brand-50 text-brand-700' => $inProgress])>
                        {{ $cleaning->room->number }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold text-slate-900">{{ $cleaning->room->roomType->name }} · Lantai {{ $cleaning->room->floor }}</p>
                            @if ($fromTransit)
                                <span class="inline-flex items-center gap-1 rounded-md bg-violet-600 px-2 py-0.5 text-xs font-bold text-white">
                                    <x-icon name="bolt" class="h-3.5 w-3.5" /> Bekas transit · prioritas
                                </span>
                            @endif
                        </div>
                        <p class="text-sm text-slate-500">
                            @if ($inProgress)
                                Sedang dibersihkan oleh <strong>{{ $cleaning->user?->name }}</strong> sejak {{ $cleaning->started_at->format('H:i') }}
                                ({{ (int) $cleaning->started_at->diffInMinutes(now()) }} menit)
                            @else
                                Menunggu sejak {{ $cleaning->created_at->format('H:i') }} ({{ $cleaning->created_at->diffForHumans() }})
                            @endif
                        </p>
                    </div>
                </div>

                <div class="mt-4">
                    @if (! $inProgress)
                        <form method="POST" action="{{ route('housekeeping.start', $cleaning) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn w-full bg-amber-500 py-3 text-base text-white hover:bg-amber-600 focus:ring-amber-500" style="min-height: 56px">
                                <x-icon name="sparkles" class="h-6 w-6" /> Mulai Bersihkan
                            </button>
                        </form>
                    @elseif ($mine || auth()->user()->isAdmin())
                        <x-confirm-form :action="route('housekeeping.finish', $cleaning)" method="PATCH" tone="brand"
                            :title="'Kamar '.$cleaning->room->number.' sudah bersih?'" message="Kamar akan berstatus Tersedia dan bisa dipakai tamu berikutnya."
                            confirm="Ya, selesai" button-class="btn w-full bg-emerald-600 py-3 text-base text-white hover:bg-emerald-700 focus:ring-emerald-500 min-h-[56px]">
                            <x-icon name="check-circle" class="h-6 w-6" /> Selesai
                        </x-confirm-form>
                    @else
                        <p class="rounded-xl bg-slate-50 p-3 text-center text-sm text-slate-500">Dikerjakan oleh {{ $cleaning->user?->name }}</p>
                    @endif
                </div>
            </div>
        @empty
            <div class="card p-10 text-center">
                <x-icon name="check-circle" class="mx-auto mb-3 h-14 w-14 text-emerald-400" />
                <p class="text-lg font-semibold text-slate-700">Semua kamar sudah bersih</p>
                <p class="text-sm text-slate-500">Tidak ada kamar yang menunggu dibersihkan. Halaman akan diperbarui otomatis.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $cleanings->links() }}</div>

    {{-- Muat ulang otomatis tiap 60 detik agar daftar selalu terbaru --}}
    <div x-data x-init="setInterval(() => { if (![...document.querySelectorAll('[role=dialog]')].some(d => d.offsetParent)) location.reload() }, 60000)"></div>
</x-app-layout>
