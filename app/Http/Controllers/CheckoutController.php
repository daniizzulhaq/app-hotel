<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\StayStatus;
use App\Enums\StayType;
use App\Http\Requests\CheckoutRequest;
use App\Models\HotelSetting;
use App\Models\Stay;
use App\Services\BillingCalculator;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /** Daftar tamu yang sudah waktunya cekout atau dipindahkan operator. */
    public function index(Request $request): View|RedirectResponse
    {
        $type = $request->enum('type', StayType::class);

        $stays = Stay::query()
            ->awaitingCheckout()
            ->with(['guest:id,name,phone', 'room:id,number,room_type_id', 'room.roomType:id,name'])
            ->when($type, fn ($q) => $q->ofType($type))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('code', 'like', "%{$term}%")
                ->orWhereHas('guest', fn ($g) => $g->where('name', 'like', "%{$term}%"))
                ->orWhereHas('room', fn ($r) => $r->where('number', 'like', "%{$term}%"))))
            ->orderBy('planned_checkout_at')
            ->paginate(15)
            ->withQueryString();

        if ($stays->isEmpty() && $stays->total() > 0) {
            return redirect()->to($stays->url(1));
        }

        return view('checkouts.index', [
            'stays' => $stays,
            'type' => $type,
            'warnMinutes' => HotelSetting::current()->transit_warning_minutes,
            'nextCheckoutAt' => Stay::query()->inHouse()->min('planned_checkout_at'),
        ]);
    }

    public function requestCheckout(Stay $stay, CheckoutService $checkouts): RedirectResponse
    {
        $stay = $checkouts->requestCheckout($stay);

        return redirect()->route('checkouts.index')
            ->with('success', "Kamar {$stay->room->number} dipindahkan ke daftar Cekout. Silakan periksa tagihan dan proses cekout.");
    }

    public function show(Stay $stay, BillingCalculator $billing): View|RedirectResponse
    {
        if ($stay->status !== StayStatus::Aktif) {
            return redirect()->route('stays.invoice', $stay);
        }

        $stay->load(['guest', 'room.roomType', 'services.service', 'transitPackage', 'payments']);

        return view('checkouts.show', [
            'stay' => $stay,
            'bill' => $billing->forStay($stay),
            'setting' => $billing->settings(),
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function store(CheckoutRequest $request, Stay $stay, CheckoutService $checkouts): RedirectResponse
    {
        ['stay' => $stay, 'paid' => $paid, 'change' => $change] = $checkouts->checkout($stay, $request->validated(), $request->user());

        $message = "Cekout {$stay->code} berhasil".($paid > 0 ? ', dibayar '.rupiah($paid) : '').'.';
        if ($change > 0) {
            $message .= ' Kembalian: '.rupiah($change).'.';
        }

        return redirect()->route('stays.invoice', $stay)->with('success', $message.' Kamar masuk antrian housekeeping.');
    }
}
