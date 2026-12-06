<x-app-layout :title="$guest->exists ? 'Ubah Data Tamu' : 'Tambah Tamu'">
    <form method="POST" action="{{ $guest->exists ? route('guests.update', $guest) : route('guests.store') }}" class="card mx-auto max-w-2xl space-y-4 p-5 sm:p-6">
        @csrf
        @if ($guest->exists)
            @method('PUT')
        @endif

        <x-field label="Nama tamu" name="name" :value="$guest->name" required maxlength="100" autofocus />
        <x-field label="No. HP" name="phone" type="tel" inputmode="tel" :value="$guest->phone" maxlength="20" placeholder="08xxxxxxxxxx" />
        <div class="grid gap-4 sm:grid-cols-3">
            <x-field-select label="Jenis identitas" name="id_type" :options="\App\Enums\IdType::options()" :value="$guest->id_type" placeholder="- Pilih -" />
            <x-field label="Nomor identitas" name="id_number" :value="$guest->id_number" maxlength="50" class="sm:col-span-2" />
        </div>
        <x-field-textarea label="Alamat" name="address" :value="$guest->address" maxlength="500" />
        <x-field label="Jumlah tamu" name="guest_count" type="number" :value="$guest->guest_count ?? 1" min="1" max="100" required />

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ $guest->exists ? route('guests.show', $guest) : route('guests.index') }}" class="btn-secondary">Batal</a>
            <x-primary-button>Simpan</x-primary-button>
        </div>
    </form>
</x-app-layout>
