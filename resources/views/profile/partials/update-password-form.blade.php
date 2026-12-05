<header class="mb-5">
    <h2 class="text-base font-bold text-slate-900">Ubah Password</h2>
    <p class="text-sm text-slate-500">Gunakan minimal 8 karakter agar akun tetap aman.</p>
</header>

<form method="post" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    @method('put')

    <div>
        <x-input-label for="current_password" value="Password Saat Ini" />
        <x-text-input id="current_password" name="current_password" type="password" autocomplete="current-password" required />
        <x-input-error :messages="$errors->updatePassword->get('current_password')" />
    </div>

    <div>
        <x-input-label for="password" value="Password Baru" />
        <x-text-input id="password" name="password" type="password" autocomplete="new-password" required />
        <x-input-error :messages="$errors->updatePassword->get('password')" />
    </div>

    <div>
        <x-input-label for="password_confirmation" value="Ulangi Password Baru" />
        <x-text-input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
    </div>

    <x-primary-button>Ubah Password</x-primary-button>
</form>
