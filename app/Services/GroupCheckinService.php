<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessException;
use App\Models\Room;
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
            $ids = $data['room_ids'] ?? [$data['room_id']];
            $rooms = Room::query()->with('roomType')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($rooms->count() !== count($ids)) {
                throw new BusinessException('Pilihan kamar tidak valid. Pilih kembali kamar yang tersedia.');
            }

            $prices = $rooms->mapWithKeys(function ($room) use ($data, $transit) {
                if ($transit) {
                    $packageId = ($data['mode'] === 'paket') ? (int) ($data['packages'][$room->id] ?? $data['transit_package_id'] ?? 0) : null;
                    if ($data['mode'] === 'paket' && ! $packageId) {
                        throw new BusinessException("Pilih paket transit untuk kamar {$room->number}.");
                    }
                    $hours = ($data['mode'] === 'manual') ? (int) $data['hours'] : null;
                    $price = $this->billing->transitPrice($room->roomType, $packageId, $hours)['price'];
                } else {
                    $price = $this->billing->estimateMenginap($room->roomType, (int) $data['nights'])['total'];
                }

                return [$room->id => $price];
            });
            $total = (int) $prices->sum();
            $paid = $transit ? $total : (int) ($data['payment_amount'] ?? 0);
            if ($paid > $total) {
                throw new BusinessException('Pembayaran melebihi total tagihan ('.rupiah($total).').');
            }
            $method = PaymentMethod::from($data['payment_method']);
            $change = $this->payments->change($method, $paid, isset($data['received']) ? (int) $data['received'] : null);
            $group = $rooms->count() > 1 ? (string) Str::uuid() : null;
            $first = null;
            foreach ($rooms as $room) {
                $allocation = min($paid, $prices[$room->id]);
                $roomData = array_replace($data, [
                    'room_id' => $room->id,
                    'payment_amount' => $allocation,
                    'received' => $transit ? $prices[$room->id] : $allocation,
                    'transit_package_id' => $data['packages'][$room->id] ?? $data['transit_package_id'] ?? null,
                ]);
                $result = $transit ? $this->transits->start($roomData, $user) : $this->checkins->walkIn($roomData, $user);
                $result['stay']->update(['invoice_group' => $group]);
                $first ??= $result['stay'];
                $paid -= $allocation;
            }

            return ['stay' => $first, 'change' => $change];
        });
    }
}
