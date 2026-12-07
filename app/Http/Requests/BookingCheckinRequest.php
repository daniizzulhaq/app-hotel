<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingCheckinRequest extends FormRequest
{
    use PaymentRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'settle_balance' => ['sometimes', 'boolean'],
            'checkin_time' => ['nullable', 'date_format:H:i'],
            'checkout_time' => ['nullable', 'date_format:H:i', 'after_or_equal:12:00'],
            'checkout_extension_fee' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ] + $this->paymentRules();
    }

    public function attributes(): array
    {
        return $this->paymentAttributes() + ['checkin_time' => 'jam masuk', 'checkout_time' => 'jam cekout'];
    }
}
