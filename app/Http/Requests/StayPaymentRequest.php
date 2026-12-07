<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StayPaymentRequest extends FormRequest
{
    use PaymentRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->paymentRules(amountField: false);
    }

    public function attributes(): array
    {
        return $this->paymentAttributes();
    }
}
