{{-- Semua dokumen transaksi memakai kertas termal 58 mm, dengan area isi 48 mm. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ $hotel->name }}</title>
    <style>
        @page { margin: 0; @unless ($pdf) size: 58mm 297mm; @endunless }
        @unless ($pdf) @page thermal58 { size: 58mm 297mm; margin: 0; } @endunless
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #000; font-size: 10px; line-height: 1.4; background: {{ $pdf ? '#fff' : '#f1f5f9' }}; }
        .sheet { box-sizing: content-box; width: 48mm; max-width: 48mm; margin: {{ $pdf ? '0' : '16px auto' }}; padding: 3mm 5mm; background: #fff; {{ $pdf ? '' : 'box-shadow: 0 1px 3px rgba(0,0,0,.1);' }} }
        .center { text-align: center; }
        .right { text-align: right; }
        .muted { color: #333; }
        .bold { font-weight: bold; }
        .brand { color: #000; }
        h1 { margin: 0; font-size: 12px; }
        h2 { margin: 0 0 4px; font-size: 11px; }
        p { margin: 6px 0; }
        h1, h2, p, td, th, .document-code { overflow-wrap: anywhere; word-wrap: break-word; }
        .document-heading { margin-bottom: 8px; }
        .document-code { margin: 3px 0 5px; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { vertical-align: top; }
        tr { page-break-inside: avoid; }
        .items td, .items th { padding: 4px 0; border-bottom: 1px dashed #666; }
        .items th { text-align: left; font-size: 9px; }
        .items th.right { text-align: right; }
        .meta td { padding: 2px 0; }
        .meta td:first-child:not(:last-child) { width: 32%; padding-right: 5px; }
        .totals td { padding: 3px 0; }
        .items td.right, .items th.right, .totals td.right, .meta td.right { width: 46%; padding-left: 4px; white-space: nowrap; font-size: 9px; }
        .grand td { padding-top: 6px; border-top: 1px solid #000; font-size: 11px; font-weight: bold; }
        .grand td.right { font-size: 10px; }
        .hr { margin: 8px 0; border-top: 1px dashed #666; }
        .badge { display: inline-block; padding: 2px 3px; font-size: 9px; font-weight: bold; }
        .stamp { display: inline-block; padding: 2px 8px; border: 1px solid #000; font-size: 10px; font-weight: bold; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 6px; width: 58mm; max-width: 100%; margin: 16px auto 0; }
        .toolbar a, .toolbar button { display: flex; flex: 1 1 80px; align-items: center; justify-content: center; min-height: 40px; padding: 6px 10px; border: 0; border-radius: 8px; font: 600 12px Arial, sans-serif; text-decoration: none; cursor: pointer; }
        .toolbar [hidden] { display: none !important; }
        .btn-p { color: #fff; background: #0AA5BE; }
        .btn-s { color: #334155; background: #fff; border: 1px solid #cbd5e1 !important; }
        .flash { width: 58mm; max-width: 100%; margin: 16px auto 0; padding: 10px; border: 1px solid #a7f3d0; border-radius: 8px; color: #065f46; background: #ecfdf5; font: 12px Arial, sans-serif; }
        .print-hint { width: 58mm; max-width: 100%; margin: 8px auto; font: 11px/1.5 Arial, sans-serif; color: #475569; }
        .print-settings { width: 58mm; max-width: 100%; margin: 16px auto 0; font: 12px/1.5 Arial, sans-serif; }
        .print-settings select { display: block; width: 100%; min-height: 40px; margin-top: 4px; padding: 6px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; }
        .print-help { padding: 8px; border: 1px solid #cbd5e1; border-radius: 8px; }
        .print-help summary { cursor: pointer; font-weight: bold; }
        .print-help a { color: #0369a1; }
        @media print {
            html, body { width: 58mm; background: #fff; }
            .sheet { margin: 0; box-shadow: none; @unless ($pdf) page: thermal58; @endunless }
            .no-print { display: none !important; }
        }
    </style>
    @unless ($pdf)
        <style id="thermal-page-size"></style>
        <script src="{{ asset('js/thermal-print.js') }}?v=20261207-4" defer></script>
    @endunless
</head>
<body>
    @unless ($pdf)
        @if (session('success'))
            <div class="flash no-print">{{ session('success') }}</div>
        @endif
        <div class="print-settings no-print">
            <label for="print-method">Cara cetak</label>
            <select id="print-method" aria-describedby="print-method-hint">
                <option value="browser" selected>Pilih printer (dialog cetak)</option>
                <option value="pdf">PDF 58 mm (aplikasi cetak)</option>
                <option value="rawbt">Termal Android (RawBT)</option>
            </select>
        </div>
        <div class="toolbar no-print">
            <button type="button" class="btn-p" id="thermal-print-button" data-pdf-url="{{ $pdfUrl ?? '' }}" data-pdf-filename="{{ $pdfFilename ?? 'nota-58mm.pdf' }}" data-rawbt-fallback-url="{{ asset('print-help.html') }}">Cetak 58 mm</button>
            <button type="button" class="btn-p" id="thermal-share-button" hidden>Pilih aplikasi cetak</button>
            @yield('toolbar')
            <a href="{{ $backUrl ?? url()->previous() }}" class="btn-s">Kembali</a>
        </div>
        <p class="print-hint no-print">Kertas termal 58 mm · skala 100% · matikan header dan footer pada pengaturan cetak.</p>
        <p class="print-hint no-print" id="print-method-hint" aria-live="polite">Tekan Cetak 58 mm untuk membuka dialog pilih printer. Pilih printer termal dan kertas 58 mm.</p>
        <p class="print-hint no-print" id="mobile-print-help" hidden>Jika printer Bluetooth belum muncul, aktifkan layanan cetak yang mendukung printer tersebut di pengaturan Pencetakan Android. Perangkat yang sudah dipasangkan lewat Bluetooth belum tentu tersedia di dialog cetak. Jika pilihan kertas hanya A4/A5, periksa layanan cetak dan dukungan kertas 58 mm.</p>
        <p class="print-hint no-print" id="pdf-print-help">Untuk SmartPrinter atau aplikasi lain, pilih PDF 58 mm, tekan Cetak 58 mm, lalu Pilih aplikasi cetak. Pilih aplikasi yang terhubung ke printer. Jika berbagi file tidak didukung browser, gunakan Unduh PDF lalu buka file tersebut di aplikasi cetak.</p>
        @isset ($pdfUrl)
            <p class="print-hint no-print" id="thermal-pdf-download" hidden><a href="{{ $pdfUrl }}">Unduh PDF 58 mm</a>, lalu buka di aplikasi cetak.</p>
        @endisset
        <details class="print-hint print-help no-print" id="desktop-print-help">
            <summary>Pengaturan printer termal di laptop</summary>
            <p>Pasang driver sesuai merek/model printer termal, lalu hubungkan printer ke laptop.</p>
            <p>Di Windows, buka Pengaturan → Printer &amp; pemindai → pilih printer termal → Preferensi pencetakan. Pilih kertas 58 mm (misalnya 58 × 297 mm atau Roll 58 mm), orientasi tegak, lalu simpan.</p>
            <p>Jadikan printer termal sebagai printer default. Saat mencetak di browser, pilih printer tersebut, skala 100%, margin tanpa tepi, serta matikan header dan footer. Browser biasanya mengingat pilihan printer terakhir.</p>
            <p>Jika ukuran 58 mm belum tersedia, gunakan driver resmi printer yang mendukung kertas 58 mm. Ukuran kertas printer tidak dapat dikunci oleh halaman web.</p>
        </details>
        <details class="print-hint print-help no-print" id="rawbt-help">
            <summary>Pengaturan printer termal Android</summary>
            <p>Pasang <a href="https://play.google.com/store/apps/details?id=ru.a402d.rawbtprinter" target="_blank" rel="noopener noreferrer">RawBT</a>, hubungkan printer di RawBT, lalu pilih lebar 58 mm / 32 karakter. Gunakan printer yang mendukung ESC/POS.</p>
            <p>Pilih “Termal Android (RawBT)” di atas untuk mengirim nota langsung tanpa dialog kertas A4. Jika RawBT belum terbuka, pastikan aplikasinya terpasang dan izinkan browser membukanya.</p>
            <p>Tablet dengan mode desktop tetap bisa memakai pilihan RawBT. Jika browser belum membuka aplikasinya, coba lewat Chrome dan izinkan saat muncul permintaan membuka RawBT.</p>
        </details>
    @endunless

    <div id="thermal-sheet" class="sheet">
        <div class="center">
            <h1>{{ $hotel->name }}</h1>
            @if ($hotel->address)<div class="muted">{{ $hotel->address }}</div>@endif
            @if ($hotel->phone)<div class="muted">Telp. {{ $hotel->phone }}</div>@endif
        </div>
        <div class="hr"></div>

        @yield('content')

        @if ($hotel->receipt_footer)
            <div class="hr"></div>
            <p class="center muted" style="margin: 0;">{{ $hotel->receipt_footer }}</p>
        @endif
        <p class="center muted" style="margin: 8px 0 0; font-size: 8px;">Dicetak {{ tanggal_jam(now()) }}</p>
    </div>
</body>
</html>
