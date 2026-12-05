<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi bersama untuk field pembayaran.
 */
trait PaymentRules
{
    protected function paymentRules(bool $amountField = true): array
    {
        return array_filter([
            'payment_amount' => $amountField ? ['nullable', 'integer', 'min:0', 'max:1000000000'] : null,
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'received' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ]);
    }

    protected function paymentAttributes(): array
    {
        return [
            'payment_amount' => 'jumlah bayar',
            'payment_method' => 'metode pembayaran',
            'received' => 'uang diterima',
        ];
    }
}
