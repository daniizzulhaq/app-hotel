<x-guest-layout>
    <h2 class="text-lg font-bold text-slate-900">Masuk ke akun Anda</h2>
    <p class="mb-6 text-sm text-slate-500">Gunakan email dan password yang diberikan admin.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ show: false, loading: false }" @submit="loading = true">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@hotel.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <div class="relative">
                <x-text-input id="password" x-bind:type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" class="pr-20" />
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-4 text-xs font-semibold text-brand-600"
                        x-text="show ? 'Sembunyikan' : 'Lihat'"></button>
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="flex min-h-touch items-center gap-2">
            <input id="remember_me" type="checkbox" name="remember" class="h-5 w-5 rounded border-slate-300 text-brand-500 focus:ring-brand-500">
            <span class="text-sm text-slate-600">Ingat saya</span>
        </label>

        <x-primary-button class="w-full" x-bind:disabled="loading">
            <span x-show="!loading">Masuk</span>
            <span x-show="loading" x-cloak>Memproses…</span>
        </x-primary-button>
    </form>

    <p class="mt-6 text-center text-xs text-slate-500">Lupa password? Hubungi admin untuk reset.</p>
</x-guest-layout>
