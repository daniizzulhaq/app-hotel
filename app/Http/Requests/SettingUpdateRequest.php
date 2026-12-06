<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'checkin_time' => ['required', 'date_format:H:i'],
            'checkout_time' => ['required', 'date_format:H:i', 'in:12:00'],
            'late_fee_per_hour' => ['required', 'integer', 'min:0', 'max:100000000'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'transit_warning_minutes' => ['required', 'integer', 'min:1', 'max:240'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'checkin_time' => 'jam cekin',
            'checkout_time' => 'jam cekout',
            'late_fee_per_hour' => 'denda telat per jam',
            'tax_percent' => 'pajak',
            'service_percent' => 'service',
            'transit_warning_minutes' => 'batas peringatan transit',
            'receipt_footer' => 'footer struk',
        ];
    }
}
