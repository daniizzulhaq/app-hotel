{{-- Layout cetak: CSS polos agar sama di browser (print) dan PDF (dompdf). --}}
@php
    $narrow = $narrow ?? false;
    $logoSrc = null;
    if ($hotel->logo) {
        $logoSrc = $pdf ? (is_file(storage_path('app/public/'.$hotel->logo)) ? storage_path('app/public/'.$hotel->logo) : null) : $hotel->logoUrl();
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ $hotel->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #1e293b; font-size: {{ $narrow ? '11px' : '12px' }}; background: {{ $pdf ? '#fff' : '#f1f5f9' }}; }
        .sheet { background: #fff; margin: {{ $pdf ? '0' : '24px auto' }}; padding: {{ $narrow ? '12px' : '28px' }}; width: 100%; max-width: {{ $narrow ? '80mm' : '180mm' }}; {{ $pdf ? '' : 'box-shadow: 0 1px 3px rgba(0,0,0,.1); border-radius: 8px;' }} }
        .center { text-align: center; }
        .right { text-align: right; }
        .muted { color: #64748b; }
        .bold { font-weight: bold; }
        .brand { color: #08879C; }
        h1 { font-size: {{ $narrow ? '14px' : '18px' }}; margin: 0; }
        h2 { font-size: {{ $narrow ? '12px' : '15px' }}; margin: 0 0 4px; letter-spacing: .5px; }
        table { width: 100%; border-collapse: collapse; }
        .items td, .items th { padding: 5px 0; border-bottom: 1px dashed #cbd5e1; vertical-align: top; }
        .items th { text-align: left; font-size: 10px; text-transform: uppercase; color: #64748b; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .totals td { padding: 3px 0; }
        .grand td { padding-top: 6px; border-top: 2px solid #1e293b; font-size: {{ $narrow ? '13px' : '15px' }}; font-weight: bold; }
        .hr { border-top: 1px dashed #94a3b8; margin: 10px 0; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; background: #E8F8FB; color: #08879C; font-weight: bold; font-size: 10px; }
        .badge-transit { background: #ede9fe; color: #6d28d9; }
        .stamp { display: inline-block; border: 2px solid #059669; color: #059669; padding: 2px 10px; font-weight: bold; border-radius: 4px; transform: rotate(-4deg); }
        .header-table td { vertical-align: middle; }
        .toolbar { max-width: {{ $narrow ? '80mm' : '180mm' }}; margin: 16px auto 0; display: flex; gap: 8px; flex-wrap: wrap; }
        .toolbar a, .toolbar button { flex: 1; min-height: 44px; border: 0; border-radius: 10px; font: 600 14px Arial, sans-serif; cursor: pointer; text-decoration: none; display: flex; align-items: center; justify-content: center; padding: 0 12px; }
        .btn-p { background: #0AA5BE; color: #fff; }
        .btn-s { background: #fff; color: #334155; border: 1px solid #cbd5e1 !important; }
        .flash { max-width: {{ $narrow ? '80mm' : '180mm' }}; margin: 16px auto 0; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 10px 14px; border-radius: 10px; font: 14px Arial, sans-serif; }
        @media screen and (max-width: 480px) {
            .sheet { margin: 12px auto; padding: 16px; border-radius: 0; }
            .toolbar, .flash { margin: 12px 10px 0; }
            td { overflow-wrap: anywhere; }
        }
        @media print {
            body { background: #fff; }
            .sheet { margin: 0; box-shadow: none; border-radius: 0; max-width: none; }
            .no-print { display: none !important; }
            @page { margin: {{ $narrow ? '0' : '12mm' }}; {{ $narrow ? 'size: 80mm auto;' : '' }} }
        }
    </style>
</head>
<body>
    @unless ($pdf)
        @if (session('success'))
            <div class="flash no-print">{{ session('success') }}</div>
        @endif
        <div class="toolbar no-print">
            <button type="button" class="btn-p" onclick="window.print()">Cetak</button>
            @yield('toolbar')
            <a href="{{ $backUrl ?? url()->previous() }}" class="btn-s">Kembali</a>
        </div>
    @endunless

    <div class="sheet">
        <table class="header-table">
            <tr>
                @if ($logoSrc && ! $narrow)
                    <td style="width: 64px;"><img src="{{ $logoSrc }}" alt="" style="max-width: 56px; max-height: 56px;"></td>
                @endif
                <td class="{{ $narrow ? 'center' : '' }}">
                    <h1>{{ $hotel->name }}</h1>
                    @if ($hotel->address)<div class="muted">{{ $hotel->address }}</div>@endif
                    @if ($hotel->phone)<div class="muted">Telp. {{ $hotel->phone }}</div>@endif
                </td>
            </tr>
        </table>
        <div class="hr"></div>

        @yield('content')

        @if ($hotel->receipt_footer)
            <div class="hr"></div>
            <p class="center muted" style="margin: 0;">{{ $hotel->receipt_footer }}</p>
        @endif
        <p class="center muted" style="margin: 8px 0 0; font-size: 9px;">Dicetak {{ tanggal_jam(now()) }}</p>
    </div>
</body>
</html>
