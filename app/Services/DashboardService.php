<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\CashCategory;
use App\Enums\RoomStatus;
use App\Enums\StayType;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Room;
use App\Models\Stay;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Ringkasan angka di kartu dashboard.
     */
    public function stats(): array
    {
        $today = today();

        $roomCounts = Room::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $count = fn (RoomStatus $status): int => (int) ($roomCounts[$status->value] ?? 0);

        return [
            'checkin_active' => Stay::query()->inHouse()->count(),
            'checkout_active' => Stay::query()->awaitingCheckout()->count(),
            'next_checkout_at' => Stay::query()->inHouse()->min('planned_checkout_at'),
            'bookings_arriving' => Booking::query()
                ->where('status', BookingStatus::Pending->value)
                ->whereDate('check_in_date', $today)
                ->count(),
            'checkout_due' => Stay::query()
                ->active()
                ->ofType(StayType::Menginap)
                ->whereDate('planned_checkout_at', '<=', $today)
                ->count(),
            'checked_out_today' => Stay::query()
                ->ofType(StayType::Menginap)
                ->whereDate('checked_out_at', $today)
                ->count(),
            'transit_active' => Stay::query()->active()->ofType(StayType::Transit)->count(),
            'rooms_total' => (int) $roomCounts->sum(),
            'rooms' => collect(RoomStatus::cases())->mapWithKeys(fn (RoomStatus $s) => [$s->value => $count($s)])->all(),
        ];
    }

    /**
     * Pendapatan hari ini dari cash_transactions (type masuk).
     * Menginap = kategori Menginap + DP Booking.
     */
    public function incomeToday(): array
    {
        $byCategory = CashTransaction::query()
            ->income()
            ->whereDate('date', today())
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($v) => (int) $v);

        $menginap = $byCategory->get(CashCategory::Menginap->value, 0) + $byCategory->get(CashCategory::DpBooking->value, 0);
        $transit = $byCategory->get(CashCategory::Transit->value, 0);
        $layanan = $byCategory->get(CashCategory::Layanan->value, 0);
        $total = (int) $byCategory->sum();

        return [
            'menginap' => $menginap,
            'transit' => $transit,
            'layanan' => $layanan,
            'lainnya' => max(0, $total - $menginap - $transit - $layanan),
            'total' => $total,
        ];
    }

    /**
     * Semua kamar + stay aktif, dikelompokkan per lantai.
     *
     * @return Collection<int, Collection<int, Room>>
     */
    public function roomsByFloor(?RoomStatus $status = null): Collection
    {
        return Room::query()
            ->with(['roomType:id,name', 'activeStay:id,room_id,guest_id,type,planned_checkout_at', 'activeStay.guest:id,name'])
            ->when($status, fn ($q) => $q->status($status))
            ->orderBy('floor')
            ->orderBy('number')
            ->get()
            ->groupBy('floor');
    }
}
