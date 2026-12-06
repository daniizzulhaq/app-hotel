<x-app-layout title="Pengaturan">
    <form method="POST" action="{{ route('settings.update') }}" class="mx-auto max-w-2xl space-y-6">
        @csrf
        @method('PUT')

        <section class="card space-y-4 p-5 sm:p-6">
            <div>
                <h2 class="text-base font-bold text-slate-900">Jam Operasional</h2>
                <p class="text-sm text-slate-500">Cekout standar pukul 12.00. Perpanjangan jam cekout dikenai biaya per kamar.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Jam cekin standar" name="checkin_time" type="time" :value="$setting->checkinHour()" required
                    hint="Tamu boleh masuk kamar mulai jam ini. Cekin lebih awal tetap bisa, tapi diberi tanda." />
                <x-field label="Jam cekout standar" name="checkout_time" type="time" value="12:00" required readonly
                    hint="Tetap pukul 12.00. Tambahan jam dapat dipilih saat reservasi dengan biaya perpanjangan." />
            </div>
            <x-field label="Tarif perpanjangan & telat cekout per jam / kamar" name="late_fee_per_hour" type="number" :value="$setting->late_fee_per_hour" min="0" step="1" required prefix="Rp"
                hint="Tambahan waktu dibulatkan ke atas per jam. Tarif harus diisi untuk mengaktifkan perpanjangan cekout." />
        </section>

        <section class="card space-y-4 p-5 sm:p-6">
            <div>
                <h2 class="text-base font-bold text-slate-900">Pajak & Service</h2>
                <p class="text-sm text-slate-500">Berlaku untuk tagihan menginap (kamar + layanan + denda). Harga transit sudah final.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Pajak" name="tax_percent" type="number" :value="(float) $setting->tax_percent" min="0" max="100" step="0.01" required suffix="%" />
                <x-field label="Service" name="service_percent" type="number" :value="(float) $setting->service_percent" min="0" max="100" step="0.01" required suffix="%" />
            </div>
        </section>

        <section class="card space-y-4 p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Transit & Struk</h2>
            <x-field label="Batas peringatan transit" name="transit_warning_minutes" type="number" :value="$setting->transit_warning_minutes" min="1" max="240" required suffix="menit"
                hint="Countdown berubah kuning & muncul notifikasi saat sisa waktu kurang dari angka ini." />
            <x-field-textarea label="Footer struk / invoice" name="receipt_footer" :value="$setting->receipt_footer" rows="3" maxlength="500" />
        </section>

        <div class="flex justify-end">
            <x-primary-button>Simpan Pengaturan</x-primary-button>
        </div>
    </form>
</x-app-layout>
