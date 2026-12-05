<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Concerns\BuildsRoomOptions;
use App\Http\Requests\CheckinRequest;
use App\Models\HotelSetting;
use App\Models\Stay;
use App\Services\BillingCalculator;
use App\Services\GroupCheckinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckinController extends Controller
{
    use BuildsRoomOptions;

    public function index(Request $request, BillingCalculator $billing): View
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $date = $filters['date'] ?? null;
        $q = $filters['q'] ?? '';
        $stays = Stay::query()->active()->with(['guest', 'room.roomType', 'services'])
            ->when($date, fn ($query) => $query->whereDate('checked_in_at', $date))
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereHas('guest', fn ($guest) => $guest->where('name', 'like', '%'.$q.'%'))
                ->orWhereHas('room', fn ($room) => $room->where('number', 'like', '%'.$q.'%'))
                ->orWhere('code', 'like', '%'.$q.'%')))
            ->latest('checked_in_at')->paginate(20)->withQueryString();

        return view('checkins.index', compact('stays', 'billing', 'date', 'q'));
    }

    public function create(Request $request): View
    {
        $setting = HotelSetting::current();

        return view('checkins.create', [
            'rooms' => $this->availableRoomOptions(),
            'selectedRoom' => (int) old('room_id', $request->integer('room')),
            'selectedGuest' => $this->selectedGuest(),
            'taxPercent' => $setting->tax_percent,
            'servicePercent' => $setting->service_percent,
            'checkinTime' => $setting->checkinHour(),
            'checkoutTime' => $setting->checkoutHour(),
            'today' => today()->toDateString(),
            'nowTime' => now()->format('H:i'),
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function store(CheckinRequest $request, GroupCheckinService $checkins): RedirectResponse
    {
        ['stay' => $stay, 'change' => $change] = $checkins->start($request->validated(), $request->user());

        return redirect()->route('stays.receipt', $stay)
            ->with('success', "Cekin {$stay->code} berhasil.".($change > 0 ? ' Kembalian: '.rupiah($change) : ''));
    }
}
