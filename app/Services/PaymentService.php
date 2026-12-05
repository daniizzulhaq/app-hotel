<?php

namespace App\Services;

use App\Enums\CashType;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessException;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Models\Stay;
use App\Models\User;
use LogicException;

/**
 * Mencatat pembayaran + pemasukan otomatis di cash_transactions.
 * Satu pembayaran bisa dipecah ke beberapa kategori (mis. Menginap + Layanan).
 */
class PaymentService
{
    /**
     * @param  array<string, int>  $allocations  kategori => jumlah (total harus = $amount)
     */
    public function record(
        int $amount,
        PaymentMethod $method,
        User $user,
        array $allocations,
        ?Stay $stay = null,
        ?Booking $booking = null,
        ?string $description = null,
    ): ?Payment {
        if ($amount <= 0) {
            return null;
        }

        if (array_sum($allocations) !== $amount) {
            throw new LogicException('Alokasi kategori pembayaran tidak sama dengan jumlah bayar.');
        }

        $payment = Payment::query()->create([
            'stay_id' => $stay?->id,
            'booking_id' => $booking?->id,
            'amount' => $amount,
            'method' => $method,
            'paid_at' => now(),
            'received_by' => $user->id,
        ]);

        foreach ($allocations as $category => $value) {
            if ($value <= 0) {
                continue;
            }

            CashTransaction::query()->create([
                'type' => CashType::Masuk,
                'category' => $category,
                'amount' => $value,
                'method' => $method,
                'description' => $description,
                'date' => today(),
                'source_type' => Payment::class,
                'source_id' => $payment->id,
                'user_id' => $user->id,
            ]);
        }

        return $payment;
    }

    /**
     * Hitung kembalian untuk pembayaran tunai. Uang diterima kosong = uang pas.
     */
    public function change(PaymentMethod $method, int $amount, ?int $received): int
    {
        if ($method !== PaymentMethod::Tunai || $amount <= 0 || $received === null) {
            return 0;
        }

        if ($received < $amount) {
            throw new BusinessException('Uang diterima ('.rupiah($received).') kurang dari jumlah bayar ('.rupiah($amount).').');
        }

        return $received - $amount;
    }
}
