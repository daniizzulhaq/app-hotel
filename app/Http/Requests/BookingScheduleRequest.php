<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingScheduleRequest extends FormRequest
{
    protected $errorBag = 'bookingSchedule';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'check_in_date' => ['required', 'date_format:Y-m-d'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
        ];
    }

    public function attributes(): array
    {
        return ['check_in_date' => 'tanggal cekin', 'check_out_date' => 'tanggal cekout'];
    }

    public function messages(): array
    {
        return ['check_out_date.after' => 'Tanggal cekout harus setelah tanggal cekin.'];
    }
}
