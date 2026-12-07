{{-- Invoice menginap dan transit: termal 58 mm. --}}
@extends('print.layout', ['backUrl' => route('history.show', $stay), 'pdfUrl' => route('stays.invoice.pdf', $stay), 'pdfFilename' => 'invoice-'.$stay->code.'.pdf'])

@section('title', ($stay->isTransit() ? 'Struk ' : 'Invoice ').$stay->code)

@section('toolbar')
    <a href="{{ route('stays.invoice.pdf', $stay) }}" class="btn-s">Unduh PDF</a>
@endsection

@section('content')
    <div class="center document-heading">
        <h2>{{ $stay->isTransit() ? 'STRUK TRANSIT' : 'INVOICE' }}</h2>
        <p class="document-code">{{ $stay->code }}</p>
        @if ($bill['due'] === 0)
            <span class="stamp">LUNAS</span>
        @elseif ($stay->status === \App\Enums\StayStatus::Aktif)
            <span class="muted">(belum cekout)</span>
        @endif
    </div>

    <table class="meta" style="margin-top: 8px;">
        <tr><td class="muted">Tamu</td><td class="bold">{{ $stay->guest->name }}</td></tr>
        @if ($stay->guest->phone)<tr><td class="muted">No. HP</td><td>{{ $stay->guest->phone }}</td></tr>@endif
        <tr><td class="muted">Kamar</td><td>{{ $stay->room->number }} ({{ $stay->room->roomType->name }})</td></tr>
        <tr><td class="muted">Cekin</td><td>{{ tanggal_jam($stay->checked_in_at) }}</td></tr>
        <tr><td class="muted">Cekout</td><td>{{ $stay->checked_out_at ? tanggal_jam($stay->checked_out_at) : 'Jadwal '.tanggal_jam($stay->planned_checkout_at) }}</td></tr>
        @if ($stay->booking)<tr><td class="muted">Booking</td><td>{{ $stay->booking->code }}</td></tr>@endif
    </table>

    <table class="items" style="margin-top: 10px;">
        <thead><tr><th>Keterangan</th><th class="right">Jumlah</th></tr></thead>
        <tbody>
            <tr>
                <td>
                    @if ($stay->isTransit())
                        Sewa transit {{ $stay->duration }} jam{{ $stay->transitPackage ? ' (Paket '.$stay->transitPackage->name.')' : '' }}
                    @else
                        Kamar {{ $stay->duration }} malam × {{ rupiah($stay->nightlyRate()) }}
                    @endif
                </td>
                <td class="right">{{ rupiah($bill['room_price']) }}</td>
            </tr>
            @foreach ($stay->services as $item)
                <tr><td>{{ $item->service->name }} × {{ $item->qty }} @ {{ rupiah($item->price) }}</td><td class="right">{{ rupiah($item->subtotal) }}</td></tr>
            @endforeach
            @if ($bill['extra_hour_fee'] > 0)
                <tr><td>Jam tambahan {{ $bill['extra_hours'] }} jam × {{ rupiah($stay->room->roomType->extra_hour_price) }}</td><td class="right">{{ rupiah($bill['extra_hour_fee']) }}</td></tr>
            @endif
            @if ($bill['late_fee'] > 0)
                <tr><td>Denda keterlambatan cekout</td><td class="right">{{ rupiah($bill['late_fee']) }}</td></tr>
            @endif
            @if ($bill['checkout_extension_fee'] > 0)
                <tr><td>Perpanjangan cekout {{ $bill['checkout_extension_hours'] }} jam</td><td class="right">{{ rupiah($bill['checkout_extension_fee']) }}</td></tr>
            @endif
        </tbody>
    </table>

    <table class="totals" style="margin-top: 6px;">
        @unless ($stay->isTransit())
            <tr><td>Subtotal</td><td class="right">{{ rupiah($bill['total'] + $bill['discount_amount'] - $bill['tax'] - $bill['service_charge']) }}</td></tr>
            @if ($bill['tax'] > 0)<tr><td>Pajak</td><td class="right">{{ rupiah($bill['tax']) }}</td></tr>@endif
            @if ($bill['service_charge'] > 0)<tr><td>Service</td><td class="right">{{ rupiah($bill['service_charge']) }}</td></tr>@endif
        @endunless
        @if ($bill['discount_amount'] > 0)
            <tr><td>Diskon</td><td class="right">− {{ rupiah($bill['discount_amount']) }}</td></tr>
        @endif
        <tr class="grand"><td>TOTAL</td><td class="right">{{ rupiah($bill['total']) }}</td></tr>
    </table>

    <div class="hr"></div>
    <table class="meta">
        <tr><td colspan="2" class="bold">Pembayaran</td></tr>
        @forelse ($stay->payments->sortBy('paid_at') as $payment)
            <tr>
                <td class="muted">{{ tanggal_jam($payment->paid_at) }} · {{ $payment->method->label() }}{{ $payment->booking_id ? ' (DP booking)' : '' }}</td>
                <td class="right">{{ rupiah($payment->amount) }}</td>
            </tr>
        @empty
            <tr><td class="muted" colspan="2">Belum ada pembayaran.</td></tr>
        @endforelse
        <tr><td class="bold">Total dibayar</td><td class="right bold">{{ rupiah($bill['paid']) }}</td></tr>
        @if ($bill['due'] > 0)
            <tr><td class="bold">Sisa tagihan</td><td class="right bold">{{ rupiah($bill['due']) }}</td></tr>
        @endif
    </table>
    <p class="muted" style="margin: 10px 0 0;">Petugas: {{ $stay->payments->last()?->receiver?->name ?? $stay->creator->name }}</p>
@endsection
