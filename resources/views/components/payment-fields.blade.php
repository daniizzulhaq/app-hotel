{{--
    Metode bayar + uang diterima + kembalian (tunai).
    $amount = ekspresi Alpine jumlah yang harus dibayar (dievaluasi di scope induk), mis. "total" atau "1500000".
--}}
@props(['methods', 'amount' => '0', 'label' => 'Metode Pembayaran', 'step' => 1000])
<div x-data="{ method: '{{ old('payment_method', 'tunai') }}', received: '{{ old('received') }}' }" {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <div>
        <x-input-label :value="$label" />
        <div class="grid grid-cols-3 gap-2">
            @foreach ($methods as $value => $text)
                <label class="cursor-pointer">
                    <input type="radio" name="payment_method" value="{{ $value }}" x-model="method" class="peer sr-only">
                    <span class="flex min-h-touch items-center justify-center rounded-xl border-2 border-slate-200 bg-white px-2 text-sm font-semibold text-slate-600 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $text }}</span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('payment_method')" />
    </div>

    <div x-show="method === 'tunai' && ({{ $amount }}) > 0" x-cloak class="grid gap-3 sm:grid-cols-2">
        <div>
            <x-input-label for="received" value="Uang diterima" />
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-medium text-slate-500">Rp</span>
                <input id="received" type="number" name="received" min="0" step="{{ $step }}" inputmode="numeric" x-model="received"
                       class="form-input pl-11" placeholder="Kosongkan bila uang pas" :disabled="method !== 'tunai'">
            </div>
            <x-input-error :messages="$errors->get('received')" />
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-xs text-slate-500">Kembalian</p>
            <p class="text-xl font-bold tabular-nums"
               :class="received !== '' && Number(received) < ({{ $amount }}) ? 'text-rose-600' : 'text-emerald-600'"
               x-text="received === '' ? 'Uang pas' : (Number(received) < ({{ $amount }}) ? 'Kurang ' + rupiah(({{ $amount }}) - Number(received)) : rupiah(Number(received) - ({{ $amount }})))"></p>
        </div>
    </div>
</div>
