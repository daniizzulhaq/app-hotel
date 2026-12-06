<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class TransitGuestRequest extends GuestRequest
{
    public function rules(): array
    {
        return [
            'guest_id' => ['nullable', 'integer', Rule::exists('guests', 'id')],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ];
    }
}
