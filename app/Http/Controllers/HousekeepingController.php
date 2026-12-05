<?php

namespace App\Http\Controllers;

use App\Enums\CleaningStatus;
use App\Models\Cleaning;
use App\Services\CleaningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HousekeepingController extends Controller
{
    public function index(Request $request): View
    {
        $cleanings = Cleaning::query()
            ->whereIn('cleanings.status', [CleaningStatus::Menunggu->value, CleaningStatus::Proses->value])
            ->with(['room:id,number,floor,room_type_id', 'room.roomType:id,name', 'stay:id,type,checked_out_at', 'user:id,name'])
            // Bekas transit didahulukan karena biasanya harus cepat dipakai lagi.
            ->leftJoin('stays', 'stays.id', '=', 'cleanings.stay_id')
            ->select('cleanings.*')
            ->orderByRaw("CASE WHEN cleanings.status = 'proses' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN stays.type = 'transit' THEN 0 ELSE 1 END")
            ->orderBy('cleanings.created_at')
            ->paginate(20);

        $doneToday = Cleaning::query()
            ->where('user_id', $request->user()->id)
            ->where('status', CleaningStatus::Selesai->value)
            ->whereDate('finished_at', today())
            ->count();

        return view('housekeeping.index', compact('cleanings', 'doneToday'));
    }

    public function start(Request $request, Cleaning $cleaning, CleaningService $service): RedirectResponse
    {
        $service->start($cleaning, $request->user());

        return back()->with('success', "Mulai membersihkan kamar {$cleaning->room->number}.");
    }

    public function finish(Request $request, Cleaning $cleaning, CleaningService $service): RedirectResponse
    {
        $service->finish($cleaning, $request->user());

        return back()->with('success', "Kamar {$cleaning->room->number} selesai dibersihkan dan siap dipakai.");
    }
}
