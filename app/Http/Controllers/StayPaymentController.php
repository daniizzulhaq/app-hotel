<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\StayStatus;
use App\Http\Requests\StayPaymentRequest;
use App\Models\Stay;
use App\Services\BillingCalculator;
use App\Services\StayPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StayPaymentController extends Controller
{
    public function show(Stay $stay, BillingCalculator $billing): View|RedirectResponse
    {
        if ($stay->status !== StayStatus::Aktif) {
            return redirect()->route('checkins.index')->with('error', 'Tamu sudah cekout.');
        }

        $stay->load(['guest', 'room.roomType', 'services', 'payments.receiver:id,name']);

        return view('checkins.payment', [
            'stay' => $stay,
            'bill' => $billing->forStay($stay),
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function store(StayPaymentRequest $request, Stay $stay, StayPaymentService $payments): RedirectResponse
    {
        ['change' => $change] = $payments->settle($stay, $request->validated(), $request->user());

        return redirect()->route('checkins.index')->with('success',
            "Sisa tagihan {$stay->code} berhasil dilunasi.".($change > 0 ? ' Kembalian: '.rupiah($change) : ''));
    }
}
