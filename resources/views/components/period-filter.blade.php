{{-- Filter periode: harian / bulanan / rentang tanggal --}}
@props(['period', 'action'])
<form method="GET" action="{{ $action }}" x-data="{ mode: '{{ $period->mode }}' }" {{ $attributes->merge(['class' => 'card flex flex-wrap items-end gap-3 p-4']) }}>
    <div>
        <x-input-label value="Periode" />
        <div class="flex rounded-xl bg-slate-100 p-1">
            @foreach (['harian' => 'Harian', 'bulanan' => 'Bulanan', 'rentang' => 'Rentang'] as $value => $text)
                <label class="cursor-pointer">
                    <input type="radio" name="mode" value="{{ $value }}" x-model="mode" class="peer sr-only">
                    <span class="flex min-h-[36px] items-center rounded-lg px-3 text-sm font-semibold text-slate-500 peer-checked:bg-white peer-checked:text-brand-700 peer-checked:shadow-sm">{{ $text }}</span>
                </label>
            @endforeach
        </div>
    </div>
    <div x-show="mode === 'harian'" x-cloak>
        <x-input-label for="pf-date" value="Tanggal" />
        <input id="pf-date" type="date" name="date" value="{{ $period->from->toDateString() }}" class="form-input" :disabled="mode !== 'harian'">
    </div>
    <div x-show="mode === 'bulanan'" x-cloak>
        <x-input-label for="pf-month" value="Bulan" />
        <input id="pf-month" type="month" name="month" value="{{ $period->from->format('Y-m') }}" class="form-input" :disabled="mode !== 'bulanan'">
    </div>
    <div x-show="mode === 'rentang'" x-cloak class="flex flex-wrap gap-3">
        <div>
            <x-input-label for="pf-from" value="Dari" />
            <input id="pf-from" type="date" name="from" value="{{ $period->from->toDateString() }}" class="form-input" :disabled="mode !== 'rentang'">
        </div>
        <div>
            <x-input-label for="pf-to" value="Sampai" />
            <input id="pf-to" type="date" name="to" value="{{ $period->to->toDateString() }}" class="form-input" :disabled="mode !== 'rentang'">
        </div>
    </div>
    {{ $slot }}
    <button type="submit" class="btn-primary">Tampilkan</button>
</form>
