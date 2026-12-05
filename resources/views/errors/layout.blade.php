<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title')</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-50 font-sans antialiased">
    <div class="flex min-h-screen items-center justify-center px-4">
        <div class="card w-full max-w-md p-8 text-center">
            <p class="text-5xl font-bold text-brand-500">@yield('code')</p>
            <h1 class="mt-3 text-xl font-bold text-slate-900">@yield('title')</h1>
            <p class="mt-2 text-sm text-slate-500">@yield('message')</p>
            <a href="{{ url('/') }}" class="btn-primary mt-6 w-full">Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>
