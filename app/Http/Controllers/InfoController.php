<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InfoController extends Controller
{
    public function info(): View
    {
        return view('system.info', [
            'version' => config('hotel.version'),
            'releasedAt' => config('hotel.released_at'),
            'support' => config('hotel.support'),
        ]);
    }

    public function status(): View
    {
        $license = config('hotel.license');
        $expiresAt = Carbon::parse($license['expires_at'])->endOfDay();
        $daysLeft = (int) floor(now()->diffInDays($expiresAt, false));

        try {
            DB::connection()->getPdo();
            $database = true;
        } catch (\Throwable) {
            $database = false;
        }

        return view('system.status', [
            'license' => $license,
            'expiresAt' => $expiresAt,
            'daysLeft' => $daysLeft,
            'checks' => [
                ['Koneksi database', $database, $database ? config('database.default') : 'Gagal terhubung'],
                ['Storage link (logo)', is_link(public_path('storage')) || is_dir(public_path('storage')), 'php artisan storage:link'],
                ['Folder storage bisa ditulis', is_writable(storage_path()), storage_path()],
                ['Mode debug dimatikan', ! config('app.debug'), config('app.debug') ? 'APP_DEBUG=true (matikan di server)' : 'APP_DEBUG=false'],
                ['Versi PHP', version_compare(PHP_VERSION, '8.3.0', '>='), PHP_VERSION],
            ],
            'appInfo' => [
                'Versi aplikasi' => config('hotel.version'),
                'Laravel' => app()->version(),
                'Zona waktu' => config('app.timezone'),
                'Lingkungan' => app()->environment(),
            ],
        ]);
    }
}
