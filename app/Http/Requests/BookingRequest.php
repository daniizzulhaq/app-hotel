<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingRequest extends FormRequest
{
    use PaymentRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');

        $rules = [
            'guest_id' => ['required', 'integer', Rule::exists('guests', 'id')],
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')],
            'check_in_date' => ['required', 'date', $creating ? 'after_or_equal:today' : 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['nullable', Rule::in(['nominal', 'persen'])],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:1000000000', 'decimal:0,2'],
        ];

        if ($creating) {
            $rules['down_payment'] = ['nullable', 'integer', 'min:0', 'max:1000000000'];
            $rules['payment_method'] = [Rule::requiredIf(fn () => (int) $this->input('down_payment') > 0), 'nullable', Rule::enum(PaymentMethod::class)];
            $rules['received'] = ['nullable', 'integer', 'min:0', 'max:1000000000'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return $this->paymentAttributes() + [
            'guest_id' => 'tamu', 'room_id' => 'kamar', 'down_payment' => 'DP',
            'discount_type' => 'jenis diskon', 'discount_value' => 'diskon',
        ];
    }

    public function messages(): array
    {
        return [
            'room_id.required' => 'Pilih kamar terlebih dahulu.',
            'guest_id.required' => 'Pilih atau tambahkan tamu terlebih dahulu.',
            'check_in_date.after_or_equal' => 'Tanggal masuk tidak boleh sebelum hari ini.',
            'check_out_date.after' => 'Tanggal keluar harus setelah tanggal masuk.',
        ];
    }
}
