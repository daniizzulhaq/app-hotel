<x-app-layout :title="'Pembayaran Booking '.$booking->code">
    <div class="mx-auto max-w-2xl space-y-4">
        <a href="{{ route('bookings.index') }}" class="inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500">
            <x-icon name="chevron-left" class="h-4 w-4" /> Daftar booking
        </a>

        <section class="card space-y-4 p-4 sm:p-5">
            <div>
                <h2 class="text-lg font-bold text-slate-900">{{ $booking->guest->name }}</h2>
                <p class="text-sm text-slate-500">{{ $booking->code }} · Kamar {{ $booking->room->number }} · {{ $booking->nights() }} malam</p>
                <p class="mt-1 text-sm text-slate-500">{{ tanggal($booking->check_in_date, 'd-m-Y') }} → {{ tanggal($booking->check_out_date, 'd-m-Y') }}</p>
            </div>
            <dl class="space-y-3 rounded-xl bg-slate-50 p-4 text-sm">
                @if ($bill['discount_amount'] > 0)
                    <div class="flex justify-between gap-3"><dt>Harga kamar sebelum diskon</dt><dd class="tabular-nums">{{ rupiah($bill['gross_total']) }}</dd></div>
                    <div class="flex justify-between gap-3 text-emerald-700"><dt>Diskon</dt><dd class="tabular-nums">− {{ rupiah($bill['discount_amount']) }}</dd></div>
                @endif
                <div class="flex justify-between gap-3"><dt>Total kamar</dt><dd class="font-bold tabular-nums" data-booking-total>{{ rupiah($bill['total']) }}</dd></div>
                <div class="flex justify-between gap-3 text-emerald-700"><dt>Sudah dibayar</dt><dd class="font-bold tabular-nums" data-booking-paid>{{ rupiah($bill['paid']) }}</dd></div>
                <div class="flex justify-between gap-3 border-t border-slate-200 pt-3 font-bold {{ $bill['due'] > 0 ? 'text-rose-600' : 'text-emerald-700' }}"><dt>Sisa pembayaran</dt><dd class="tabular-nums" data-booking-due>{{ rupiah($bill['due']) }}</dd></div>
            </dl>
            <p class="text-xs text-slate-500">Total mengikuti tanggal booking dan tarif yang tercatat saat pemesanan. Tambahan layanan atau perpanjangan dihitung saat cekin atau cekout.</p>
            <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" rel="noopener" class="btn-secondary w-full"><x-icon name="document-text" /> Cetak invoice booking</a>
        </section>

        @if ($bill['due'] > 0)
            <form method="POST" action="{{ route('bookings.pay', $booking) }}" class="card space-y-4 p-4 sm:p-5" aria-label="Pembayaran sisa booking"
                x-data="{ amount: @js(old('payment_amount', $bill['due'])), due: {{ $bill['due'] }}, submitting: false, get payAmount() { return Number(this.amount) || 0 } }"
                @submit="submitting = true">
                @csrf
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-bold text-slate-900">Bayar sisa</h2>
                    <button type="button" class="link min-h-touch text-sm" @click="amount = due">Isi seluruh sisa</button>
                </div>
                <x-field label="Jumlah bayar sekarang" name="payment_amount" type="number" min="1" :max="min($bill['due'], 1000000000)" step="1" prefix="Rp" inputmode="numeric" x-model="amount" required hint="Bisa bayar sebagian lagi atau langsung lunasi seluruh sisa." />
                <x-payment-fields :methods="$methods" amount="payAmount" :step="1" />
                <div class="flex justify-between gap-3 rounded-xl bg-brand-50 p-3 text-sm font-semibold text-brand-700" aria-live="polite">
                    <span>Sisa setelah pembayaran</span><span class="tabular-nums" x-text="rupiah(Math.max(0, due - payAmount))"></span>
                </div>
                <button type="submit" class="btn-primary w-full" :disabled="submitting || payAmount <= 0 || payAmount > due" x-text="submitting ? 'Menyimpan…' : 'Simpan pembayaran'">Simpan pembayaran</button>
            </form>
        @else
            <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 font-bold text-emerald-700" role="status">
                <x-icon name="check-circle" /> Pembayaran booking lunas
            </div>
        @endif

        <section class="card p-4 sm:p-5">
            <h2 class="mb-3 font-bold text-slate-900">Riwayat pembayaran</h2>
            <ul class="divide-y divide-slate-100">
                @forelse ($booking->payments->sortByDesc('id') as $payment)
                    <li class="flex flex-wrap justify-between gap-2 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-700">{{ $payment->method->label() }}</p>
                            <p class="text-xs text-slate-500">{{ tanggal_jam($payment->paid_at) }} · {{ $payment->receiver?->name }}</p>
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
