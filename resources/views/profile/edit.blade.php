<x-app-layout title="Profil">
    <div class="mx-auto max-w-2xl space-y-6">
        <section class="card flex items-center gap-4 p-5">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xl font-bold text-brand-700">
                {{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}
            </span>
            <div class="min-w-0">
                <p class="truncate text-lg font-bold text-slate-900">{{ $user->name }}</p>
                <p class="truncate text-sm text-slate-500">{{ $user->email }} · {{ $user->role->label() }}</p>
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            @include('profile.partials.update-profile-information-form')
        </section>

        <section class="card p-5 sm:p-6">
            @include('profile.partials.update-password-form')
        </section>

        {{-- Tombol keluar untuk HP (di desktop ada di sidebar) --}}
        <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
            @csrf
            <button type="submit" class="btn w-full border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 focus:ring-rose-500">
                <x-icon name="logout" class="h-5 w-5" /> Keluar
            </button>
        </form>
    </div>
</x-app-layout>
