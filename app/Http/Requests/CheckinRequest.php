<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckinRequest extends FormRequest
{
    use PaymentRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required_without:room_ids', 'nullable', 'integer', Rule::exists('rooms', 'id')],
            'room_ids' => ['required_without:room_id', 'array', 'min:1', 'max:100'],
            'room_ids.*' => ['required', 'integer', 'distinct', Rule::exists('rooms', 'id')],
            'guest_id' => ['required', 'integer', Rule::exists('guests', 'id')],
            'nights' => ['required', 'integer', 'min:1', 'max:60'],
            'checkin_time' => ['nullable', 'date_format:H:i'],
            'checkout_time' => ['nullable', 'date_format:H:i'],
        ] + $this->paymentRules();
    }

    public function attributes(): array
    {
        return $this->paymentAttributes() + ['room_id' => 'kamar', 'room_ids' => 'pilihan kamar', 'room_ids.*' => 'kamar', 'guest_id' => 'tamu', 'nights' => 'jumlah malam', 'checkin_time' => 'jam masuk', 'checkout_time' => 'jam cekout'];
    }

    public function messages(): array
    {
        return [
            'room_id.required_without' => 'Pilih kamar terlebih dahulu.',
            'room_ids.required_without' => 'Pilih minimal satu kamar.',
            'room_ids.*.distinct' => 'Kamar yang sama tidak boleh dipilih dua kali.',
            'guest_id.required' => 'Pilih atau tambahkan tamu terlebih dahulu.',
        ];
    }
}
