<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.pwa-head')

    <title>Masuk · {{ $hotel->name }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=roboto:400,500,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center bg-gradient-to-b from-brand-500 via-brand-500 to-slate-50 to-60% px-4 py-10">
        <div class="mb-6 flex flex-col items-center text-center text-white">
            <x-application-logo :hotel="$hotel" class="h-16 w-16 bg-white/20 text-3xl ring-4 ring-white/30" />
            <h1 class="mt-3 text-2xl font-bold">{{ $hotel->name }}</h1>
            <p class="text-sm text-white/80">Aplikasi Kasir Resepsionis</p>
        </div>

        <div class="card w-full max-w-md p-6 sm:p-8">
            {{ $slot }}
            @include('partials.pwa-install', ['pwaInstallClass' => 'mt-4 text-center'])
        </div>

        <p class="mt-6 text-xs text-slate-400">&copy; {{ date('Y') }} {{ $hotel->name }}</p>
    </div>
</body>
</html>
