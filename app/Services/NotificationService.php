<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\StayType;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\HotelSetting;
use App\Models\Stay;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Notifikasi lonceng di header:
 * - tamu menginap yang harus cekout hari ini (atau terlambat)
 * - booking yang datang hari ini
 * - transit yang hampir habis / sudah habis
 */
class NotificationService
{
    /**
     * @return Collection<int, array{level: string, icon: string, title: string, message: string, url: ?string}>
     */
    public function for(User $user): Collection
    {
        if ($user->role === UserRole::Housekeeping) {
            return collect();
        }

        return $this->transitAlerts()
            ->concat($this->checkoutAlerts())
            ->concat($this->arrivalAlerts())
            ->values();
    }

    private function transitAlerts(): Collection
    {
        $warn = HotelSetting::current()->transit_warning_minutes ?: 15;

        return Stay::query()
            ->active()
            ->ofType(StayType::Transit)
            ->where('planned_checkout_at', '<=', now()->addMinutes($warn))
            ->with(['room:id,number', 'guest:id,name'])
            ->orderBy('planned_checkout_at')
            ->get()
            ->map(function (Stay $stay) {
                $minutes = $stay->minutesRemaining();
                $over = $minutes < 0;

                return [
                    'level' => $over ? 'danger' : 'warning',
                    'icon' => 'bolt',
                    'title' => "Transit Kamar {$stay->room->number}",
                    'message' => $over
                        ? "{$stay->guest->name} — lewat ".abs($minutes).' menit'
                        : "{$stay->guest->name} — sisa {$minutes} menit",
                    'url' => route('board.show', $stay->room_id),
                ];
            });
    }

    private function checkoutAlerts(): Collection
    {
        return Stay::query()
            ->active()
            ->ofType(StayType::Menginap)
            ->whereDate('planned_checkout_at', '<=', today())
            ->with(['room:id,number', 'guest:id,name'])
            ->orderBy('planned_checkout_at')
            ->get()
            ->map(function (Stay $stay) {
                $late = $stay->planned_checkout_at->isPast();

                return [
                    'level' => $late ? 'danger' : 'info',
                    'icon' => 'arrow-out',
                    'title' => "Cekout Kamar {$stay->room->number}",
                    'message' => $stay->guest->name.($late
                        ? ' — terlambat sejak '.tanggal_jam($stay->planned_checkout_at)
                        : ' — jadwal cekout '.$stay->planned_checkout_at->format('H:i')),
                    'url' => route('board.show', $stay->room_id),
                ];
            });
    }

    private function arrivalAlerts(): Collection
    {
        return Booking::query()
            ->where('status', BookingStatus::Pending->value)
            ->whereDate('check_in_date', today())
            ->with(['room:id,number', 'guest:id,name'])
            ->orderBy('id')
            ->get()
            ->map(fn (Booking $booking) => [
                'level' => 'info',
                'icon' => 'calendar-days',
                'title' => "Booking datang — Kamar {$booking->room->number}",
                'message' => "{$booking->guest->name} ({$booking->code})",
                'url' => route('board.show', $booking->room_id),
            ]);
    }
}
