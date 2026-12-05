<x-app-layout title="Layanan">
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <x-search-bar :action="route('services.index')" placeholder="Cari layanan…" class="flex-1" />
        <a href="{{ route('services.create') }}" class="btn-primary"><x-icon name="plus-circle" /> Tambah Layanan</a>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Layanan</th><th class="text-right">Harga</th><th class="text-center">Dipakai</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($services as $service)
                        <tr>
                            <td class="font-semibold text-slate-900">{{ $service->name }}</td>
                            <td class="text-right tabular-nums">{{ rupiah($service->price) }}</td>
                            <td class="text-center">{{ $service->stay_services_count }}×</td>
                            <td>@if ($service->is_active)<x-badge tone="emerald">Aktif</x-badge>@else<x-badge>Nonaktif</x-badge>@endif</td>
                            <td>
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('services.edit', $service) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Ubah</a>
                                    <form method="POST" action="{{ route('services.toggle', $service) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">{{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    <x-confirm-form :action="route('services.destroy', $service)" :title="'Hapus '.$service->name.'?'"
                                        message="Layanan yang sudah pernah dipakai akan dinonaktifkan saja." confirm="Hapus">Hapus</x-confirm-form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada layanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $services->links() }}</div>
</x-app-layout>
