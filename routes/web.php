<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingPrintController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\CashController;
use App\Http\Controllers\Finance\ExpenseController;
use App\Http\Controllers\Finance\IncomeController;
use App\Http\Controllers\Finance\ProfitLossController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\HousekeepingController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\Master\HotelController;
use App\Http\Controllers\Master\RoomController;
use App\Http\Controllers\Master\RoomTypeController;
use App\Http\Controllers\Master\ServiceController;
use App\Http\Controllers\Master\TransitPackageController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoomBoardController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StayPaymentController;
use App\Http\Controllers\StayPrintController;
use App\Http\Controllers\StayScheduleController;
use App\Http\Controllers\StayServiceController;
use App\Http\Controllers\TransitController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route(auth()->user()->homeRoute())
        : redirect()->route('login');
});

Route::middleware(['auth', 'active'])->group(function () {
    // ===== Semua role =====
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/info', [InfoController::class, 'info'])->name('info');

    // ===== Admin + Resepsionis =====
    Route::middleware('role:admin,resepsionis')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/status-kamar', [RoomBoardController::class, 'index'])->name('board.index');
        Route::get('/status-kamar/{room}', [RoomBoardController::class, 'show'])->name('board.show');
        Route::patch('/status-kamar/{room}/bersih', [RoomBoardController::class, 'markClean'])->name('board.clean');

        // Buku tamu
        Route::get('/tamu/cari', [GuestController::class, 'search'])->name('guests.search');
        Route::post('/tamu/cepat', [GuestController::class, 'quickStore'])->name('guests.quick-store');
        Route::resource('tamu', GuestController::class)->parameters(['tamu' => 'guest'])->names('guests');

        // Cekin & cekout
        Route::get('/cekin', [CheckinController::class, 'index'])->name('checkins.index');
        Route::get('/cekin/baru', [CheckinController::class, 'create'])->name('checkins.create');
        Route::post('/cekin/tamu', [CheckinController::class, 'saveGuest'])->name('checkins.guest');
        Route::post('/cekin', [CheckinController::class, 'store'])->name('checkins.store');
        Route::get('/cekout', [CheckoutController::class, 'index'])->name('checkouts.index');
        Route::patch('/cekout/{stay}/pindahkan', [CheckoutController::class, 'requestCheckout'])->name('checkouts.request');
        Route::get('/cekout/{stay}', [CheckoutController::class, 'show'])->name('checkouts.show');
        Route::post('/cekout/{stay}', [CheckoutController::class, 'store'])->name('checkouts.store');
        Route::patch('/stay/{stay}/jadwal', [StayScheduleController::class, 'update'])->name('stays.schedule');
        Route::get('/stay/{stay}/pembayaran', [StayPaymentController::class, 'show'])->name('stays.payment');
        Route::post('/stay/{stay}/pembayaran', [StayPaymentController::class, 'store'])->name('stays.pay');

        // Layanan tamu
        Route::get('/layanan-tamu', [StayServiceController::class, 'index'])->name('stay-services.index');
        Route::post('/layanan-tamu', [StayServiceController::class, 'store'])->name('stay-services.store');
        Route::delete('/layanan-tamu/{stayService}', [StayServiceController::class, 'destroy'])->name('stay-services.destroy');

        // Cetak
        Route::get('/stay/{stay}/bukti-cekin', [StayPrintController::class, 'receipt'])->name('stays.receipt');
        Route::get('/stay/{stay}/bukti-cekin/pdf', [StayPrintController::class, 'receiptPdf'])->name('stays.receipt.pdf');
        Route::get('/stay/{stay}/invoice', [StayPrintController::class, 'invoice'])->name('stays.invoice');
        Route::get('/stay/{stay}/invoice/pdf', [StayPrintController::class, 'invoicePdf'])->name('stays.invoice.pdf');

        // Booking
        Route::get('/booking/kalender', [BookingController::class, 'calendar'])->name('bookings.calendar');
        Route::get('/booking/kamar-tersedia', [BookingController::class, 'availableRooms'])->name('bookings.rooms');
        Route::get('/booking/{booking}/invoice', [BookingPrintController::class, 'invoice'])->name('bookings.invoice');
        Route::get('/booking/{booking}/invoice/pdf', [BookingPrintController::class, 'invoicePdf'])->name('bookings.invoice.pdf');
        Route::patch('/booking/{booking}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::patch('/booking/{booking}/jadwal', [BookingController::class, 'updateSchedule'])->name('bookings.schedule');
        Route::get('/booking/{booking}/pembayaran', [BookingController::class, 'payment'])->name('bookings.payment');
        Route::post('/booking/{booking}/pembayaran', [BookingController::class, 'pay'])->name('bookings.pay');
        Route::get('/booking/{booking}/cekin', [BookingController::class, 'checkinForm'])->name('bookings.checkin');
        Route::post('/booking/{booking}/cekin', [BookingController::class, 'checkin'])->name('bookings.checkin.store');
        Route::resource('booking', BookingController::class)->except(['show', 'destroy'])
            ->parameters(['booking' => 'booking'])->names('bookings');

        // Transit
        Route::get('/transit', [TransitController::class, 'index'])->name('transits.index');
        Route::get('/transit/baru', [TransitController::class, 'create'])->name('transits.create');
        Route::post('/transit/tamu', [TransitController::class, 'saveGuest'])->name('transits.guest');
        Route::post('/transit', [TransitController::class, 'store'])->name('transits.store');
        Route::post('/transit/{stay}/perpanjang', [TransitController::class, 'extend'])->name('transits.extend');
        Route::post('/transit/{stay}/menginap', [TransitController::class, 'convert'])->name('transits.convert');

        // Riwayat
        Route::get('/riwayat', [HistoryController::class, 'index'])->name('history.index');
        Route::get('/riwayat/export/pdf', [HistoryController::class, 'pdf'])->name('history.pdf');
        Route::get('/riwayat/export/excel', [HistoryController::class, 'excel'])->name('history.excel');
        Route::get('/riwayat/{stay}', [HistoryController::class, 'show'])->name('history.show');
    });

    // ===== Admin + Housekeeping =====
    Route::middleware('role:admin,housekeeping')->group(function () {
        Route::get('/housekeeping', [HousekeepingController::class, 'index'])->name('housekeeping.index');
        Route::patch('/housekeeping/{cleaning}/mulai', [HousekeepingController::class, 'start'])->name('housekeeping.start');
        Route::patch('/housekeeping/{cleaning}/selesai', [HousekeepingController::class, 'finish'])->name('housekeeping.finish');
        Route::get('/kinerja', [PerformanceController::class, 'index'])->name('performance.index');
    });

    // ===== Khusus Admin =====
    Route::middleware('role:admin')->group(function () {
        Route::prefix('master')->group(function () {
            Route::get('/hotel', [HotelController::class, 'edit'])->name('hotel.edit');
            Route::put('/hotel', [HotelController::class, 'update'])->name('hotel.update');

            Route::patch('/karyawan/{user}/status', [UserController::class, 'toggle'])->name('users.toggle');
            Route::put('/karyawan/{user}/password', [UserController::class, 'resetPassword'])->name('users.reset-password');
            Route::resource('karyawan', UserController::class)->except('show')->parameters(['karyawan' => 'user'])->names('users');

            Route::resource('tipe-kamar', RoomTypeController::class)->parameters(['tipe-kamar' => 'room_type'])->names('room-types');
            Route::post('/tipe-kamar/{room_type}/paket', [TransitPackageController::class, 'store'])->name('transit-packages.store');
            Route::put('/tipe-kamar/{room_type}/paket/{package}', [TransitPackageController::class, 'update'])->name('transit-packages.update');
            Route::delete('/tipe-kamar/{room_type}/paket/{package}', [TransitPackageController::class, 'destroy'])->name('transit-packages.destroy');

            Route::patch('/kamar/{room}/perbaikan', [RoomController::class, 'toggleMaintenance'])->name('rooms.maintenance');
            Route::resource('kamar', RoomController::class)->except('show')->parameters(['kamar' => 'room'])->names('rooms');

            Route::patch('/layanan/{service}/status', [ServiceController::class, 'toggle'])->name('services.toggle');
            Route::resource('layanan', ServiceController::class)->except('show')->parameters(['layanan' => 'service'])->names('services');
        });

        Route::prefix('keuangan')->group(function () {
            Route::resource('pemasukan', IncomeController::class)->except('show')->parameters(['pemasukan' => 'entry'])->names('incomes');
            Route::resource('pengeluaran', ExpenseController::class)->except('show')->parameters(['pengeluaran' => 'entry'])->names('expenses');
            Route::get('/uang-tunai', [CashController::class, 'index'])->name('cash.index');
            Route::get('/laba-rugi', [ProfitLossController::class, 'index'])->name('profit-loss.index');
            Route::get('/laba-rugi/pdf', [ProfitLossController::class, 'pdf'])->name('profit-loss.pdf');
            Route::get('/laba-rugi/excel', [ProfitLossController::class, 'excel'])->name('profit-loss.excel');
        });

        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/status-aplikasi', [InfoController::class, 'status'])->name('app-status');
    });
});

require __DIR__.'/auth.php';
