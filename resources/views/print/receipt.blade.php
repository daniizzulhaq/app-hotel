{{-- Bukti cekin (menginap) / tiket transit --}}
@extends('print.layout', ['backUrl' => $stay->isTransit() ? route('transits.index') : route('dashboard'), 'pdfUrl' => route('stays.receipt.pdf', $stay), 'pdfFilename' => 'bukti-cekin-'.$stay->code.'.pdf'])

@section('toolbar')
    <a href="{{ route('stays.receipt.pdf', $stay) }}" class="btn-s">Unduh PDF</a>
@endsection

@section('title', ($stay->isTransit() ? 'Tiket Transit ' : 'Bukti Cekin ').$stay->code)

@section('content')
    <h2 class="center">{{ $stay->isTransit() ? 'TIKET TRANSIT' : 'BUKTI CEKIN' }}</h2>
    <p class="center" style="margin: 0 0 10px;"><span class="badge {{ $stay->isTransit() ? 'badge-transit' : '' }}">{{ $stay->code }}</span> @if ($bill['due'] === 0)<span class="stamp">LUNAS</span>@endif</p>

    <table class="meta">
        <tr><td class="muted">Tamu</td><td class="bold">{{ $stay->guest->name }}</td></tr>
        @if ($stay->guest->phone)<tr><td class="muted">No. HP</td><td>{{ $stay->guest->phone }}</td></tr>@endif
        @if ($stay->guest->id_type)<tr><td class="muted">Identitas</td><td>{{ $stay->guest->id_type->value }} {{ $stay->guest->id_number }}</td></tr>@endif
        <tr><td class="muted">Kamar</td><td class="bold">{{ $stay->room->number }} ({{ $stay->room->roomType->name }})</td></tr>
        <tr><td class="muted">Jenis</td><td>{{ $stay->type->label() }} · {{ $stay->duration }} {{ $stay->type->unit() }}{{ $stay->transitPackage ? ' (Paket '.$stay->transitPackage->name.')' : '' }}</td></tr>
        <tr><td class="muted">Cekin</td><td>{{ tanggal_jam($stay->checked_in_at) }}</td></tr>
        <tr><td class="muted">{{ $stay->isTransit() ? 'Berakhir' : 'Cekout paling lambat' }}</td><td class="bold">{{ tanggal($stay->planned_checkout_at, 'l, j F Y') }}, jam {{ $stay->planned_checkout_at->format('H:i') }}</td></tr>
        @if ($stay->booking)<tr><td class="muted">Booking</td><td>{{ $stay->booking->code }}</td></tr>@endif
    </table>

    <div class="hr"></div>
    <table class="totals">
        <tr><td>{{ $stay->isTransit() ? 'Harga sewa' : 'Harga kamar' }}@unless ($stay->isTransit())<br>{{ $stay->duration }} malam × {{ rupiah($stay->nightlyRate()) }}@endunless</td><td class="right">{{ rupiah($stay->room_price) }}</td></tr>
        @foreach ($stay->services as $item)
            <tr><td>{{ $item->service->name }} × {{ $item->qty }}</td><td class="right">{{ rupiah($item->subtotal) }}</td></tr>
        @endforeach
        @if ($stay->checkout_extension_fee)
            <tr><td>Perpanjangan cekout {{ $stay->checkout_extension_hours }} jam</td><td class="right">{{ rupiah($stay->checkout_extension_fee) }}</td></tr>
        @endif
        @unless ($stay->isTransit())
            @if ($stay->tax > 0)<tr><td>Pajak</td><td class="right">{{ rupiah($stay->tax) }}</td></tr>@endif
            @if ($stay->service_charge > 0)<tr><td>Service</td><td class="right">{{ rupiah($stay->service_charge) }}</td></tr>@endif
            @if ($stay->discount_amount)<tr><td>Diskon</td><td class="right">− {{ rupiah($stay->discount_amount) }}</td></tr>@endif
            <tr class="grand"><td>Total estimasi</td><td class="right">{{ rupiah($stay->total) }}</td></tr>
        @endunless
        <tr><td class="bold">Dibayar</td><td class="right bold">{{ rupiah($stay->down_payment) }}</td></tr>
        @unless ($stay->isTransit())
            <tr><td>Sisa saat cekout</td><td class="right">{{ rupiah(max(0, $stay->total - $stay->down_payment)) }}</td></tr>
        @endunless
    </table>

    @if ($stay->payments->isNotEmpty())
        <div class="hr"></div>
        <table class="meta">
            @foreach ($stay->payments as $payment)
                <tr><td class="muted">{{ tanggal_jam($payment->paid_at) }} · {{ $payment->method->label() }}</td><td class="right">{{ rupiah($payment->amount) }}</td></tr>
            @endforeach
        </table>
    @endif

    @if ($stay->isTransit())
        <p class="center muted" style="margin-top: 10px;">Lewat waktu dikenakan {{ rupiah($stay->room->roomType->extra_hour_price) }}/jam (dibulatkan ke atas).</p>
    @else
        @php $hs = \App\Models\HotelSetting::current(); @endphp
        <p class="muted" style="margin-top: 10px;">
            Jam cekin mulai {{ $hs->checkinHour() }} · jam cekout paling lambat {{ $hs->checkoutHour() }}.
            @if ($hs->late_fee_per_hour > 0)
                Lewat jam {{ $stay->planned_checkout_at->format('H:i') }} dikenakan denda {{ rupiah($hs->late_fee_per_hour) }}/jam (dibulatkan ke atas).
            @endif
            Layanan tambahan ditagihkan saat cekout.
        </p>
        <table style="margin-top: 28px;">
            <tr>
                <td class="center" style="width: 50%;">Tamu<br><br><br>( {{ $stay->guest->name }} )</td>
                <td class="center">Resepsionis<br><br><br>( {{ $stay->creator->name }} )</td>
            </tr>
        </table>
    @endif
@endsection
