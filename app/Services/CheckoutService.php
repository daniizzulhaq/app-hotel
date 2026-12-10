<?php

namespace App\Services;

use App\Enums\CashCategory;
use App\Enums\CleaningStatus;
use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use App\Enums\StayType;
use App\Exceptions\BusinessException;
use App\Models\CashTransaction;
use App\Models\Cleaning;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Stay;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cekout menginap & transit: hitung tagihan final, bayar sisa,
 * kamar menjadi "dibersihkan" + antrian housekeeping.
 */
class CheckoutService
{
    public function __construct(
        private readonly BillingCalculator $billing,
        private readonly PaymentService $payments,
    ) {}

    public function requestCheckout(Stay $stay): Stay
    {
        return DB::transaction(function () use ($stay) {
            $stay = Stay::query()->whereKey($stay->id)->lockForUpdate()->firstOrFail();
            if ($stay->status !== StayStatus::Aktif) {
                throw new BusinessException("Stay {$stay->code} sudah cekout.");
            }

            if ($stay->checkout_requested_at === null) {
                $stay->update(['checkout_requested_at' => now()]);
            }

            return $stay;
        });
    }

    /**
     * @return array{stay: Stay, paid: int, change: int}
     */
    public function checkout(Stay $stay, array $data, User $user): array
    {
        return DB::transaction(function () use ($stay, $data, $user) {
            $stay = Stay::query()->whereKey($stay->id)->lockForUpdate()->firstOrFail();

            if ($stay->status !== StayStatus::Aktif) {
                throw new BusinessException("Stay {$stay->code} sudah cekout.");
            }

            $room = Room::query()->with('roomType')->whereKey($stay->room_id)->lockForUpdate()->firstOrFail();
            $stay->setRelation('room', $room)->load('services');

            $bill = $this->billing->forStay($stay, now());
            $due = $bill['due'];
            $method = PaymentMethod::from($data['payment_method'] ?? PaymentMethod::Tunai->value);
            $change = $this->payments->change($method, $due, isset($data['received']) ? (int) $data['received'] : null);

            // Pisahkan pemasukan: bagian layanan → "Layanan", sisanya → Menginap / Transit.
            $paidServices = (int) CashTransaction::query()
                ->where('source_type', Payment::class)
                ->whereIn('source_id', $stay->payments()->select('id'))
                ->where('category', CashCategory::Layanan->value)
                ->sum('amount');
            $layanan = min(max(0, $bill['services_total'] - $paidServices), $due);
            $mainCategory = $stay->type === StayType::Transit ? CashCategory::Transit : CashCategory::Menginap;

            $this->payments->record($due, $method, $user, [
                CashCategory::Layanan->value => $layanan,
                $mainCategory->value => $due - $layanan,
            ], $stay, null, "Pelunasan {$stay->code} - Kamar {$room->number}");

            $stay->update([
                'checked_out_at' => now(),
                'extra_hours' => $bill['extra_hours'],
                'extra_hour_fee' => $bill['extra_hour_fee'],
                'late_fee' => $bill['late_fee'],
                'tax' => $bill['tax'],
                'service_charge' => $bill['service_charge'],
                'total' => $bill['total'],
                'status' => StayStatus::Selesai,
            ]);

            $room->update(['status' => RoomStatus::Dibersihkan]);

            Cleaning::query()->create([
                'room_id' => $room->id,
                'stay_id' => $stay->id,
                'status' => CleaningStatus::Menunggu,
            ]);

            return ['stay' => $stay, 'paid' => $due, 'change' => $change];
        });
    }
}
