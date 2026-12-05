<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('rooms', 'number')->ignore($this->route('room'))],
            'room_type_id' => ['required', 'integer', Rule::exists('room_types', 'id')],
            'floor' => ['required', 'integer', 'min:0', 'max:200'],
        ];
    }
}
