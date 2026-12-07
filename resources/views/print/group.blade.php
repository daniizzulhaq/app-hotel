@extends('print.layout', ['backUrl' => route('guests.show', $stay->guest_id), 'pdfUrl' => route($receipt ? 'stays.receipt.pdf' : 'stays.invoice.pdf', $stay), 'pdfFilename' => ($receipt ? 'bukti-cekin-' : 'invoice-').$stay->code.'.pdf'])

@section('title', ($receipt ? 'Bukti Cekin ' : 'Invoice ').$stay->code)

@section('toolbar')
    <a href="{{ route('stays.invoice', $stay) }}" class="btn-s">Invoice</a>
    <a href="{{ route($receipt ? 'stays.receipt.pdf' : 'stays.invoice.pdf', $stay) }}" class="btn-s">Unduh PDF</a>
@endsection

@section('content')
    <div class="center document-heading">
        <h2>{{ $receipt ? 'BUKTI CEKIN' : 'INVOICE' }} · {{ $entries->count() }} KAMAR</h2>
        <p class="document-code">{{ $stay->code }}</p>
        @if ($bill['due'] === 0)<span class="stamp">LUNAS</span>@endif
    </div>
    <table class="meta">
        <tr><td class="muted">Tamu</td><td class="bold">{{ $stay->guest->name }}</td></tr>
        @if ($stay->guest->phone)<tr><td class="muted">No. HP</td><td>{{ $stay->guest->phone }}</td></tr>@endif
        <tr><td class="muted">Kamar</td><td>{{ $entries->map(fn ($entry) => $entry['stay']->room->number)->join(', ') }}</td></tr>
    </table>
    @foreach ($entries as $entry)
        @php $roomStay = $entry['stay']; $roomBill = $entry['bill']; @endphp
        <div class="hr"></div>
        <p class="bold">Kamar {{ $roomStay->room->number }} · {{ $roomStay->room->roomType->name }}</p>
        <table class="meta">
            <tr><td class="muted">Durasi</td><td>{{ $roomStay->isTransit() ? 'Transit' : 'Full Day' }} · {{ $roomStay->duration }} {{ $roomStay->type->unit() }}</td></tr>
            <tr><td class="muted">Cekin</td><td>{{ tanggal_jam($roomStay->checked_in_at) }}</td></tr>
            <tr><td class="muted">{{ $roomStay->checked_out_at ? 'Cekout' : 'Jadwal cekout' }}</td><td>{{ tanggal_jam($roomStay->checked_out_at ?? $roomStay->planned_checkout_at) }}</td></tr>
        </table>
        <table class="items">
            <tr><td>{{ $roomStay->isTransit() ? 'Harga sewa' : 'Harga kamar' }}<br>{{ $roomStay->duration }} {{ $roomStay->type->unit() }}@unless ($roomStay->isTransit()) × {{ rupiah($roomStay->nightlyRate()) }}@endunless</td><td class="right">{{ rupiah($roomBill['room_price']) }}</td></tr>
            @foreach ($roomStay->services as $item)
                <tr><td>{{ $item->service->name }} × {{ $item->qty }}</td><td class="right">{{ rupiah($item->subtotal) }}</td></tr>
            @endforeach
            @if ($roomBill['extra_hour_fee'])<tr><td>Jam tambahan</td><td class="right">{{ rupiah($roomBill['extra_hour_fee']) }}</td></tr>@endif
            @if ($roomBill['late_fee'])<tr><td>Denda keterlambatan</td><td class="right">{{ rupiah($roomBill['late_fee']) }}</td></tr>@endif
            @if ($roomBill['checkout_extension_fee'])<tr><td>Perpanjangan cekout {{ $roomBill['checkout_extension_hours'] }} jam</td><td class="right">{{ rupiah($roomBill['checkout_extension_fee']) }}</td></tr>@endif
            @if ($roomBill['tax'])<tr><td>Pajak</td><td class="right">{{ rupiah($roomBill['tax']) }}</td></tr>@endif
            @if ($roomBill['service_charge'])<tr><td>Service</td><td class="right">{{ rupiah($roomBill['service_charge']) }}</td></tr>@endif
            @if ($roomBill['discount_amount'])<tr><td>Diskon</td><td class="right">− {{ rupiah($roomBill['discount_amount']) }}</td></tr>@endif
            <tr class="bold"><td>Subtotal kamar {{ $roomStay->room->number }}</td><td class="right">{{ rupiah($roomBill['total']) }}</td></tr>
        </table>
    @endforeach
    <div class="hr"></div>
    <table class="totals">
        <tr class="grand"><td>{{ $receipt ? 'TOTAL ESTIMASI' : 'TOTAL' }}</td><td class="right">{{ rupiah($bill['total']) }}</td></tr>
        <tr><td>Dibayar</td><td class="right">{{ rupiah($bill['paid']) }}</td></tr>
        <tr class="bold"><td>Sisa tagihan</td><td class="right">{{ rupiah($bill['due']) }}</td></tr>
    </table>
    <p class="bold">Pembayaran</p>
    <table class="meta">
        @foreach ($entries as $entry)
            @foreach ($entry['stay']->payments as $payment)
                <tr><td class="muted">Kamar {{ $entry['stay']->room->number }} · {{ tanggal_jam($payment->paid_at) }} · {{ $payment->method->label() }}</td><td class="right">{{ rupiah($payment->amount) }}</td></tr>
            @endforeach
        @endforeach
    </table>
    @if ($entries->contains(fn ($entry) => $entry['stay']->status === \App\Enums\StayStatus::Aktif))
        <p class="muted">Masih ada kamar aktif. Layanan tambahan dan keterlambatan dihitung sesuai pemakaian setiap kamar saat cekout.</p>
    @endif
    <p class="muted">Petugas: {{ $stay->creator->name }}</p>
@endsection
