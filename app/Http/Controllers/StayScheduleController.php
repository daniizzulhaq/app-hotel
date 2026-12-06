<?php

namespace App\Http\Controllers;

use App\Http\Requests\StayScheduleRequest;
use App\Models\Stay;
use App\Services\CheckinService;
use Illuminate\Http\RedirectResponse;

class StayScheduleController extends Controller
{
    /** Ubah jadwal cekout tamu menginap (late checkout / tambah / kurangi malam). */
    public function update(StayScheduleRequest $request, Stay $stay, CheckinService $checkins): RedirectResponse
    {
        $before = $stay->planned_checkout_at;
        $stay = $checkins->reschedule(
            $stay, $request->validated('checkout_date'), $request->validated('checkout_time'),
            $request->filled('checkout_extension_fee') ? $request->integer('checkout_extension_fee') : null,
        );

        return back()->with('success', sprintf(
            'Jadwal cekout kamar %s diubah: %s → %s (%d malam, estimasi %s).',
            $stay->room->number, tanggal_jam($before), tanggal_jam($stay->planned_checkout_at),
            $stay->duration, rupiah($stay->total),
        ));
    }
}
