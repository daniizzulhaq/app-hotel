<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\HotelUpdateRequest;
use App\Models\HotelSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HotelController extends Controller
{
    public function edit(): View
    {
        return view('master.hotel', ['hotel' => HotelSetting::current()]);
    }

    public function update(HotelUpdateRequest $request): RedirectResponse
    {
        $hotel = HotelSetting::current();
        $data = $request->safe()->only(['name', 'address', 'phone']);

        if ($request->hasFile('logo') || $request->boolean('remove_logo')) {
            if ($hotel->logo) {
                Storage::disk('public')->delete($hotel->logo);
            }
            $data['logo'] = $request->hasFile('logo') ? $request->file('logo')->store('logos', 'public') : null;
        }

        $hotel->update($data);

        return redirect()->route('hotel.edit')->with('success', 'Profil hotel berhasil disimpan.');
    }
}
