<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreBookingRequest extends BookingRequest
{
    public function rules(): array
    {
        $guestRules = (new GuestRequest)->rules();
        $guestRules['name'] = ['required_without:guest_id', 'nullable', 'string', 'max:100'];
        array_unshift($guestRules['address'], Rule::requiredIf(fn () => $this->filled('name')));
        array_unshift($guestRules['phone'], Rule::requiredIf(fn () => $this->filled('name')));
        $guestRules['guest_count'][] = 'max:100';

        return array_replace(parent::rules(), $guestRules, [
            'guest_id' => ['required_without:name', 'nullable', 'integer', Rule::exists('guests', 'id')],
            'room_id' => ['required_without:room_ids', 'nullable', 'integer', Rule::exists('rooms', 'id')],
            'room_ids' => ['required_without:room_id', 'array', 'min:1'],
            'room_ids.*' => ['required', 'integer', 'distinct', Rule::exists('rooms', 'id')],
            'check_in_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
        ]);
    }

    public function attributes(): array
    {
        return parent::attributes() + (new GuestRequest)->attributes() + [
            'room_ids' => 'pilihan kamar', 'room_ids.*' => 'kamar', 'address' => 'alamat',
            'phone' => 'no. HP', 'guest_count' => 'jumlah tamu',
            'id_type' => 'jenis identitas', 'id_number' => 'nomor identitas',
        ];
    }

    public function messages(): array
    {
        return parent::messages() + (new GuestRequest)->messages() + [
            'room_ids.required_without' => 'Pilih minimal satu kamar.',
            'room_ids.*.distinct' => 'Kamar yang sama tidak boleh dipilih dua kali.',
        ];
    }
}
