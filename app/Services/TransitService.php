<?php

namespace App\Services;

use App\Enums\CashCategory;
use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use App\Enums\StayType;
use App\Exceptions\BusinessException;
use App\Models\HotelSetting;
use App\Models\Room;
use App\Models\Stay;
use App\Models\User;
use App\Support\TransactionCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TransitService
{
    public function __construct(
        private readonly BillingCalculator $billing,
        private readonly PaymentService $payments,
        private readonly BookingService $bookings,
    ) {}

    /**
     * Mulai transit: bayar di depan, kamar langsung terisi.
     *
     * @return array{stay: Stay, change: int}
     */
    public function start(array $data, User $user, array $serviceItems = []): array
    {
        return DB::transaction(function () use ($data, $user, $serviceItems) {
            $room = Room::query()->with('roomType')->whereKey($data['room_id'])->lockForUpdate()->firstOrFail();

            if ($room->status !== RoomStatus::Tersedia) {
                throw new BusinessException("Kamar {$room->number} tidak tersedia (status: {$room->status->label()}).");
            }

            $price = $this->quote($room, $data);
            $checkedInAt = $price['checked_in_at'];
            $planned = $price['planned_checkout_at'];
            $this->assertScheduleFree($room, $checkedInAt, $planned);
            $servicesTotal = (int) array_sum(array_column($serviceItems, 'subtotal'));
            $total = $price['price'] + $servicesTotal;

            $method = PaymentMethod::from($data['payment_method']);
            $change = $this->payments->change($method, $total, isset($data['received']) ? (int) $data['received'] : null);

            $stay = Stay::query()->create([
                'code' => TransactionCode::next(TransactionCode::STAY, Stay::class),
                'guest_id' => $data['guest_id'],
                'room_id' => $room->id,
                'type' => StayType::Transit,
                'transit_package_id' => $price['package']?->id,
                'checked_in_at' => $checkedInAt,
                'planned_checkout_at' => $planned,
                'duration' => $price['hours'],
                'room_price' => $price['price'],
                'total' => $total,
                'down_payment' => $total,
                'status' => StayStatus::Aktif,
                'created_by' => $user->id,
            ]);

            $stay->services()->createMany($serviceItems);
            $this->payments->record($total, $method, $user, [CashCategory::Transit->value => $price['price'], CashCategory::Layanan->value => $servicesTotal], $stay, null,
                "Transit {$stay->code} - Kamar {$room->number} ({$price['hours']} jam)");

            $room->update(['status' => RoomStatus::Terisi]);

            return ['stay' => $stay, 'change' => $change];
        });
    }

    /**
     * Perpanjang transit (tambah jam / paket), bayar selisihnya.
     *
     * @return array{stay: Stay, change: int, price: int}
     */
    public function extend(Stay $stay, array $data, User $user): array
    {
        return DB::transaction(function () use ($stay, $data, $user) {
            $stay = $this->lockActiveTransit($stay);
            $room = $stay->room;

            $price = $this->resolvePrice($room, $data);
            $planned = $stay->planned_checkout_at->copy()->addHours($price['hours']);
            $this->assertScheduleFree($room, $stay->checked_in_at, $planned);

            $method = PaymentMethod::from($data['payment_method']);
            $change = $this->payments->change($method, $price['price'], isset($data['received']) ? (int) $data['received'] : null);

            $stay->update([
                'planned_checkout_at' => $planned,
                'duration' => $stay->duration + $price['hours'],
                'room_price' => $stay->room_price + $price['price'],
                'total' => $stay->total + $price['price'],
                'down_payment' => $stay->down_payment + $price['price'],
            ]);

            $this->payments->record($price['price'], $method, $user, [CashCategory::Transit->value => $price['price']], $stay, null,
                "Perpanjang transit {$stay->code} - Kamar {$room->number} (+{$price['hours']} jam)");

            return ['stay' => $stay, 'change' => $change, 'price' => $price['price']];
        });
    }

    /**
     * Ubah transit menjadi menginap. Uang transit yang sudah dibayar dihitung sebagai DP.
     */
    public function convertToMenginap(Stay $stay, int $nights): Stay
    {
        return DB::transaction(function () use ($stay, $nights) {
            $stay = $this->lockActiveTransit($stay);
            $room = $stay->room;

            $planned = $this->billing->plannedCheckout($stay->checked_in_at, $nights);

            if ($planned->isPast()) {
                throw new BusinessException('Jadwal cekout hasil perubahan sudah lewat. Tambah jumlah malam.');
            }

            $this->bookings->assertNoConflict($room, $stay->checked_in_at->copy()->startOfDay(), $planned);

            $estimate = $this->billing->estimateMenginap($room->roomType, $nights, (int) $stay->services()->sum('subtotal'));

            $stay->update([
                'type' => StayType::Menginap,
                'nightly_rate' => $room->roomType->price_per_night,
                'transit_package_id' => null,
                'planned_checkout_at' => $planned,
                'duration' => $nights,
                'room_price' => $estimate['room_price'],
                'tax' => $estimate['tax'],
                'service_charge' => $estimate['service_charge'],
                'total' => $estimate['total'],
                // down_payment tetap: uang transit menjadi DP menginap.
            ]);

            return $stay;
        });
    }

    private function lockActiveTransit(Stay $stay): Stay
    {
        $stay = Stay::query()->whereKey($stay->id)->lockForUpdate()->firstOrFail();

        if ($stay->status !== StayStatus::Aktif || $stay->type !== StayType::Transit) {
            throw new BusinessException('Transit ini sudah tidak aktif.');
        }

        Room::query()->whereKey($stay->room_id)->lockForUpdate()->first();

        return $stay->load('room.roomType');
    }

    private function resolvePrice(Room $room, array $data): array
    {
        return ($data['mode'] ?? 'paket') === 'paket'
            ? $this->billing->transitPrice($room->roomType, (int) ($data['transit_package_id'] ?? 0) ?: null, null)
            : $this->billing->transitPrice($room->roomType, null, (int) ($data['hours'] ?? 0));
    }

    /** Tarif dan jadwal yang sama dipakai untuk estimasi grup dan pencatatan setiap kamar. */
    public function quote(Room $room, array $data): array
    {
        $start = ! empty($data['started_at']) ? Carbon::createFromFormat('Y-m-d H:i', $data['started_at'])->startOfMinute() : now();
        if ($start->greaterThan(now())) {
            throw new BusinessException('Tanggal dan jam masuk transit tidak boleh melebihi waktu sekarang.');
        }
        if ($data['mode'] === 'manual' && ! empty($data['ends_at'])) {
            $planned = Carbon::createFromFormat('Y-m-d H:i', $data['ends_at'])->startOfMinute();
            $minutes = $start->diffInMinutes($planned, false);
            if ($minutes <= 0 || $minutes > 1440) {
                throw new BusinessException('Durasi transit harus lebih dari 0 dan maksimal 24 jam. Periksa tanggal serta jam masuk dan selesai.');
            }
            $price = $this->billing->transitPrice($room->roomType, null, (int) ceil($minutes / 60));
        } else {
            $price = $this->resolvePrice($room, $data);
            $planned = $start->copy()->addHours($price['hours']);
        }
        if ($planned->lessThanOrEqualTo(now())) {
            throw new BusinessException('Tanggal dan jam selesai transit harus setelah waktu sekarang.');
        }
        if (isset($data['transit_price'])) {
            $price['price'] = (int) $data['transit_price'];
        }

        return $price + ['checked_in_at' => $start, 'planned_checkout_at' => $planned];
    }

    private function assertScheduleFree(Room $room, Carbon $from, Carbon $until): void
    {
        $end = $until->copy()->startOfDay();
        if ($until->format('H:i') > HotelSetting::current()->checkinHour()) {
            $end->addDay();
        }
        $this->bookings->assertNoConflict($room, $from, $end);
    }
}
