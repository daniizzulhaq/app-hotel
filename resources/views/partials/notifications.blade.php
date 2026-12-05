@php
    $levelStyles = [
        'danger' => 'bg-rose-100 text-rose-600',
        'warning' => 'bg-amber-100 text-amber-600',
        'info' => 'bg-brand-100 text-brand-600',
    ];
@endphp
<div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open"
            class="relative flex h-11 w-11 items-center justify-center rounded-xl text-white hover:bg-white/15 lg:text-slate-500 lg:hover:bg-slate-100"
            :aria-expanded="open" aria-label="Notifikasi ({{ $notifications->count() }})">
        <x-micon name="bell" class="h-7 w-7 lg:hidden" />
        <x-icon name="bell" class="hidden h-6 w-6 lg:block" />
        @if ($notifications->isNotEmpty())
            <span class="absolute right-1 top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[11px] font-bold leading-none text-white ring-2 ring-brand-500 lg:ring-white">
                {{ $notifications->count() > 99 ? '99+' : $notifications->count() }}
            </span>
        @endif
    </button>

    <div x-cloak x-show="open" x-transition.origin.top.right @click.outside="open = false"
         class="fixed inset-x-3 top-[68px] z-40 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-12 sm:w-96">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p class="text-sm font-bold text-slate-900">Notifikasi</p>
            <span class="text-xs text-slate-500">{{ $notifications->count() }} item</span>
        </div>
        <ul class="max-h-[60vh] divide-y divide-slate-100 overflow-y-auto">
            @forelse ($notifications as $notif)
                <li>
                    <a href="{{ $notif['url'] }}" class="flex gap-3 px-4 py-3 hover:bg-slate-50">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $levelStyles[$notif['level']] ?? $levelStyles['info'] }}">
                            <x-icon :name="$notif['icon']" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-800">{{ $notif['title'] }}</span>
                            <span class="block text-xs text-slate-500">{{ $notif['message'] }}</span>
                        </span>
                    </a>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-slate-500">
                    <x-icon name="check-circle" class="mx-auto mb-2 h-8 w-8 text-emerald-400" />
                    Tidak ada notifikasi saat ini.
                </li>
            @endforelse
        </ul>
    </div>
</div>
