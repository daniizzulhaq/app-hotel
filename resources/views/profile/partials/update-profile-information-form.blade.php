<header class="mb-5">
    <h2 class="text-base font-bold text-slate-900">Informasi Profil</h2>
    <p class="text-sm text-slate-500">Ubah nama dan nomor HP Anda.</p>
</header>

<form method="post" action="{{ route('profile.update') }}" class="space-y-4">
    @csrf
    @method('patch')

    <div>
        <x-input-label for="name" value="Nama" />
        <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" />
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-input-label for="phone" value="No. HP" />
        <x-text-input id="phone" name="phone" type="tel" inputmode="tel" :value="old('phone', $user->phone)" autocomplete="tel" placeholder="08xxxxxxxxxx" />
        <x-input-error :messages="$errors->get('phone')" />
    </div>

    <div>
        <x-input-label for="email" value="Email (untuk login)" />
        <x-text-input id="email" type="email" :value="$user->email" disabled />
        <p class="mt-1.5 text-xs text-slate-500">Email hanya dapat diubah oleh admin.</p>
    </div>

    <x-primary-button>Simpan Profil</x-primary-button>
</form>
