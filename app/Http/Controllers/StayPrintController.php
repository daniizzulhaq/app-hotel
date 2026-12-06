<?php

namespace App\Http\Controllers;

use App\Enums\StayStatus;
use App\Models\HotelSetting;
use App\Models\Stay;
use App\Services\BillingCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Bukti cekin, invoice menginap, dan struk transit (print-friendly + PDF).
 */
class StayPrintController extends Controller
{
    public function receipt(Stay $stay): View
    {
        $data = $this->data($stay);

        return view($data['entries']->count() > 1 ? 'print.group' : 'print.receipt', $data + ['receipt' => true]);
    }

    public function invoice(Stay $stay): View
    {
        $data = $this->data($stay);

        return view($data['entries']->count() > 1 ? 'print.group' : 'print.invoice', $data + ['receipt' => false]);
    }

    public function invoicePdf(Stay $stay): Response
    {
        $data = array_replace($this->data($stay), ['pdf' => true, 'receipt' => false]);
        $grouped = $data['entries']->count() > 1;
        $html = view($grouped ? 'print.group' : 'print.invoice', $data)->render();
        $width = 58 / 25.4 * 72;
        $contentHeight = 0;
        $pdf = Pdf::loadHTML($html)->setPaper([0, 0, $width, 14400]);
        $pdf->getDomPDF()->setCallbacks([[
            'event' => 'end_frame',
            'f' => function ($frame) use (&$contentHeight) {
                $node = $frame->get_node();
                if ($node instanceof \DOMElement && $node->getAttribute('id') === 'thermal-sheet') {
                    [, $top, , $height] = $frame->get_border_box();
                    $contentHeight = max($contentHeight, $top + $height);
                }
            },
        ]]);
        $pdf->render();

        // Potong panjang kertas sesuai isi. Struk sangat panjang tetap dipaginasi pada lebar 58 mm.
        if ($pdf->getDomPDF()->getCanvas()->get_page_count() === 1 && $contentHeight > 0) {
            $pdf = Pdf::loadHTML($html)->setPaper([0, 0, $width, ceil($contentHeight) + 2]);
        }

        return $pdf->download((! $grouped && $stay->isTransit() ? 'struk-' : 'invoice-').$data['stay']->code.'.pdf');
    }

    private function data(Stay $stay): array
    {
        $stays = Stay::query()
            ->when($stay->invoice_group, fn ($query) => $query->where('invoice_group', $stay->invoice_group)->where('guest_id', $stay->guest_id), fn ($query) => $query->whereKey($stay->id))
            ->with(['guest', 'room.roomType', 'services.service', 'transitPackage', 'payments.receiver:id,name', 'creator:id,name', 'booking:id,code'])
            ->orderBy('id')->get();
        $entries = $stays->map(fn ($item) => ['stay' => $item, 'bill' => $this->bill($item)]);
        $stay = $stays->first();
        $bill = collect($entries->first()['bill'])->mapWithKeys(fn ($value, $key) => [$key => (int) $entries->sum(fn ($entry) => $entry['bill'][$key] ?? 0)])->all();

        return [
            'stay' => $stay,
            'entries' => $entries,
            'bill' => $bill,
            'hotel' => HotelSetting::current(),
            'pdf' => false,
        ];
    }

    private function bill(Stay $stay): array
    {
        return $stay->status === StayStatus::Aktif
            ? app(BillingCalculator::class)->forStay($stay)
            : [
                'room_price' => $stay->room_price,
                'checkout_extension_hours' => $stay->checkout_extension_hours,
                'checkout_extension_fee' => $stay->checkout_extension_fee,
                'discount_amount' => $stay->discount_amount,
                'services_total' => (int) $stay->services->sum('subtotal'),
                'extra_hours' => $stay->extra_hours,
                'extra_hour_fee' => $stay->extra_hour_fee,
                'late_fee' => $stay->late_fee,
                'tax' => $stay->tax,
                'service_charge' => $stay->service_charge,
                'total' => $stay->total,
                'paid' => (int) $stay->payments->sum('amount'),
                'due' => max(0, $stay->total - (int) $stay->payments->sum('amount')),
            ];

    }
}
