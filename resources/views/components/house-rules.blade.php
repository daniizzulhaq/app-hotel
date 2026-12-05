{{-- Aturan jam hotel: jam cekin, batas jam cekout, denda telat. Diambil dari menu Pengaturan. --}}
@php $s = \App\Models\HotelSetting::current(); @endphp
<div {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-2 sm:grid-cols-3']) }}>
    <div class="rounded-xl bg-brand-50 px-3 py-2">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">Jam cekin</p>
        <p class="text-lg font-bold text-slate-900">mulai {{ $s->checkinHour() }}</p>
    </div>
    <div class="rounded-xl bg-amber-50 px-3 py-2">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Jam cekout</p>
        <p class="text-lg font-bold text-slate-900">maks. {{ $s->checkoutHour() }}</p>
    </div>
    <div class="col-span-2 rounded-xl bg-slate-50 px-3 py-2 sm:col-span-1">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Lewat jam cekout</p>
        <p class="text-sm font-semibold text-slate-800">
            {{ $s->late_fee_per_hour > 0 ? 'Denda '.rupiah($s->late_fee_per_hour).'/jam' : 'Tanpa denda' }}
        </p>
    </div>
</div>
