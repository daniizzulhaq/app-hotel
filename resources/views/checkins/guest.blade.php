<x-app-layout title="Cekin Full Day">
    <div class="mx-auto max-w-xl">
        <x-checkin-navigation />

        @php
            $initial = [
                'guest_id' => old('guest_id', $guest?->id),
                'id_type' => old('id_type', $guest?->id_type?->value ?? 'KTP'),
                'id_number' => old('id_number', $guest?->id_number ?? ''),
                'name' => old('name', $guest?->name ?? ''),
                'address' => old('address', $guest?->address ?? ''),
                'phone' => old('phone', $guest?->phone ?? ''),
                'guest_count' => old('guest_count', $guest?->guest_count ?? 1),
            ];
        @endphp

        <form method="POST" action="{{ route('checkins.guest') }}"
              x-data="checkinGuest(@js($initial), @js(route('guests.search')))"
              @submit="submitting = true" class="card space-y-5 p-5 sm:p-6">
            @csrf
            <input type="hidden" name="guest_id" :value="form.guest_id || ''">
            <input type="hidden" name="room" value="{{ $selectedRoom ?: '' }}">

            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">Langkah 1 dari 3</p>
                <h2 class="mt-1 text-xl font-bold text-slate-900">Data tamu</h2>
                <p class="mt-1 text-sm text-slate-500">Isi data tamu, lalu lanjutkan ke pilihan kamar.</p>
            </div>

            <details class="rounded-xl border border-slate-200 p-3">
                <summary class="cursor-pointer text-sm font-semibold text-brand-700">Cari tamu di Buku Tamu</summary>
                <div class="mt-3 space-y-2">
                    <label for="guest-search" class="sr-only">Cari nama, nomor identitas, atau no. HP</label>
                    <input id="guest-search" type="search" x-model="q" @input.debounce.300ms="search()"
                           class="form-input" placeholder="Nama, nomor identitas, atau no. HP" autocomplete="off">
                    <p x-show="loading" x-cloak class="text-xs text-slate-500" role="status">Mencari tamu…</p>
                    <p x-show="searchError" x-cloak x-text="searchError" class="text-xs text-rose-600" role="alert"></p>
                    <div class="max-h-60 overflow-y-auto divide-y divide-slate-100">
                        <template x-for="item in results" :key="item.id">
                            <button type="button" @click="pick(item)" class="flex min-h-touch w-full flex-col px-2 py-3 text-left hover:bg-brand-50">
                                <span class="text-sm font-semibold" x-text="item.name"></span>
                                <span class="text-xs text-slate-500" x-text="[item.identity, item.phone].filter(Boolean).join(' · ')"></span>
                            </button>
                        </template>
                    </div>
                    <p x-show="searched && !loading && !searchError && !results.length" x-cloak class="text-xs text-slate-500">Tamu tidak ditemukan. Isi data tamu baru di bawah.</p>
                </div>
            </details>

            <div x-show="form.guest_id" x-cloak class="flex items-center justify-between gap-3 rounded-xl bg-brand-50 p-3 text-sm">
                <p class="text-brand-800">Data tamu dari Buku Tamu</p>
                <button type="button" @click="reset()" class="shrink-0 font-semibold text-brand-700">Tamu baru</button>
            </div>
            <x-input-error :messages="$errors->get('guest_id')" />

            <div class="grid grid-cols-3 gap-3">
                <x-field-select label="Identitas" name="id_type" :options="\App\Enums\IdType::options()" :value="$initial['id_type']" x-model="form.id_type" required />
                <x-field label="Nomor identitas" name="id_number" x-model="form.id_number" maxlength="50" required autofocus class="col-span-2" />
            </div>
            <x-field label="Nama tamu" name="name" x-model="form.name" autocomplete="name" maxlength="100" required />
            <x-field-textarea label="Alamat" name="address" x-model="form.address" autocomplete="street-address" maxlength="500" rows="2" required />
            <x-field label="No. HP" name="phone" type="tel" x-model="form.phone" autocomplete="tel" maxlength="20" placeholder="08xxxxxxxxxx" required />
            <x-field label="Jumlah tamu" name="guest_count" type="number" x-model.number="form.guest_count" min="1" max="100" inputmode="numeric" required />

            <div class="space-y-3 border-t border-slate-100 pt-4">
                <p class="text-xs text-slate-500">Data akan tersimpan di Buku Tamu saat dilanjutkan.</p>
                <button type="submit" class="btn-primary w-full" :disabled="submitting">
                    <span x-text="submitting ? 'Menyimpan…' : 'Simpan & Lanjut'"></span>
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
