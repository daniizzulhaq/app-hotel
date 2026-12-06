<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingUpdateRequest;
use App\Models\HotelSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', ['setting' => HotelSetting::current()]);
    }

    public function update(SettingUpdateRequest $request): RedirectResponse
    {
        HotelSetting::current()->update($request->validated() + ['tax_percent' => 0, 'service_percent' => 0]);

        return redirect()->route('settings.edit')->with('success', 'Pengaturan berhasil disimpan.');
    }
}
