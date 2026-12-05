<?php

namespace App\Services;

use App\Enums\CleaningStatus;
use App\Enums\RoomStatus;
use App\Exceptions\BusinessException;
use App\Models\Cleaning;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CleaningService
{
    public function __construct(private readonly BookingService $bookings) {}

    public function start(Cleaning $cleaning, User $user): Cleaning
    {
        return DB::transaction(function () use ($cleaning, $user) {
            $cleaning = Cleaning::query()->whereKey($cleaning->id)->lockForUpdate()->firstOrFail();

            if ($cleaning->status !== CleaningStatus::Menunggu) {
                throw new BusinessException('Kamar ini sudah mulai dibersihkan oleh petugas lain.');
            }

            $cleaning->update([
                'user_id' => $user->id,
                'started_at' => now(),
                'status' => CleaningStatus::Proses,
            ]);

            return $cleaning;
        });
    }

    public function finish(Cleaning $cleaning, User $user): Cleaning
    {
        return DB::transaction(function () use ($cleaning, $user) {
            $cleaning = Cleaning::query()->whereKey($cleaning->id)->lockForUpdate()->firstOrFail();

            if ($cleaning->status !== CleaningStatus::Proses) {
                throw new BusinessException('Pembersihan belum dimulai atau sudah selesai.');
            }

            if ($cleaning->user_id !== $user->id && ! $user->isAdmin()) {
                throw new BusinessException('Hanya petugas yang memulai yang bisa menyelesaikan pembersihan ini.');
            }

            $cleaning->update([
                'finished_at' => now(),
                'status' => CleaningStatus::Selesai,
            ]);

            $room = Room::query()->whereKey($cleaning->room_id)->lockForUpdate()->firstOrFail();

            if ($room->status === RoomStatus::Dibersihkan) {
                $room->update(['status' => RoomStatus::Tersedia]);
                $this->bookings->syncRoom($room);
            }

            return $cleaning;
        });
    }
}
