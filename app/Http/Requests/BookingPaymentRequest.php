<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingPaymentRequest extends FormRequest
{
    use PaymentRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_replace($this->paymentRules(), [
            'payment_amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ]);
    }

    public function attributes(): array
    {
        return $this->paymentAttributes();
    }
}
