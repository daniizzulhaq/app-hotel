<x-app-layout :title="$service->exists ? 'Ubah Layanan' : 'Tambah Layanan'">
    <form method="POST" action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}" class="card mx-auto max-w-xl space-y-4 p-5 sm:p-6">
        @csrf
        @if ($service->exists)
            @method('PUT')
        @endif

        <x-field label="Nama layanan" name="name" :value="$service->name" required maxlength="100" autofocus />
        <x-field label="Harga" name="price" type="number" :value="$service->price" min="0" step="500" required prefix="Rp" inputmode="numeric" />
        <x-toggle name="is_active" label="Aktif" :checked="$service->is_active" hint="Layanan nonaktif tidak muncul saat menambah layanan tamu." />

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('services.index') }}" class="btn-secondary">Batal</a>
            <x-primary-button>Simpan</x-primary-button>
        </div>
    </form>
</x-app-layout>
