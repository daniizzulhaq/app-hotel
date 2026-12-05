<x-app-layout title="Tipe Kamar">
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <x-search-bar :action="route('room-types.index')" placeholder="Cari tipe kamar…" class="flex-1" />
        <a href="{{ route('room-types.create') }}" class="btn-primary"><x-icon name="plus-circle" /> Tambah Tipe</a>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tipe</th><th class="text-right">Per Malam</th><th class="text-right">Transit / Jam</th>
                        <th class="text-right">Jam Tambahan</th><th class="text-center">Kapasitas</th><th class="text-center">Kamar</th>
                        <th class="text-center">Paket</th><th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roomTypes as $type)
                        <tr>
                            <td><a href="{{ route('room-types.show', $type) }}" class="link">{{ $type->name }}</a></td>
                            <td class="text-right tabular-nums">{{ rupiah($type->price_per_night) }}</td>
                            <td class="text-right tabular-nums">{{ rupiah($type->transit_price_per_hour) }}</td>
                            <td class="text-right tabular-nums">{{ rupiah($type->extra_hour_price) }}</td>
                            <td class="text-center">{{ $type->capacity }} org</td>
                            <td class="text-center">{{ $type->rooms_count }}</td>
                            <td class="text-center">{{ $type->transit_packages_count }}</td>
                            <td>
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('room-types.show', $type) }}" class="btn-sm bg-violet-50 text-violet-700 hover:bg-violet-100">Paket Transit</a>
                                    <a href="{{ route('room-types.edit', $type) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Ubah</a>
                                    <x-confirm-form :action="route('room-types.destroy', $type)" :title="'Hapus tipe '.$type->name.'?'"
                                        message="Tipe kamar yang masih dipakai kamar tidak bisa dihapus." confirm="Hapus">Hapus</x-confirm-form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Belum ada tipe kamar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $roomTypes->links() }}</div>
</x-app-layout>
