<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransitPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'hours' => ['required', 'integer', 'min:1', 'max:24'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama paket', 'hours' => 'jumlah jam', 'price' => 'harga paket'];
    }
}
