<x-app-layout title="Buku Tamu">
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <x-search-bar :action="route('guests.index')" placeholder="Cari nama atau no. HP tamu…" class="flex-1" />
        <a href="{{ route('guests.create') }}" class="btn-primary"><x-icon name="plus-circle" /> Tambah Tamu</a>
    </div>

    {{-- Tabel (tablet/desktop) --}}
    <div class="card hidden overflow-hidden md:block">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Nama</th><th>No. HP</th><th>Identitas</th><th>Alamat</th><th class="text-center">Kunjungan</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($guests as $guest)
                        <tr>
                            <td><a href="{{ route('guests.show', $guest) }}" class="link">{{ $guest->name }}</a></td>
                            <td>{{ $guest->phone ?? '-' }}</td>
                            <td>{{ $guest->id_type ? $guest->id_type->value.' · '.$guest->id_number : '-' }}</td>
                            <td class="max-w-xs truncate">{{ $guest->address ?? '-' }}</td>
                            <td class="text-center">{{ $guest->stays_count }}×</td>
                            <td>
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('guests.show', $guest) }}" class="btn-sm bg-brand-50 text-brand-700 hover:bg-brand-100">Detail</a>
                                    <a href="{{ route('guests.edit', $guest) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Ubah</a>
                                    <x-confirm-form :action="route('guests.destroy', $guest)" :title="'Hapus '.$guest->name.'?'"
                                        message="Tamu yang sudah punya riwayat menginap/booking tidak bisa dihapus." confirm="Hapus">Hapus</x-confirm-form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Tamu tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Kartu (HP) --}}
    <div class="space-y-2 md:hidden">
        @forelse ($guests as $guest)
            <a href="{{ route('guests.show', $guest) }}" class="card flex items-center gap-3 p-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-100 font-bold text-brand-700">{{ mb_strtoupper(mb_substr($guest->name, 0, 1)) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-semibold text-slate-900">{{ $guest->name }}</span>
                    <span class="block truncate text-xs text-slate-500">{{ $guest->phone ?? 'Tanpa no. HP' }} · {{ $guest->stays_count }} kunjungan</span>
                </span>
                <x-icon name="chevron-right" class="h-5 w-5 text-slate-300" />
            </a>
        @empty
            <div class="card p-8 text-center text-sm text-slate-500">Tamu tidak ditemukan.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $guests->links() }}</div>
</x-app-layout>
