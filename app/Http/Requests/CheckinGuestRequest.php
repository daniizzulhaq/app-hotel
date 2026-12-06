<?php

namespace App\Http\Requests;

use App\Enums\IdType;
use Illuminate\Validation\Rule;

class CheckinGuestRequest extends GuestRequest
{
    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'guest_id' => ['nullable', 'integer', Rule::exists('guests', 'id')],
            'id_type' => ['required', Rule::enum(IdType::class)],
            'id_number' => ['required', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:500'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:100'],
            'room' => ['nullable', 'integer', Rule::exists('rooms', 'id')],
        ]);
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'id_type' => 'jenis identitas',
            'id_number' => 'nomor identitas',
            'address' => 'alamat',
            'phone' => 'no. HP',
            'guest_count' => 'jumlah tamu',
        ];
    }
}
