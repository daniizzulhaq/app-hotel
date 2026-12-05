<x-app-layout title="Info Aplikasi">
    <div class="mx-auto max-w-2xl space-y-6">
        <section class="card flex items-center gap-4 p-6">
            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-brand-500 text-white">
                <x-icon name="building-office" class="h-8 w-8" />
            </span>
            <div>
                <h2 class="text-xl font-bold text-slate-900">Kasir Resepsionis Hotel</h2>
                <p class="text-sm text-slate-500">Versi <strong>{{ $version }}</strong> · rilis {{ tanggal($releasedAt) }}</p>
            </div>
        </section>

        <section class="card p-6">
            <h3 class="mb-4 text-base font-bold text-slate-900">Kontak Support</h3>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Tim</dt><dd class="font-semibold">{{ $support['name'] }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Telepon</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $support['phone']) }}" class="link">{{ $support['phone'] }}</a></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Email</dt><dd><a href="mailto:{{ $support['email'] }}" class="link">{{ $support['email'] }}</a></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Jam layanan</dt><dd>{{ $support['hours'] }}</dd></div>
            </dl>
            <a href="https://wa.me/{{ $support['whatsapp'] }}" target="_blank" rel="noopener" class="btn mt-5 w-full bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-500">Hubungi via WhatsApp</a>
        </section>

        <section class="card p-6 text-sm text-slate-600">
            <h3 class="mb-2 text-base font-bold text-slate-900">Panduan singkat</h3>
            <ul class="list-inside list-disc space-y-1">
                <li><strong>Menginap</strong> dihitung per malam; pajak & service ditambahkan; telat cekout kena denda per jam.</li>
                <li><strong>Transit</strong> dibayar di depan (paket atau jam manual); lewat waktu kena biaya jam tambahan (dibulatkan ke atas).</li>
                <li>Setelah cekout, kamar berstatus <strong>Dibersihkan</strong> hingga housekeeping menekan <strong>Selesai</strong>.</li>
                <li>Semua pembayaran otomatis tercatat di menu Keuangan.</li>
            </ul>
        </section>
    </div>
</x-app-layout>
