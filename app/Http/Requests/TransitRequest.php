<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'hours' => [Rule::requiredIf(fn () => $this->input('mode') === 'manual' && ! ($this->routeIs('transits.store') && $this->filled('ends_at'))), 'nullable', 'integer', 'min:1', 'max:24'],
        ] + $this->paymentRules(amountField: false);

        if ($this->routeIs('transits.store')) {
            $rules['room_id'] = ['required_without:room_ids', 'nullable', 'integer', Rule::exists('rooms', 'id')];
            $rules['room_ids'] = ['required_without:room_id', 'array', 'min:1'];
            $rules['room_ids.*'] = ['required', 'integer', 'distinct', Rule::exists('rooms', 'id')];
            $rules['packages'] = ['nullable', 'array'];
            $rules['packages.*'] = ['nullable', 'integer', Rule::exists('transit_packages', 'id')];
            $rules['guest_id'] = ['required', 'integer', Rule::exists('guests', 'id')];
            $rules['started_at'] = ['nullable', 'required_with:ends_at', 'date_format:Y-m-d H:i'];
            $rules['ends_at'] = ['exclude_unless:mode,manual', Rule::requiredIf(fn () => $this->input('mode') === 'manual' && $this->filled('started_at')), 'nullable', 'date_format:Y-m-d H:i'];
            $rules['room_prices'] = ['sometimes', 'array'];
            $rules['room_prices.*'] = ['required', 'integer', 'min:0', 'max:1000000000'];
            $rules['services'] = ['sometimes', 'array', 'max:100'];
            $rules['services.*'] = ['required', 'array:service_id,qty'];
            $rules['services.*.service_id'] = ['required', 'integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)];
            $rules['services.*.qty'] = ['required', 'integer', 'min:1', 'max:1000'];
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
            'started_at' => 'tanggal dan jam masuk', 'ends_at' => 'tanggal dan jam selesai',
            'room_prices.*' => 'harga transit kamar', 'services.*.service_id' => 'layanan tambahan', 'services.*.qty' => 'jumlah layanan',
        ];
    }

    public function messages(): array
    {
        return [
            'transit_package_id.required' => 'Pilih paket transit.',
            'hours.required' => 'Isi jumlah jam atau tanggal dan jam selesai.',
            'room_id.required_without' => 'Pilih kamar terlebih dahulu.',
            'room_ids.required_without' => 'Pilih minimal satu kamar.',
            'room_ids.*.distinct' => 'Kamar yang sama tidak boleh dipilih dua kali.',
            'guest_id.required' => 'Pilih atau tambahkan tamu terlebih dahulu.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $this->routeIs('transits.store') || $validator->errors()->isNotEmpty()) {
                return;
            }
            $ids = array_map('strval', $this->input('room_ids', [$this->input('room_id')]));
            foreach (array_keys($this->input('room_prices', [])) as $id) {
                if (! in_array((string) $id, $ids, true)) {
                    $validator->errors()->add('room_prices', 'Harga khusus hanya boleh diisi untuk kamar yang dipilih.');
                }
            }
        }];
    }
}
