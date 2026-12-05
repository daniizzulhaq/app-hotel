<x-app-layout title="Profil Hotel">
    <form method="POST" action="{{ route('hotel.update') }}" enctype="multipart/form-data" class="mx-auto max-w-2xl space-y-6"
          x-data="{ preview: @js($hotel->logoUrl()), remove: false }">
        @csrf
        @method('PUT')

        <section class="card space-y-4 p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Identitas Hotel</h2>
            <x-field label="Nama hotel" name="name" :value="$hotel->name" required maxlength="100" />
            <x-field label="Telepon" name="phone" :value="$hotel->phone" type="tel" maxlength="30" />
            <x-field-textarea label="Alamat" name="address" :value="$hotel->address" rows="2" maxlength="255" />
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="mb-4 text-base font-bold text-slate-900">Logo</h2>
            <div class="flex flex-wrap items-center gap-5">
                <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl border border-dashed border-slate-300 bg-slate-50">
                    <template x-if="preview && !remove"><img :src="preview" alt="Logo" class="h-full w-full object-contain"></template>
                    <template x-if="!preview || remove"><x-icon name="building-office" class="h-10 w-10 text-slate-300" /></template>
                </div>
                <div class="space-y-2">
                    <label class="btn-secondary cursor-pointer">
                        Pilih gambar
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only"
                               @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); remove = false }">
                    </label>
                    <p class="text-xs text-slate-500">PNG/JPG/WEBP, maks. 1 MB. Tampil di sidebar, halaman login, dan struk.</p>
                    @if ($hotel->logo)
                        <label class="flex min-h-touch items-center gap-2 text-sm text-rose-600">
                            <input type="checkbox" name="remove_logo" value="1" x-model="remove" class="rounded border-slate-300 text-rose-600"> Hapus logo
                        </label>
                    @endif
                    <x-input-error :messages="$errors->get('logo')" />
                </div>
            </div>
        </section>

        <div class="flex justify-end">
            <x-primary-button>Simpan Profil Hotel</x-primary-button>
        </div>
    </form>
</x-app-layout>
