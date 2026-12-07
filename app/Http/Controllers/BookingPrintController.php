<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\HotelSetting;
use App\Services\BillingCalculator;
use App\Services\ThermalPdf;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BookingPrintController extends Controller
{
    public function invoice(Booking $booking, BillingCalculator $billing): View
    {
        return view('print.booking', $this->data($booking, $billing));
    }

    public function invoicePdf(Booking $booking, BillingCalculator $billing, ThermalPdf $pdf): Response
    {
        $data = $this->data($booking, $billing);

        return $pdf->download('print.booking', $data, 'invoice-booking-'.$data['booking']->code.'.pdf');
    }

    private function data(Booking $booking, BillingCalculator $billing): array
    {
        $bookings = Booking::query()
            ->when($booking->invoice_group,
                fn ($query) => $query->where('invoice_group', $booking->invoice_group)->where('guest_id', $booking->guest_id),
                fn ($query) => $query->whereKey($booking->id))
            ->with(['guest', 'room.roomType', 'payments.receiver:id,name', 'creator:id,name'])
            ->orderBy('id')->get();
        $entries = $bookings->map(fn ($item) => ['booking' => $item, 'bill' => $billing->forBooking($item)]);
        $active = $entries->reject(fn ($entry) => $entry['booking']->status === BookingStatus::Cancelled);
        $cancelled = $entries->filter(fn ($entry) => $entry['booking']->status === BookingStatus::Cancelled);

        return [
            'booking' => $bookings->first(),
            'entries' => $entries,
            'bill' => [
                'total' => (int) $active->sum(fn ($entry) => $entry['bill']['total']),
                'paid' => (int) $active->sum(fn ($entry) => $entry['bill']['paid']),
                'due' => (int) $active->sum(fn ($entry) => $entry['bill']['due']),
            ],
            'allCancelled' => $active->isEmpty(),
            'cancelledPaid' => (int) $cancelled->sum(fn ($entry) => $entry['bill']['paid']),
            'hasCheckedIn' => $bookings->contains(fn ($item) => $item->status === BookingStatus::CheckedIn),
            'hotel' => HotelSetting::current(),
            'pdf' => false,
        ];
    }
}
