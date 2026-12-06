<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\StayType;
use App\Http\Controllers\Concerns\BuildsRoomOptions;
use App\Http\Requests\TransitConvertRequest;
use App\Http\Requests\TransitGuestRequest;
use App\Http\Requests\TransitRequest;
use App\Models\Guest;
use App\Models\HotelSetting;
use App\Models\Service;
use App\Models\Stay;
use App\Services\BillingCalculator;
use App\Services\GroupCheckinService;
use App\Services\TransitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransitController extends Controller
{
    use BuildsRoomOptions;

    public function __construct(private readonly TransitService $transits) {}

    /** Daftar transit aktif dengan countdown. */
    public function index(Request $request, BillingCalculator $billing): View
    {
        $stays = Stay::query()
            ->active()
            ->ofType(StayType::Transit)
            ->with(['guest:id,name,phone', 'room:id,number,room_type_id', 'room.roomType.activeTransitPackages', 'transitPackage:id,name', 'services'])
            ->orderBy('planned_checkout_at')
            ->paginate(20)
            ->withQueryString();

        $setting = HotelSetting::current();

        return view('transits.index', [
            'stays' => $stays,
            'warnMinutes' => $setting->transit_warning_minutes,
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('transits.create', [
            'rooms' => $this->availableRoomOptions(),
            'selectedRoom' => (int) old('room_id', $request->integer('room')),
            'selectedGuest' => $this->selectedGuest(),
            'services' => Service::query()->active()->orderBy('name')->get(['id', 'name', 'price']),
            'today' => today()->toDateString(),
            'nowTime' => now()->format('H:i'),
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function saveGuest(TransitGuestRequest $request): JsonResponse
    {
        $guest = $request->filled('guest_id')
            ? Guest::query()->findOrFail($request->integer('guest_id'))
            : new Guest;
        $guest->fill($request->safe()->only(['name', 'phone']))->save();

        return response()->json([
            'guest' => $guest->only(['id', 'name', 'phone']),
            'today' => today()->toDateString(), 'nowTime' => now()->format('H:i'),
        ]);
    }

    public function store(TransitRequest $request, GroupCheckinService $groups): RedirectResponse|JsonResponse
    {
        ['stay' => $stay, 'change' => $change] = $groups->start($request->validated(), $request->user(), true);

        if ($request->expectsJson()) {
            $request->session()->flash('success', "Transit {$stay->code} dimulai, selesai ".tanggal_jam($stay->planned_checkout_at).'.'
                .($change > 0 ? ' Kembalian: '.rupiah($change) : ''));

            return response()->json(['redirect' => route('stays.receipt', $stay)]);
        }

        return redirect()->route('stays.receipt', $stay)
            ->with('success', "Transit {$stay->code} dimulai, selesai pukul {$stay->planned_checkout_at->format('H:i')}."
                .($change > 0 ? ' Kembalian: '.rupiah($change) : ''));
    }

    public function extend(TransitRequest $request, Stay $stay): RedirectResponse
    {
        ['stay' => $stay, 'change' => $change, 'price' => $price] = $this->transits->extend($stay, $request->validated(), $request->user());

        return redirect()->route('transits.index')
            ->with('success', "Transit kamar {$stay->room->number} diperpanjang sampai {$stay->planned_checkout_at->format('H:i')} (".rupiah($price).').'
                .($change > 0 ? ' Kembalian: '.rupiah($change) : ''));
    }

    public function convert(TransitConvertRequest $request, Stay $stay): RedirectResponse
    {
        $stay = $this->transits->convertToMenginap($stay, $request->integer('nights'));

        return redirect()->route('checkouts.show', $stay)
            ->with('success', "Kamar {$stay->room->number} diubah ke menginap {$stay->duration} malam. Uang transit dihitung sebagai DP.");
    }
}
