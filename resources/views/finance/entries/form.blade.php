@php $isIncome = $type === \App\Enums\CashType::Masuk; @endphp
<x-app-layout :title="($entry->exists ? 'Ubah ' : 'Input ').$type->label()">
    <form method="POST" action="{{ $entry->exists ? route($prefix.'.update', $entry) : route($prefix.'.store') }}" class="card mx-auto max-w-xl space-y-4 p-5 sm:p-6">
        @csrf
        @if ($entry->exists)
            @method('PUT')
        @endif

        <div>
            <x-input-label for="category" value="Kategori" />
            <input id="category" name="category" list="category-list" value="{{ old('category', $entry->category) }}" required maxlength="50" class="form-input"
                   placeholder="{{ $isIncome ? 'Lain-lain' : 'Listrik, Gaji, Perlengkapan…' }}" autocomplete="off">
            <datalist id="category-list">
                @foreach ($categories as $c)
                    <option value="{{ $c }}"></option>
                @endforeach
            </datalist>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($categories as $c)
                    <button type="button" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-200" onclick="document.getElementById('category').value = '{{ $c }}'">{{ $c }}</button>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('category')" />
        </div>
        <x-field label="Jumlah" name="amount" type="number" :value="$entry->amount" min="1" step="500" required prefix="Rp" inputmode="numeric" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field-select label="Metode" name="method" :options="\App\Enums\PaymentMethod::options()" :value="$entry->method" required />
            <x-field label="Tanggal" name="date" type="date" :value="$entry->date?->toDateString()" :max="today()->toDateString()" required />
        </div>
        <x-field label="Keterangan" name="description" :value="$entry->description" maxlength="255" placeholder="Mis. token listrik bulan Desember" />

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route($prefix.'.index') }}" class="btn-secondary">Batal</a>
            <x-primary-button>Simpan</x-primary-button>
        </div>
    </form>
</x-app-layout>
