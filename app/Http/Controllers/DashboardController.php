<?php

namespace App\Http\Controllers;

use App\Models\HotelSetting;
use App\Services\BookingService;
use App\Services\DashboardService;
use App\Support\Menu;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, BookingService $bookings): View
    {
        // Tandai kamar 'dipesan' untuk tamu booking yang datang hari ini (idempotent).
        $bookings->syncAllRooms();

        return view('dashboard', [
            'stats' => $dashboard->stats(),
            'income' => $dashboard->incomeToday(),
            'floors' => $dashboard->roomsByFloor(),
            'mobileMenu' => Menu::homeGridFor($request->user()),
            'warnMinutes' => HotelSetting::current()->transit_warning_minutes,
        ]);
    }
}
