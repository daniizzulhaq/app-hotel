<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('room_types', 'name')->ignore($this->route('room_type'))],
            'price_per_night' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'transit_price_per_hour' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'extra_hour_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama tipe',
            'price_per_night' => 'harga per malam',
            'transit_price_per_hour' => 'harga transit per jam',
            'extra_hour_price' => 'harga jam tambahan',
            'capacity' => 'kapasitas',
            'description' => 'deskripsi',
        ];
    }
}
