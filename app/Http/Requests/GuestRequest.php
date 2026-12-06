<?php

namespace App\Http\Requests;

use App\Enums\IdType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'id_type' => ['nullable', Rule::enum(IdType::class)],
            'id_number' => ['nullable', 'required_with:id_type', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'guest_count' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama tamu'];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Format no. HP tidak valid (8–20 digit angka).',
            'id_number.required_with' => 'Nomor identitas wajib diisi bila jenis identitas dipilih.',
        ];
    }
}
