<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\StayStatus;
use App\Http\Controllers\Concerns\BuildsRoomOptions;
use App\Http\Requests\BookingCheckinRequest;
use App\Http\Requests\BookingPaymentRequest;
use App\Http\Requests\BookingRequest;
use App\Http\Requests\BookingScheduleRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Stay;
use App\Services\BillingCalculator;
use App\Services\BookingService;
use App\Services\CheckinService;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    use BuildsRoomOptions;

    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request, BillingCalculator $billing): View
    {
        $status = $request->query('status', 'pending') === 'semua' ? null : ($request->enum('status', BookingStatus::class) ?? BookingStatus::Pending);

        $bookings = Booking::query()
            ->with(['guest:id,name,phone', 'room:id,number,room_type_id', 'room.roomType:id,name,price_per_night'])
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($request->query('date'), fn ($q, $date) => $q->whereDate('check_in_date', '<=', $date)->whereDate('check_out_date', '>', $date))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('code', 'like', "%{$term}%")
                ->orWhereHas('guest', fn ($g) => $g->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))))
            ->orderBy('check_in_date')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('bookings.index', ['bookings' => $bookings, 'status' => $status, 'billing' => $billing]);
    }

    /** Kalender sederhana: baris = kamar, kolom = 14 hari. */
    public function calendar(Request $request): View
    {
        try {
            $start = CarbonImmutable::parse($request->query('start', today()->toDateString()))->startOfDay();
        } catch (\Throwable) {
            $start = CarbonImmutable::today();
        }
        $end = $start->addDays(14);
        $days = collect(CarbonPeriod::create($start, $end->subDay()))->map(fn ($d) => CarbonImmutable::parse($d));

        $rooms = Room::query()->with('roomType:id,name')->orderBy('floor')->orderBy('number')->get();

        $bookings = Booking::query()
            ->with('guest:id,name')
            ->where('status', '!=', BookingStatus::Cancelled->value)
            ->whereDate('check_in_date', '<', $end)
            ->whereDate('check_out_date', '>', $start)
            ->get();

        $stays = Stay::query()
            ->with('guest:id,name')
            ->whereNull('booking_id')
            ->where('checked_in_at', '<', $end)
            ->where(fn ($q) => $q->where('status', StayStatus::Aktif->value)->where('planned_checkout_at', '>=', $start)
                ->orWhere('checked_out_at', '>=', $start))
            ->get();

        // cells[room_id][Y-m-d] = ['label' => ..., 'kind' => booking|stay|transit, 'url' => ...]
        $cells = [];
        foreach ($bookings as $b) {
            foreach (CarbonPeriod::create($b->check_in_date, $b->check_out_date->copy()->subDay()) as $d) {
                $cells[$b->room_id][$d->toDateString()] = [
                    'label' => $b->guest->name,
                    'kind' => $b->status === BookingStatus::CheckedIn ? 'stay' : 'booking',
                    'url' => route('bookings.edit', $b),
                    'title' => "{$b->code} · {$b->guest->name}",
                ];
            }
        }
        foreach ($stays as $s) {
            $until = ($s->checked_out_at ?? $s->planned_checkout_at)->copy();
            $last = $s->isTransit() ? $until->startOfDay() : $until->startOfDay()->subDay();
            foreach (CarbonPeriod::create($s->checked_in_at->copy()->startOfDay(), max($last, $s->checked_in_at->copy()->startOfDay())) as $d) {
                $cells[$s->room_id][$d->toDateString()] ??= [
                    'label' => $s->guest->name,
                    'kind' => $s->isTransit() ? 'transit' : 'stay',
                    'url' => route('history.show', $s),
                    'title' => "{$s->code} · {$s->guest->name}",
                ];
            }
        }

        return view('bookings.calendar', compact('rooms', 'days', 'cells', 'start'));
    }

    public function create(Request $request, CheckinController $checkins): View
    {
        if (! $request->boolean('scheduled') && ! $request->filled('check_in_date') && ! $request->filled('check_out_date')) {
            return $checkins->create($request);
        }

        $from = $request->query('check_in_date', old('check_in_date'));
        $to = $request->query('check_out_date', old('check_out_date'));
        $valid = $from && $to && strtotime($to) > strtotime($from) && strtotime($from) >= strtotime(today()->toDateString());

        return view('bookings.create', [
            'from' => $from ?? today()->toDateString(),
            'to' => $to ?? today()->addDay()->toDateString(),
            'searched' => (bool) ($from && $to),
            'valid' => $valid,
            'rooms' => $valid ? $this->bookings->availableRooms($from, $to) : collect(),
            'nights' => $valid ? (int) CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to)) : 0,
            'selectedGuest' => $this->selectedGuest(),
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function store(BookingRequest $request): RedirectResponse
    {
        $booking = $this->bookings->create($request->validated(), $request->user());

        $change = $request->input('payment_method') === PaymentMethod::Tunai->value && $booking->down_payment > 0
            ? max(0, $request->integer('received') - $booking->down_payment) : 0;

        return redirect()->route('bookings.index')->with('success', "Booking {$booking->code} untuk {$booking->guest->name} berhasil dibuat.".($change > 0 ? ' Kembalian: '.rupiah($change) : ''));
    }

    public function edit(Booking $booking): View|RedirectResponse
    {
        $booking->load(['guest', 'room.roomType', 'payments', 'creator:id,name']);

        $from = old('check_in_date', $booking->check_in_date->toDateString());
        $to = old('check_out_date', $booking->check_out_date->toDateString());
        $rooms = $booking->status === BookingStatus::Pending && $to > $from
            ? $this->bookings->availableRooms($from, $to, $booking->id)
            : collect();

        if (! $rooms->contains('id', $booking->room_id)) {
            $rooms->prepend($booking->room);
        }

        return view('bookings.edit', [
            'booking' => $booking,
            'rooms' => $rooms,
            'selectedGuest' => ['id' => $booking->guest->id, 'name' => $booking->guest->name, 'phone' => $booking->guest->phone],
        ]);
    }

    public function update(BookingRequest $request, Booking $booking): RedirectResponse
    {
        $this->bookings->update($booking, $request->validated());

        return redirect()->route('bookings.index')->with('success', "Booking {$booking->code} berhasil diubah.");
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        $this->bookings->cancel($booking);

        $note = $booking->down_payment > 0 ? ' DP '.rupiah($booking->down_payment).' tetap tercatat sebagai pemasukan.' : '';

        return back()->with('success', "Booking {$booking->code} dibatalkan.{$note}");
    }

    public function updateSchedule(BookingScheduleRequest $request, Booking $booking): RedirectResponse
    {
        $this->bookings->update($booking, $request->validated());

        return back()->with('success', "Tanggal cekin dan cekout booking {$booking->code} berhasil diubah.");
    }

    public function payment(Booking $booking, BillingCalculator $billing): View|RedirectResponse
    {
        if ($booking->status !== BookingStatus::Pending) {
            return redirect()->route('bookings.index')->with('error', 'Booking ini sudah diproses atau dibatalkan.');
        }

        $booking->load(['guest', 'room.roomType', 'payments.receiver:id,name']);

        return view('bookings.payment', [
            'booking' => $booking,
            'bill' => $billing->forBooking($booking),
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function pay(BookingPaymentRequest $request, Booking $booking): RedirectResponse
    {
        ['change' => $change] = $this->bookings->pay($booking, $request->validated(), $request->user());

        return redirect()->route('bookings.payment', $booking)
            ->with('success', 'Pembayaran booking berhasil disimpan.'.($change > 0 ? ' Kembalian: '.rupiah($change) : ''));
    }

    public function checkinForm(Booking $booking, BillingCalculator $billing): View|RedirectResponse
    {
        if ($booking->status !== BookingStatus::Pending) {
            return redirect()->route('bookings.index')->with('error', 'Booking ini sudah diproses atau dibatalkan.');
        }

        $booking->load(['guest', 'room.roomType']);
        $nights = max(1, (int) today()->diffInDays($booking->check_out_date, false));

        return view('bookings.checkin', [
            'booking' => $booking,
            'nights' => $nights,
            'estimate' => $billing->estimateMenginap($booking->room->roomType, $nights),
            'planned' => $billing->plannedCheckout(now(), $nights),
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function checkin(BookingCheckinRequest $request, Booking $booking, CheckinService $checkins): RedirectResponse
    {
        ['stay' => $stay, 'change' => $change] = $checkins->fromBooking($booking, $request->validated(), $request->user());

        return redirect()->route('stays.receipt', $stay)
            ->with('success', "Booking {$booking->code} berhasil cekin sebagai {$stay->code}.".($change > 0 ? ' Kembalian: '.rupiah($change) : ''));
    }
}
