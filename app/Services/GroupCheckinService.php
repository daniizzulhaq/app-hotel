<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessException;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GroupCheckinService
{
    public function __construct(
        private readonly CheckinService $checkins,
        private readonly TransitService $transits,
        private readonly BillingCalculator $billing,
        private readonly PaymentService $payments,
    ) {}

    public function start(array $data, User $user, bool $transit = false): array
    {
        return DB::transaction(function () use ($data, $user, $transit) {
            if (! $transit && ! empty($data['checkout_date'])) {
                $data['nights'] = $this->billing->nightsBetween($data['checkin_date'] ?? today(), $data['checkout_date']);
            }

            $ids = $data['room_ids'] ?? [$data['room_id']];
            $rooms = Room::query()->with('roomType')->whereIn('id', $ids)->orderBy('floor')->orderBy('number')->lockForUpdate()->get();
            if ($rooms->count() !== count($ids)) {
                throw new BusinessException('Pilihan kamar tidak valid. Pilih kembali kamar yang tersedia.');
            }

            $serviceItems = $this->serviceItems($data['services'] ?? []);
            $servicesTotal = (int) array_sum(array_column($serviceItems, 'subtotal'));
            $serviceRoomId = $rooms->first()->id;
            $prices = $rooms->mapWithKeys(function ($room) use ($data, $transit, $servicesTotal, $serviceRoomId) {
                if ($transit) {
                    $packageId = ($data['mode'] === 'paket') ? (int) ($data['packages'][$room->id] ?? $data['transit_package_id'] ?? 0) : null;
                    if ($data['mode'] === 'paket' && ! $packageId) {
                        throw new BusinessException("Pilih paket transit untuk kamar {$room->number}.");
                    }
                    $roomData = array_replace($data, [
                        'transit_package_id' => $packageId,
                        'transit_price' => $data['room_prices'][$room->id] ?? null,
                    ]);
                    $price = $this->transits->quote($room, $roomData)['price'] + ($room->id === $serviceRoomId ? $servicesTotal : 0);
                } else {
                    $price = $this->billing->estimateMenginap(
                        $room->roomType, (int) $data['nights'],
                        $room->id === $serviceRoomId ? $servicesTotal : 0,
                        $data['checkout_time'] ?? '12:00',
                        0, isset($data['room_rates'][$room->id]) ? (int) $data['room_rates'][$room->id] : null,
                        isset($data['checkout_extension_fee']) ? (int) $data['checkout_extension_fee'] : null,
                    )['total'];
                }

                return [$room->id => $price];
            });
            $total = (int) $prices->sum();
            $discount = $transit ? 0 : $this->billing->discount($total, $data['discount_type'] ?? 'nominal', (float) ($data['discount_value'] ?? 0));
            $grossTotal = $total;
            $total -= $discount;
            $paid = $transit || ! empty($data['paid_in_full']) ? $total : (int) ($data['payment_amount'] ?? 0);
            if ($paid > $total) {
                throw new BusinessException('Pembayaran melebihi total tagihan ('.rupiah($total).').');
            }
            $method = PaymentMethod::from($data['payment_method']);
            $change = $this->payments->change($method, $paid, isset($data['received']) ? (int) $data['received'] : null);
            $group = $rooms->count() > 1 ? (string) Str::uuid() : null;
            $first = null;
            $cumulativeGross = 0;
            $allocatedDiscount = 0;
            foreach ($rooms as $room) {
                $cumulativeGross += $prices[$room->id];
                $cumulativeDiscount = $grossTotal > 0 ? (int) round($discount * $cumulativeGross / $grossTotal) : 0;
                $roomDiscount = $cumulativeDiscount - $allocatedDiscount;
                $allocatedDiscount = $cumulativeDiscount;
                $allocation = min($paid, $prices[$room->id] - $roomDiscount);
                $roomData = array_replace($data, [
                    'room_id' => $room->id,
                    'discount_amount' => $roomDiscount,
                    'nightly_rate' => $data['room_rates'][$room->id] ?? $room->roomType->price_per_night,
                    'transit_price' => $data['room_prices'][$room->id] ?? null,
                    'payment_amount' => $allocation,
                    'received' => $transit ? $prices[$room->id] : $allocation,
                    'transit_package_id' => $data['packages'][$room->id] ?? $data['transit_package_id'] ?? null,
                ]);
                $result = $transit
                    ? $this->transits->start($roomData, $user, $room->id === $serviceRoomId ? $serviceItems : [])
                    : $this->checkins->walkIn($roomData, $user, $room->id === $serviceRoomId ? $serviceItems : []);
                $result['stay']->update(['invoice_group' => $group]);
                $first ??= $result['stay'];
                $paid -= $allocation;
            }

            return ['stay' => $first, 'change' => $change];
        });
    }

    /** Snapshot harga layanan dari katalog; satu pesanan dicatat pada kamar pertama. */
    private function serviceItems(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $catalog = Service::query()->active()->whereIn('id', array_column($items, 'service_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        if ($catalog->count() !== count($items)) {
            throw new BusinessException('Layanan tambahan tidak tersedia. Pilih kembali layanan yang aktif.');
        }

        return array_map(function (array $item) use ($catalog) {
            $service = $catalog->get($item['service_id']);
            $qty = (int) $item['qty'];

            return ['service_id' => $service->id, 'qty' => $qty, 'price' => $service->price, 'subtotal' => $service->price * $qty];
        }, $items);
    }
}
