<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StayScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'checkout_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'checkout_time' => ['required', 'date_format:H:i', 'after_or_equal:12:00'],
            'checkout_extension_fee' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    public function attributes(): array
    {
        return ['checkout_date' => 'tanggal cekout', 'checkout_time' => 'jam cekout'];
    }
}
