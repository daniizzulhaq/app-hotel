{{--
    Pemilih tamu: cari (nama/no HP) atau tambah tamu baru lewat modal.
    Mengisi input hidden "guest_id".
--}}
@props(['selected' => null, 'required' => true, 'quick' => false])
<div x-data="guestPicker(@js($selected), '{{ route('guests.search') }}', '{{ route('guests.quick-store') }}')" {{ $attributes }}>
    <x-input-label value="Tamu" />
    <input type="hidden" name="guest_id" :value="guest ? guest.id : ''">

    <template x-if="guest">
        <div class="flex items-center gap-3 rounded-xl border-2 border-brand-300 bg-brand-50 p-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-500 font-bold text-white" x-text="guest.name.charAt(0).toUpperCase()"></span>
            <div class="min-w-0 flex-1">
                <p class="truncate font-semibold text-slate-900" x-text="guest.name"></p>
                <p class="truncate text-xs text-slate-500" x-text="guest.phone || 'Tanpa no. HP'"></p>
            </div>
            <button type="button" class="btn-sm bg-white text-slate-600 hover:bg-slate-100" @click="guest = null; $nextTick(() => $refs.search.focus())">Ganti</button>
        </div>
    </template>

    <div x-show="!guest">
        <div class="flex gap-2">
            <div class="relative min-w-0 flex-1">
                <input type="search" x-ref="search" x-model="q" @input.debounce.300ms="search()" @focus="search()"
                       placeholder="Cari nama atau no. HP tamu…" class="form-input" autocomplete="off">
                <div x-show="open && results.length" x-cloak @click.outside="open = false"
                     class="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg">
                    <template x-for="item in results" :key="item.id">
                        <button type="button" class="flex min-h-touch w-full flex-col items-start px-4 py-2 text-left hover:bg-brand-50" @click="pick(item)">
                            <span class="text-sm font-semibold text-slate-800" x-text="item.name"></span>
                            <span class="text-xs text-slate-500" x-text="[item.phone, item.identity].filter(Boolean).join(' · ') || '-'"></span>
                        </button>
                    </template>
                </div>
                <p x-show="open && !loading && q.length > 0 && !results.length" x-cloak class="mt-1.5 text-xs text-slate-500">Tamu tidak ditemukan. Tambahkan tamu baru.</p>
            </div>
            <button type="button" class="btn-secondary shrink-0" @click="openModal()">
                <x-icon name="plus-circle" class="h-5 w-5" /> <span class="hidden sm:inline">Tamu Baru</span>
            </button>
        </div>
    </div>
    <x-input-error :messages="$errors->get('guest_id')" />

    {{-- Modal tambah tamu --}}
    <template x-teleport="body">
        <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" @keydown.escape.window="modal = false">
            <div class="absolute inset-0 bg-slate-900/50" @click="modal = false"></div>
            <form @submit.prevent="save()" class="relative max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-6 shadow-xl sm:rounded-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900">Tambah Tamu Baru</h3>
                    <button type="button" class="-m-2 p-2 text-slate-400 hover:text-slate-600" @click="modal = false" aria-label="Tutup"><x-icon name="x-mark" /></button>
                </div>
                <div class="space-y-4">
                    <div>
                        <x-input-label for="gp-name" value="Nama tamu *" />
                        <input id="gp-name" x-ref="newName" x-model="form.name" class="form-input" required>
                        <p class="mt-1 text-sm text-rose-600" x-text="errors.name" x-show="errors.name"></p>
                    </div>
                    <div>
                        <x-input-label for="gp-phone" value="No. HP" />
                        <input id="gp-phone" type="tel" inputmode="tel" x-model="form.phone" class="form-input" placeholder="08xxxxxxxxxx">
                        <p class="mt-1 text-sm text-rose-600" x-text="errors.phone" x-show="errors.phone"></p>
                    </div>
                    @unless ($quick)
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <x-input-label for="gp-idtype" value="Identitas" />
                                <select id="gp-idtype" x-model="form.id_type" class="form-input">
                                    <option value="">-</option>
                                    @foreach (\App\Enums\IdType::options() as $v => $l)
                                        <option value="{{ $v }}">{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-2">
                                <x-input-label for="gp-idnum" value="Nomor identitas" />
                                <input id="gp-idnum" x-model="form.id_number" class="form-input">
                                <p class="mt-1 text-sm text-rose-600" x-text="errors.id_number" x-show="errors.id_number"></p>
                            </div>
                        </div>
                        <div>
                            <x-input-label for="gp-address" value="Alamat" />
                            <textarea id="gp-address" x-model="form.address" rows="2" class="form-input py-2.5"></textarea>
                        </div>
                    @else
                        <p class="text-xs text-slate-500">Untuk transit cukup nama & no. HP. Data identitas bisa dilengkapi nanti di Buku Tamu.</p>
                    @endunless
                </div>
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" class="btn-secondary" @click="modal = false">Batal</button>
                    <button type="submit" class="btn-primary" :disabled="saving" x-text="saving ? 'Menyimpan…' : 'Simpan & Pilih'"></button>
                </div>
            </form>
        </div>
    </template>
</div>
