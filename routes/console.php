<?php

use App\Services\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('hotel:sync-rooms', function (BookingService $bookings) {
    $changed = $bookings->syncAllRooms();
    $this->info("Status kamar disinkronkan dengan booking hari ini ({$changed} kamar berubah).");
})->purpose('Tandai kamar "dipesan" untuk booking yang datang hari ini');

// cPanel: tambahkan cron  * * * * * php /path/artisan schedule:run
Schedule::command('hotel:sync-rooms')->everyFifteenMinutes();
