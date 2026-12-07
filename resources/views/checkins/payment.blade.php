<x-app-layout :title="'Pelunasan '.$stay->code">
    <div class="mx-auto max-w-2xl space-y-4">
        <a href="{{ route('checkins.index') }}" class="inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500">
            <x-icon name="chevron-left" class="h-4 w-4" /> Daftar tamu cekin
        </a>
        <section class="card space-y-4 p-4 sm:p-5">
            <div>
                <h2 class="text-lg font-bold text-slate-900">{{ $stay->guest->name }}</h2>
                <p class="text-sm text-slate-500">{{ $stay->code }} &middot; Kamar {{ $stay->room->number }}</p>
            </div>
            <dl class="space-y-3 rounded-xl bg-slate-50 p-4 text-sm">
                <div class="flex justify-between gap-3"><dt>Total tagihan saat ini</dt><dd class="font-bold tabular-nums">{{ rupiah($bill['total']) }}</dd></div>
                <div class="flex justify-between gap-3 text-emerald-700"><dt>Sudah dibayar termasuk DP</dt><dd class="font-bold tabular-nums">{{ rupiah($bill['paid']) }}</dd></div>
                <div class="flex justify-between gap-3 border-t border-slate-200 pt-3 font-bold"><dt>Sisa pembayaran</dt><dd class="tabular-nums">{{ rupiah($bill['due']) }}</dd></div>
            </dl>
            <p class="text-sm text-slate-500">Pelunasan bisa dilakukan sekarang. Tamu tetap menginap sampai diproses cekout. Tambahan layanan atau biaya setelah pembayaran akan menjadi tagihan baru.</p>
        </section>
        @if ($bill['due'] > 0)
            <form method="POST" action="{{ route('stays.pay', $stay) }}" class="card space-y-4 p-4 sm:p-5"
                  x-data="{ submitting: false }" @submit="submitting = true" aria-label="Pelunasan sebelum cekout">
                @csrf
                <h2 class="font-bold text-slate-900">Lunasi sisa {{ rupiah($bill['due']) }}</h2>
                <x-payment-fields :methods="$methods" :amount="(string) $bill['due']" :step="1" />
                <button type="submit" class="btn-primary w-full" :disabled="submitting">Lunasi sekarang</button>
                <a href="{{ route('checkins.index') }}" class="btn-secondary w-full">Batal</a>
            </form>
        @else
            <p class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 font-bold text-emerald-700" role="status">Tagihan sudah lunas</p>
        @endif
        <section class="card p-4 sm:p-5">
            <h2 class="mb-3 font-bold text-slate-900">Riwayat pembayaran</h2>
            <ul class="divide-y divide-slate-100">
                @forelse ($stay->payments->sortByDesc('id') as $payment)
                    <li class="flex flex-wrap justify-between gap-2 py-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-700">{{ $payment->method->label() }}</p>
                            <p class="text-xs text-slate-500">{{ tanggal_jam($payment->paid_at) }} &middot; {{ $payment->receiver?->name }}</p>
                        </div>
                        <span class="font-bold tabular-nums text-emerald-700">{{ rupiah($payment->amount) }}</span>
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-500">Belum ada pembayaran.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-app-layout>
