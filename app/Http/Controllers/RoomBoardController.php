<?php

namespace App\Http\Controllers;

use App\Enums\RoomStatus;
use App\Models\HotelSetting;
use App\Models\Room;
use App\Services\CleaningService;
use App\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Papan status kamar (untuk admin & resepsionis) + detail per kamar.
 * CRUD kamar ada di menu Lanjutan (khusus admin).
 */
class RoomBoardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        $status = $request->enum('status', RoomStatus::class);

        return view('board.index', [
            'floors' => $dashboard->roomsByFloor($status),
            'stats' => $dashboard->stats(),
            'currentStatus' => $status,
            'warnMinutes' => HotelSetting::current()->transit_warning_minutes,
        ]);
    }

    public function show(Room $room): View
    {
        $room->load([
            'roomType.activeTransitPackages',
            'activeStay.guest',
            'activeStay.transitPackage',
            'activeStay.services.service',
            'upcomingBookings.guest',
        ]);

        $recentStays = $room->stays()
            ->with('guest:id,name')
            ->latest('checked_in_at')
            ->limit(5)
            ->get();

        return view('board.show', [
            'room' => $room,
            'stay' => $room->activeStay,
            'recentStays' => $recentStays,
            'warnMinutes' => HotelSetting::current()->transit_warning_minutes,
        ]);
    }

    public function markClean(Request $request, Room $room, CleaningService $cleaning): RedirectResponse
    {
        $room = $cleaning->markRoomClean($room, $request->user());

        return redirect()->route('board.index', ['status' => RoomStatus::Dibersihkan->value])
            ->with('success', "Kamar {$room->number} sudah dibersihkan. Status kamar: {$room->status->label()}.");
    }
}
