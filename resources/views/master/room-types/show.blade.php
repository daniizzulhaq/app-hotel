<x-app-layout :title="'Tipe '.$roomType->name">
    <a href="{{ route('room-types.index') }}" class="mb-4 inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700">
        <x-icon name="chevron-left" class="h-4 w-4" /> Semua tipe kamar
    </a>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $roomType->name }}</h2>
                    <p class="text-sm text-slate-500">{{ $roomType->rooms_count }} kamar · {{ $roomType->capacity }} orang</p>
                </div>
                <a href="{{ route('room-types.edit', $roomType) }}" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200">Ubah</a>
            </div>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Per malam</dt><dd class="font-semibold tabular-nums">{{ rupiah($roomType->price_per_night) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Transit / jam</dt><dd class="font-semibold tabular-nums">{{ rupiah($roomType->transit_price_per_hour) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Jam tambahan</dt><dd class="font-semibold tabular-nums">{{ rupiah($roomType->extra_hour_price) }}</dd></div>
            </dl>
            @if ($roomType->description)
                <p class="mt-4 text-sm text-slate-600">{{ $roomType->description }}</p>
            @endif
        </section>

        <section class="card p-5 lg:col-span-2" x-data="{ editing: null }">
            <h3 class="mb-4 text-base font-bold text-slate-900">Paket Transit</h3>

            <div class="space-y-2">
                @forelse ($roomType->transitPackages as $package)
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="flex flex-wrap items-center gap-3" x-show="editing !== {{ $package->id }}">
                            <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-violet-50 text-violet-700">
                                <span class="text-lg font-bold leading-none">{{ $package->hours }}</span><span class="text-[10px]">jam</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-slate-900">{{ $package->name }}</p>
                                <p class="text-sm tabular-nums text-slate-600">{{ rupiah($package->price) }}
                                    <span class="text-xs text-slate-400">(normal {{ rupiah($package->hours * $roomType->transit_price_per_hour) }})</span></p>
                            </div>
                            @if ($package->is_active)<x-badge tone="emerald">Aktif</x-badge>@else<x-badge>Nonaktif</x-badge>@endif
                            <button type="button" class="btn-sm bg-slate-100 text-slate-700 hover:bg-slate-200" @click="editing = {{ $package->id }}">Ubah</button>
                            <x-confirm-form :action="route('transit-packages.destroy', [$roomType, $package])" :title="'Hapus paket '.$package->name.'?'"
                                message="Paket yang sudah pernah dipakai akan dinonaktifkan saja." confirm="Hapus">Hapus</x-confirm-form>
                        </div>
                        <form x-show="editing === {{ $package->id }}" x-cloak method="POST" action="{{ route('transit-packages.update', [$roomType, $package]) }}"
                              class="grid gap-3 sm:grid-cols-4 sm:items-end">
                            @csrf
                            @method('PUT')
                            <div><x-input-label value="Nama" /><input name="name" value="{{ $package->name }}" required maxlength="50" class="form-input"></div>
                            <div><x-input-label value="Jam" /><input name="hours" type="number" min="1" max="24" value="{{ $package->hours }}" required class="form-input"></div>
                            <div><x-input-label value="Harga (Rp)" /><input name="price" type="number" min="0" step="1000" value="{{ $package->price }}" required class="form-input"></div>
                            <x-toggle name="is_active" label="Aktif" :checked="$package->is_active" />
                            <div class="flex gap-2 sm:col-span-4 sm:justify-end">
                                <button type="button" class="btn-secondary" @click="editing = null">Batal</button>
                                <button class="btn-primary">Simpan</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">Belum ada paket transit untuk tipe ini.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('transit-packages.store', $roomType) }}" class="mt-5 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-4 sm:items-end">
                @csrf
                <p class="text-sm font-bold text-slate-700 sm:col-span-4">Tambah paket</p>
                <x-field label="Nama paket" name="name" placeholder="3 Jam" required maxlength="50" />
                <x-field label="Jumlah jam" name="hours" type="number" min="1" max="24" required />
                <x-field label="Harga" name="price" type="number" min="0" step="1000" required prefix="Rp" />
                <div class="flex items-center justify-between gap-2">
                    <x-toggle name="is_active" label="Aktif" :checked="true" />
                    <button class="btn-primary">Tambah</button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
