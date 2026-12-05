<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk transit baru (dengan room_id & guest_id) dan perpanjangan.
 */
class TransitRequest extends FormRequest
{
    use PaymentRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'mode' => ['required', Rule::in(['paket', 'manual'])],
            'transit_package_id' => [Rule::requiredIf(fn () => $this->input('mode') === 'paket' && ! $this->filled('room_ids')), 'nullable', 'integer', Rule::exists('transit_packages', 'id')],
            'hours' => ['required_if:mode,manual', 'nullable', 'integer', 'min:1', 'max:24'],
        ] + $this->paymentRules(amountField: false);

        if ($this->routeIs('transits.store')) {
            $rules['room_id'] = ['required_without:room_ids', 'nullable', 'integer', Rule::exists('rooms', 'id')];
            $rules['room_ids'] = ['required_without:room_id', 'array', 'min:1', 'max:100'];
            $rules['room_ids.*'] = ['required', 'integer', 'distinct', Rule::exists('rooms', 'id')];
            $rules['packages'] = ['nullable', 'array'];
            $rules['packages.*'] = ['nullable', 'integer', Rule::exists('transit_packages', 'id')];
            $rules['guest_id'] = ['required', 'integer', Rule::exists('guests', 'id')];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return $this->paymentAttributes() + [
            'transit_package_id' => 'paket',
            'hours' => 'jumlah jam',
            'room_id' => 'kamar',
            'room_ids' => 'pilihan kamar',
            'room_ids.*' => 'kamar',
            'packages.*' => 'paket transit',
            'guest_id' => 'tamu',
        ];
    }

    public function messages(): array
    {
        return [
            'transit_package_id.required' => 'Pilih paket transit.',
            'hours.required_if' => 'Isi jumlah jam.',
            'room_id.required_without' => 'Pilih kamar terlebih dahulu.',
            'room_ids.required_without' => 'Pilih minimal satu kamar.',
            'room_ids.*.distinct' => 'Kamar yang sama tidak boleh dipilih dua kali.',
            'guest_id.required' => 'Pilih atau tambahkan tamu terlebih dahulu.',
        ];
    }
}
