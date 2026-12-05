<x-app-layout :title="$user->exists ? 'Ubah Karyawan' : 'Tambah Karyawan'">
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card mx-auto max-w-2xl space-y-4 p-5 sm:p-6">
        @csrf
        @if ($user->exists)
            @method('PUT')
        @endif

        <x-field label="Nama lengkap" name="name" :value="$user->name" required maxlength="100" autofocus />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Email (untuk login)" name="email" type="email" :value="$user->email" required maxlength="100" />
            <x-field label="No. HP" name="phone" type="tel" :value="$user->phone" maxlength="20" placeholder="08xxxxxxxxxx" />
        </div>
        <x-field-select label="Role" name="role" :options="\App\Enums\UserRole::options()" :value="$user->role" required
            hint="Admin: semua menu · Resepsionis: transaksi tamu · Housekeeping: kamar dibersihkan & kinerja sendiri." />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field :label="$user->exists ? 'Password baru (opsional)' : 'Password'" name="password" type="password" autocomplete="new-password" :required="! $user->exists" minlength="8" />
            <x-field label="Ulangi password" name="password_confirmation" type="password" autocomplete="new-password" :required="! $user->exists" minlength="8" />
        </div>
        <x-toggle name="is_active" label="Akun aktif" :checked="$user->is_active" hint="Akun nonaktif tidak bisa login." />

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
            <x-primary-button>Simpan</x-primary-button>
        </div>
    </form>
</x-app-layout>
