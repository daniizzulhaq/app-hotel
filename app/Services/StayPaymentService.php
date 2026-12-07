<?php

namespace App\Services;

use App\Enums\CashCategory;
use App\Enums\PaymentMethod;
use App\Enums\StayStatus;
use App\Exceptions\BusinessException;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Models\Stay;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StayPaymentService
{
    public function __construct(
        private readonly BillingCalculator $billing,
        private readonly PaymentService $payments,
    ) {}

    /** @return array{stay: Stay, change: int} */
    public function settle(Stay $stay, array $data, User $user): array
    {
        return DB::transaction(function () use ($stay, $data, $user) {
            $stay = Stay::query()->whereKey($stay->id)->lockForUpdate()->firstOrFail();

            if ($stay->status !== StayStatus::Aktif) {
                throw new BusinessException('Tamu sudah cekout. Pembayaran tidak bisa ditambahkan.');
            }

            $stay->load(['room.roomType', 'services']);
            $bill = $this->billing->forStay($stay);
            $due = $bill['due'];

            if ($due <= 0) {
                throw new BusinessException('Tagihan sudah lunas.');
            }

            $method = PaymentMethod::from($data['payment_method']);
            $change = $this->payments->change($method, $due, isset($data['received']) ? (int) $data['received'] : null);
            $paidServices = (int) CashTransaction::query()
                ->where('source_type', Payment::class)
                ->whereIn('source_id', $stay->payments()->select('id'))
                ->where('category', CashCategory::Layanan->value)
                ->sum('amount');
            $services = min(max(0, $bill['services_total'] - $paidServices), $due);
            $mainCategory = $stay->isTransit() ? CashCategory::Transit : CashCategory::Menginap;

            $this->payments->record($due, $method, $user, [
                CashCategory::Layanan->value => $services,
                $mainCategory->value => $due - $services,
            ], $stay, null, "Pelunasan sebelum cekout {$stay->code} - Kamar {$stay->room->number}");

            $stay->update(['down_payment' => $stay->down_payment + $due]);

            return ['stay' => $stay, 'change' => $change];
        });
    }
}
