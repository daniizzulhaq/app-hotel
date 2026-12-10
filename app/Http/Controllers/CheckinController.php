<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Concerns\BuildsRoomOptions;
use App\Http\Requests\CheckinGuestRequest;
use App\Http\Requests\CheckinRequest;
use App\Models\Guest;
use App\Models\HotelSetting;
use App\Models\Service;
use App\Models\Stay;
use App\Services\BillingCalculator;
use App\Services\GroupCheckinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckinController extends Controller
{
    use BuildsRoomOptions;

    public function index(Request $request, BillingCalculator $billing): View|RedirectResponse
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $date = $filters['date'] ?? null;
        $q = $filters['q'] ?? '';
        $stays = Stay::query()->inHouse()->with(['guest', 'room.roomType', 'services'])
            ->when($date, fn ($query) => $query->whereDate('checked_in_at', $date))
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereHas('guest', fn ($guest) => $guest->where('name', 'like', '%'.$q.'%'))
                ->orWhereHas('room', fn ($room) => $room->where('number', 'like', '%'.$q.'%'))
                ->orWhere('code', 'like', '%'.$q.'%')))
            ->latest('checked_in_at')->paginate(20)->withQueryString();

        if ($stays->isEmpty() && $stays->total() > 0) {
            return redirect()->to($stays->url(1));
        }

        $nextCheckoutAt = Stay::query()->inHouse()->min('planned_checkout_at');

        return view('checkins.index', compact('stays', 'billing', 'date', 'q', 'nextCheckoutAt'));
    }

    public function create(Request $request): View
    {
        $guestId = old('guest_id', $request->query('guest'));
        $guest = $guestId ? Guest::query()->find($guestId) : null;
        $selectedRoom = (int) old('room_id', $request->integer('room'));

        $setting = HotelSetting::current();

        return view('checkins.create', [
            'rooms' => $this->availableRoomOptions()->sortBy('price_per_night')->values(),
            'selectedRoom' => $selectedRoom,
            'guest' => $guest,
            'guestSaved' => $guest && $request->query('step') === 'rooms',
            'services' => Service::query()->active()->orderBy('name')->get(['id', 'name', 'price']),
            'extensionRate' => $setting->late_fee_per_hour,
            'checkoutTime' => $setting->checkoutHour(),
            'today' => today()->toDateString(),
            'nowTime' => now()->format('H:i'),
            'methods' => PaymentMethod::options(),
            'timezone' => config('app.timezone'),
        ]);
    }

    public function saveGuest(CheckinGuestRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->safe()->except(['guest_id', 'room']);
        $guest = $request->filled('guest_id')
            ? Guest::query()->findOrFail($request->integer('guest_id'))
            : new Guest;
        $guest->fill($data)->save();

        if ($request->expectsJson()) {
            return response()->json([
                'guest' => $guest->only(['id', 'id_type', 'id_number', 'name', 'address', 'phone', 'guest_count']),
                'today' => today()->toDateString(),
                'nowTime' => now()->format('H:i'),
            ]);
        }

        return redirect()->route('checkins.create', array_filter([
            'guest' => $guest->id,
            'step' => 'rooms',
            'room' => $request->integer('room') ?: null,
        ]))->with('success', 'Data tamu tersimpan di Buku Tamu. Silakan pilih kamar.');
    }

    public function store(CheckinRequest $request, GroupCheckinService $checkins): RedirectResponse|JsonResponse
    {
        ['stay' => $stay, 'change' => $change] = $checkins->start($request->validated(), $request->user());

        if ($request->expectsJson()) {
            $request->session()->flash('success', "Reservasi {$stay->code} berhasil.".($change > 0 ? ' Kembalian: '.rupiah($change) : ''));

            return response()->json(['redirect' => route('stays.receipt', $stay)]);
        }

        return redirect()->route('stays.receipt', $stay)
            ->with('success', "Cekin {$stay->code} berhasil.".($change > 0 ? ' Kembalian: '.rupiah($change) : ''));
    }
}
