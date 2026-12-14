@extends('print.layout', ['backUrl' => route('bookings.index'), 'pdfUrl' => route('bookings.invoice.pdf', $booking), 'pdfFilename' => 'invoice-booking-'.$booking->code.'.pdf'])

@section('title', 'Invoice Booking '.$booking->code)

@section('toolbar')
    <a href="{{ route('bookings.invoice.pdf', $booking) }}" class="btn-s">Unduh PDF</a>
@endsection

@section('content')
    <div class="center document-heading">
        <h2>INVOICE BOOKING</h2>
        <p class="muted">Bukti pemesanan kamar · {{ $entries->count() }} kamar</p>
        <p class="document-code">{{ $booking->code }}</p>
        <span class="stamp">{{ $allCancelled ? 'DIBATALKAN' : ($bill['due'] === 0 ? 'LUNAS' : ($bill['paid'] > 0 ? 'DP DITERIMA' : 'BELUM DIBAYAR')) }}</span>
    </div>
    <table class="meta">
        <tr><td class="muted">Tamu</td><td class="bold">{{ $booking->guest->name }}</td></tr>
        @if ($booking->guest->address)<tr><td class="muted">Alamat</td><td>{{ $booking->guest->address }}</td></tr>@endif
        @if ($booking->guest->phone)<tr><td class="muted">No. HP</td><td>{{ $booking->guest->phone }}</td></tr>@endif
        <tr><td class="muted">Dipesan</td><td>{{ tanggal_jam($booking->created_at) }}</td></tr>
    </table>
    @foreach ($entries as $entry)
        @php $roomBooking = $entry['booking']; $roomBill = $entry['bill']; @endphp
        <div class="hr"></div>
        <p class="bold">Kamar {{ $roomBooking->room->number }} · {{ $roomBooking->room->roomType->name }}</p>
        <p class="document-code">{{ $roomBooking->code }} · {{ $roomBooking->status->label() }}</p>
        <table class="meta">
            <tr><td class="muted">Cekin</td><td>{{ tanggal($roomBooking->check_in_date, 'j M Y') }}, {{ $hotel->checkinHour() }}</td></tr>
            <tr><td class="muted">Cekout</td><td>{{ tanggal($roomBooking->check_out_date, 'j M Y') }}, {{ $hotel->checkoutHour() }}</td></tr>
            <tr><td class="muted">Durasi</td><td>{{ $roomBooking->nights() }} malam</td></tr>
        </table>
        <table class="items">
            <tr><td>Harga kamar<br>{{ $roomBooking->nights() }} malam × {{ rupiah($roomBooking->nightly_rate ?? $roomBooking->room->roomType->price_per_night) }}</td><td class="right">{{ rupiah($roomBill['gross_total']) }}</td></tr>
            @if ($roomBill['discount_amount'] > 0)
                <tr><td>Diskon</td><td class="right">− {{ rupiah($roomBill['discount_amount']) }}</td></tr>
                <tr class="bold"><td>Total setelah diskon</td><td class="right">{{ rupiah($roomBill['total']) }}</td></tr>
            @endif
            <tr><td>DP / dibayar</td><td class="right">{{ rupiah($roomBill['paid']) }}</td></tr>
            @if ($roomBooking->status !== \App\Enums\BookingStatus::Cancelled)
                <tr class="bold"><td>Sisa kamar {{ $roomBooking->room->number }}</td><td class="right">{{ rupiah($roomBill['due']) }}</td></tr>
            @endif
        </table>
        @if ($roomBooking->status === \App\Enums\BookingStatus::Cancelled)
            <p class="bold">DIBATALKAN — kamar ini tidak termasuk total booking aktif.</p>
        @endif
        @if ($roomBooking->notes)<p class="muted">Catatan: {{ $roomBooking->notes }}</p>@endif
    @endforeach
    <div class="hr"></div>
    <table class="totals">
        <tr class="grand"><td>TOTAL BOOKING{{ $entries->contains(fn ($entry) => $entry['booking']->status === \App\Enums\BookingStatus::Cancelled) ? ' AKTIF' : '' }}</td><td class="right" data-booking-invoice-total>{{ rupiah($bill['total']) }}</td></tr>
        <tr><td>DP / dibayar</td><td class="right" data-booking-invoice-paid>{{ rupiah($bill['paid']) }}</td></tr>
        <tr class="bold"><td>Sisa pembayaran</td><td class="right" data-booking-invoice-due>{{ rupiah($bill['due']) }}</td></tr>
    </table>
    @if ($cancelledPaid > 0)
        <p class="muted">DP kamar dibatalkan: {{ rupiah($cancelledPaid) }}. Tetap tercatat sebagai pemasukan dan tidak mengurangi tagihan kamar aktif.</p>
    @endif
    <p class="bold">Riwayat pembayaran booking</p>
    <table class="meta">
        @forelse ($entries->flatMap(fn ($entry) => $entry['booking']->payments->map(fn ($payment) => ['payment' => $payment, 'room' => $entry['booking']->room->number])) as $item)
            <tr><td class="muted">Kamar {{ $item['room'] }} · {{ tanggal_jam($item['payment']->paid_at) }} · {{ $item['payment']->method->label() }}</td><td class="right">{{ rupiah($item['payment']->amount) }}</td></tr>
        @empty
            <tr><td>Belum ada pembayaran.</td></tr>
        @endforelse
    </table>
    @unless ($allCancelled)<p class="muted">Simpan invoice ini sebagai bukti booking dan tunjukkan saat cekin.</p>@endunless
    @if ($hasCheckedIn)<p class="muted">Pembayaran setelah cekin tercantum pada invoice menginap.</p>@endif
    <p class="muted">Petugas: {{ $booking->creator->name }}</p>
@endsection
