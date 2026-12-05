<x-app-layout title="Karyawan">
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <x-search-bar :action="route('users.index')" placeholder="Cari nama, email, no. HP…" class="flex-1">
            <select name="role" class="form-input w-auto" aria-label="Filter role">
                <option value="">Semua role</option>
                @foreach (\App\Enums\UserRole::options() as $v => $l)
                    <option value="{{ $v }}" @selected(request('role') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </x-search-bar>
        <a href="{{ route('users.create') }}" class="btn-primary"><x-icon name="plus-circle" /> Tambah Karyawan</a>
    </div>

    @if ($errors->has('password'))
        <p class="mb-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">Reset password gagal: {{ $errors->first('password') }}</p>
    @endif

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Nama</th><th>Email</th><th>No. HP</th><th>Role</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="font-semibold text-slate-900">
                                {{ $user->name }}
                                @if ($user->is(auth()->user()))<x-badge tone="brand">Anda</x-badge>@endif
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?? '-' }}</td>
                            <td><x-badge :tone="match ($user->role->value) { 'admin' => 'indigo', 'resepsionis' => 'brand', default => 'amber' }">{{ $user->role->label() }}</x-badge></td>
                            <td>
                                @if ($user->is_active)<x-badge tone="emerald">Aktif</x-badge>@else<x-badge>Nonaktif</x-badge>@endif
                            </td>
                            <td>
                                <div class="flex justify-end gap-1.5" x-data="{ reset: false }">
                                    <a href="{{ route('users.edit', $user) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Ubah</a>
                                    <button type="button" class="btn-sm bg-amber-50 text-amber-700 hover:bg-amber-100" @click="reset = true">Reset Password</button>
                                    @unless ($user->is(auth()->user()))
                                        <x-confirm-form :action="route('users.toggle', $user)" method="PATCH" tone="brand"
                                            :title="($user->is_active ? 'Nonaktifkan ' : 'Aktifkan ').$user->name.'?'"
                                            :message="$user->is_active ? 'Karyawan tidak akan bisa login sampai diaktifkan lagi.' : 'Karyawan bisa login kembali.'"
                                            :confirm="$user->is_active ? 'Nonaktifkan' : 'Aktifkan'"
                                            button-class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-confirm-form>
                                        <x-confirm-form :action="route('users.destroy', $user)" :title="'Hapus '.$user->name.'?'"
                                            message="Karyawan yang sudah punya riwayat transaksi tidak bisa dihapus (nonaktifkan saja)." confirm="Hapus">Hapus</x-confirm-form>
                                    @endunless

                                    <template x-teleport="body">
                                        <div x-show="reset" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" @keydown.escape.window="reset = false">
                                            <div class="absolute inset-0 bg-slate-900/50" @click="reset = false"></div>
                                            <form method="POST" action="{{ route('users.reset-password', $user) }}" class="relative w-full max-w-sm space-y-4 rounded-t-3xl bg-white p-6 text-left shadow-xl sm:rounded-2xl">
                                                @csrf
                                                @method('PUT')
                                                <h3 class="text-lg font-bold text-slate-900">Reset password {{ $user->name }}</h3>
                                                <div>
                                                    <x-input-label value="Password baru" />
                                                    <input type="password" name="password" minlength="8" required class="form-input" autocomplete="new-password">
                                                </div>
                                                <div>
                                                    <x-input-label value="Ulangi password baru" />
                                                    <input type="password" name="password_confirmation" minlength="8" required class="form-input" autocomplete="new-password">
                                                </div>
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" class="btn-secondary" @click="reset = false">Batal</button>
                                                    <button class="btn-primary">Simpan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Tidak ada karyawan yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-app-layout>
