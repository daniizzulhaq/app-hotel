<x-app-layout :title="$room->exists ? 'Ubah Kamar '.$room->number : 'Tambah Kamar'">
    <form method="POST" action="{{ $room->exists ? route('rooms.update', $room) : route('rooms.store') }}" class="card mx-auto max-w-xl space-y-4 p-5 sm:p-6">
        @csrf
        @if ($room->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Nomor kamar" name="number" :value="$room->number" required maxlength="10" placeholder="101" autofocus />
            <x-field label="Lantai" name="floor" type="number" :value="$room->floor" min="0" max="200" required />
        </div>
        <x-field-select label="Tipe kamar" name="room_type_id" :options="$types" :value="$room->room_type_id" placeholder="Pilih tipe" required />

        @if ($room->exists)
            <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-600">
                Status saat ini:
                <span class="rounded-md px-2 py-0.5 text-xs font-bold {{ $room->status->badgeClasses() }}">{{ $room->status->label() }}</span>.
                Status berubah otomatis dari transaksi. Untuk perubahan manual gunakan tombol <strong>Perbaikan</strong> di daftar kamar.
            </p>
        @endif

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('rooms.index') }}" class="btn-secondary">Batal</a>
            <x-primary-button>Simpan</x-primary-button>
        </div>
    </form>
</x-app-layout>
