<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="server-time" content="{{ now()->toIso8601String() }}">
    @include('partials.pwa-head')

    <title>{{ $title ? $title.' · ' : '' }}{{ $hotel->name }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=roboto:400,500,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
<div class="min-h-screen">

    {{-- ============ SIDEBAR (desktop / tablet landscape) ============ --}}
    <aside class="no-print fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-slate-200 bg-white lg:flex">
        <a href="{{ route(auth()->user()->homeRoute()) }}" class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-100 px-5">
            <x-application-logo :hotel="$hotel" class="h-9 w-9 text-lg" />
            <div class="min-w-0">
                <p class="truncate text-sm font-bold text-slate-900">{{ $hotel->name }}</p>
                <p class="text-xs text-slate-400">Kasir Resepsionis</p>
            </div>
        </a>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Menu utama">
            @foreach ($menuGroups as $group)
                <div>
                    <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $group['label'] }}</p>
                    <ul class="space-y-0.5">
                        @foreach ($group['items'] as $item)
                            <li>
                                @if ($item['available'])
                                    <a href="{{ $item['url'] }}"
                                       @class([
                                           'flex min-h-touch items-center gap-3 rounded-xl px-3 text-sm font-medium transition',
                                           'bg-brand-50 text-brand-700' => $item['active'],
                                           'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $item['active'],
                                       ])
                                       @if ($item['active']) aria-current="page" @endif>
                                        <x-icon :name="$item['icon']" @class(['h-5 w-5', 'text-brand-600' => $item['active'], 'text-slate-400' => ! $item['active']]) />
                                        {{ $item['label'] }}
                                        <x-menu-count :count="$item['badge']" class="ml-auto" />
                                    </a>
                                @else
                                    <span class="flex min-h-touch cursor-not-allowed items-center gap-3 rounded-xl px-3 text-sm font-medium text-slate-300" title="Segera tersedia">
                                        <x-icon :name="$item['icon']" class="h-5 w-5" />
                                        {{ $item['label'] }}
                                        <span class="ml-auto rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400">Segera</span>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-slate-100 p-3">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-slate-50">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 font-bold text-brand-700">
                    {{ \Illuminate\Support\Str::of(auth()->user()->name)->substr(0, 1)->upper() }}
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                    <span class="block text-xs text-slate-500">{{ auth()->user()->role->label() }}</span>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit" class="flex min-h-touch w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-rose-600 hover:bg-rose-50">
                    <x-icon name="logout" class="h-5 w-5" /> Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- ============ KONTEN ============ --}}
    <div class="flex min-h-screen flex-col lg:pl-64">
        <header class="no-print sticky top-0 z-20 bg-brand-500 lg:border-slate-200 lg:bg-white/90 lg:backdrop-blur">
            <div class="flex h-[60px] items-center gap-3 pl-4 pr-2 lg:h-16 lg:px-8">
                <a href="{{ route(auth()->user()->homeRoute()) }}" class="min-w-0 lg:hidden">
                    <span class="block truncate text-[23px] font-normal leading-none text-white">{{ $hotel->name }}</span>
                </a>

                <h1 class="hidden text-lg font-bold text-slate-900 lg:block">{{ $title }}</h1>

                <div class="ml-auto flex items-center gap-1">
                    @include('partials.pwa-install')
                    @include('partials.notifications')
                </div>
            </div>
        </header>

        <main class="min-w-0 flex-1 px-4 pb-24 pt-5 lg:px-8 lg:pb-10 lg:pt-8">
            @if ($title && $mobileTitle)
                <h1 class="mb-4 text-xl font-bold text-slate-900 lg:hidden">{{ $title }}</h1>
            @endif

            <x-flash />

            {{ $slot }}
        </main>
    </div>

    {{-- ============ BOTTOM NAV (HP / tablet portrait) ============ --}}
    <nav class="no-print fixed inset-x-0 bottom-0 z-30 bg-brand-500 pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Navigasi bawah">
        <div class="mx-auto grid max-w-lg grid-cols-3">
            @foreach ($bottomNav as $item)
                @if ($item['available'])
                    <a href="{{ $item['url'] }}"
                       @class([
                           'flex min-h-[62px] flex-col items-center justify-center gap-0.5 text-[15px]',
                           'text-white' => $item['active'],
                           'text-white/55 hover:text-white/80' => ! $item['active'],
                       ])
                       @if ($item['active']) aria-current="page" @endif>
                        <x-micon :name="$item['icon']" class="h-7 w-7" />
                        {{ $item['label'] }}
                    </a>
                @else
                    <span class="flex min-h-[62px] flex-col items-center justify-center gap-0.5 text-[15px] text-white/40">
                        <x-micon :name="$item['icon']" class="h-7 w-7" />
                        {{ $item['label'] }}
                    </span>
                @endif
            @endforeach
        </div>
    </nav>
</div>
</body>
</html>
