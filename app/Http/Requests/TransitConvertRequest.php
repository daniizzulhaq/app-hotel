<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransitConvertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['nights' => ['required', 'integer', 'min:1', 'max:60']];
    }

    public function attributes(): array
    {
        return ['nights' => 'jumlah malam'];
    }
}
