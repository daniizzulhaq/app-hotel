<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'room_ids' => ['required_without:room_id', 'array', 'min:1'],
            'room_ids.*' => ['required', 'integer', 'distinct', Rule::exists('rooms', 'id')],
            'room_rates' => ['sometimes', 'array'],
            'room_rates.*' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'guest_id' => ['required', 'integer', Rule::exists('guests', 'id')],
            'nights' => ['required', 'integer', 'min:1', 'max:60'],
            'checkin_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'checkin_time' => ['nullable', 'date_format:H:i'],
            'checkout_date' => ['nullable', 'date_format:Y-m-d'],
            'checkout_time' => ['nullable', 'date_format:H:i'],
            'checkout_extension_fee' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'discount_type' => ['nullable', Rule::in(['nominal', 'persen'])],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:1000000000', 'decimal:0,2'],
            'paid_in_full' => ['sometimes', 'boolean'],
            'automatic_checkin' => ['sometimes', 'boolean'],
            'services' => ['sometimes', 'array', 'max:100'],
            'services.*' => ['required', 'array:service_id,qty'],
            'services.*.service_id' => ['required', 'integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)],
            'services.*.qty' => ['required', 'integer', 'min:1', 'max:1000'],
        ] + $this->paymentRules();
    }

    public function attributes(): array
    {
        return $this->paymentAttributes() + [
            'room_id' => 'kamar', 'room_ids' => 'pilihan kamar', 'room_ids.*' => 'kamar',
            'guest_id' => 'tamu', 'nights' => 'jumlah malam', 'checkin_time' => 'jam masuk', 'checkout_time' => 'jam cekout',
            'checkin_date' => 'tanggal cekin', 'checkout_date' => 'tanggal cekout',
            'services' => 'layanan tambahan', 'services.*.service_id' => 'layanan tambahan', 'services.*.qty' => 'jumlah layanan',
            'discount_type' => 'jenis diskon', 'discount_value' => 'diskon', 'paid_in_full' => 'pelunasan',
            'room_rates.*' => 'harga kamar per malam',
            'checkout_extension_fee' => 'biaya undur cekout per kamar',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $ids = array_map('strval', $this->input('room_ids', [$this->input('room_id')]));
            foreach (array_keys($this->input('room_rates', [])) as $id) {
                if (! in_array((string) $id, $ids, true)) {
                    $validator->errors()->add('room_rates', 'Harga khusus hanya boleh diisi untuk kamar yang dipilih.');
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'room_id.required_without' => 'Pilih kamar terlebih dahulu.',
            'room_ids.required_without' => 'Pilih minimal satu kamar.',
            'room_ids.*.distinct' => 'Kamar yang sama tidak boleh dipilih dua kali.',
            'guest_id.required' => 'Pilih atau tambahkan tamu terlebih dahulu.',
            'checkin_date.before_or_equal' => 'Tanggal cekin tidak boleh setelah hari ini. Gunakan Booking untuk tanggal mendatang.',
        ];
    }
}
