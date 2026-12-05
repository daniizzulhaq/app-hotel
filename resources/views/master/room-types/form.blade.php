<x-app-layout :title="$roomType->exists ? 'Ubah Tipe Kamar' : 'Tambah Tipe Kamar'">
    <form method="POST" action="{{ $roomType->exists ? route('room-types.update', $roomType) : route('room-types.store') }}" class="card mx-auto max-w-2xl space-y-4 p-5 sm:p-6">
        @csrf
        @if ($roomType->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <x-field label="Nama tipe" name="name" :value="$roomType->name" required maxlength="50" class="sm:col-span-2" autofocus />
            <x-field label="Kapasitas" name="capacity" type="number" :value="$roomType->capacity" min="1" max="20" required suffix="orang" />
        </div>
        <x-field label="Harga per malam (menginap)" name="price_per_night" type="number" :value="$roomType->price_per_night" min="0" step="1000" required prefix="Rp" inputmode="numeric" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Harga transit per jam" name="transit_price_per_hour" type="number" :value="$roomType->transit_price_per_hour" min="0" step="1000" required prefix="Rp" inputmode="numeric" hint="Dipakai untuk transit jam manual." />
            <x-field label="Harga jam tambahan" name="extra_hour_price" type="number" :value="$roomType->extra_hour_price" min="0" step="1000" required prefix="Rp" inputmode="numeric" hint="Dikenakan bila transit lewat waktu." />
        </div>
        <x-field-textarea label="Deskripsi" name="description" :value="$roomType->description" maxlength="1000" />

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ $roomType->exists ? route('room-types.show', $roomType) : route('room-types.index') }}" class="btn-secondary">Batal</a>
            <x-primary-button>Simpan</x-primary-button>
        </div>
    </form>
</x-app-layout>
