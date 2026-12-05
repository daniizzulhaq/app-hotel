<x-app-layout title="Kamar">
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <x-search-bar :action="route('rooms.index')" placeholder="Cari nomor kamar…" class="flex-1">
            <select name="floor" class="form-input w-auto" aria-label="Filter lantai">
                <option value="">Semua lantai</option>
                @foreach ($floors as $floor)
                    <option value="{{ $floor }}" @selected((int) request('floor') === $floor)>Lantai {{ $floor }}</option>
                @endforeach
            </select>
            <select name="status" class="form-input w-auto" aria-label="Filter status">
                <option value="">Semua status</option>
                @foreach (\App\Enums\RoomStatus::options() as $v => $l)
                    <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <select name="type" class="form-input w-auto" aria-label="Filter tipe">
                <option value="">Semua tipe</option>
                @foreach ($types as $id => $name)
                    <option value="{{ $id }}" @selected((int) request('type') === $id)>{{ $name }}</option>
                @endforeach
            </select>
        </x-search-bar>
        <a href="{{ route('rooms.create') }}" class="btn-primary"><x-icon name="plus-circle" /> Tambah Kamar</a>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>No. Kamar</th><th>Tipe</th><th>Lantai</th><th>Status</th><th class="text-right">Harga / Malam</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($rooms as $room)
                        <tr>
                            <td><a href="{{ route('board.show', $room) }}" class="link text-base">{{ $room->number }}</a></td>
                            <td>{{ $room->roomType->name }}</td>
                            <td>{{ $room->floor }}</td>
                            <td><span class="rounded-md px-2 py-0.5 text-xs font-bold {{ $room->status->badgeClasses() }}">{{ $room->status->label() }}</span></td>
                            <td class="text-right tabular-nums">{{ rupiah($room->roomType->price_per_night) }}</td>
                            <td>
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('rooms.edit', $room) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Ubah</a>
                                    @if ($room->status === \App\Enums\RoomStatus::Perbaikan)
                                        <x-confirm-form :action="route('rooms.maintenance', $room)" method="PATCH" tone="brand" :title="'Kamar '.$room->number.' selesai perbaikan?'"
                                            message="Status kamar kembali menjadi Tersedia." confirm="Ya, tersedia"
                                            button-class="btn-sm bg-emerald-50 text-emerald-700 hover:bg-emerald-100">Selesai Perbaikan</x-confirm-form>
                                    @elseif (in_array($room->status, [\App\Enums\RoomStatus::Tersedia, \App\Enums\RoomStatus::Dibersihkan], true))
                                        <x-confirm-form :action="route('rooms.maintenance', $room)" method="PATCH" tone="brand" :title="'Tandai kamar '.$room->number.' perbaikan?'"
                                            message="Kamar tidak bisa dipakai untuk cekin, transit, maupun booking sampai selesai perbaikan." confirm="Tandai perbaikan"
                                            button-class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Perbaikan</x-confirm-form>
                                    @endif
                                    <x-confirm-form :action="route('rooms.destroy', $room)" :title="'Hapus kamar '.$room->number.'?'"
                                        message="Kamar yang sedang terisi/dipesan atau punya riwayat transaksi tidak bisa dihapus." confirm="Hapus">Hapus</x-confirm-form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Tidak ada kamar yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $rooms->links() }}</div>
</x-app-layout>
