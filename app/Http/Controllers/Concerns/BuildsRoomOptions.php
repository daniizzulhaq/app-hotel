<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\RoomStatus;
use App\Models\Guest;
use App\Models\Room;
use Illuminate\Support\Collection;

trait BuildsRoomOptions
{
    /** Kamar tersedia + data harga untuk perhitungan Alpine di form. */
    protected function availableRoomOptions(): Collection
    {
        return Room::query()
            ->status(RoomStatus::Tersedia)
            ->with(['roomType:id,name,price_per_night,transit_price_per_hour,extra_hour_price,capacity', 'roomType.activeTransitPackages'])
            ->orderBy('floor')
            ->orderBy('number')
            ->get()
            ->map(fn (Room $room) => [
                'id' => $room->id,
                'number' => $room->number,
                'floor' => $room->floor,
                'type' => $room->roomType->name,
                'capacity' => $room->roomType->capacity,
                'price_per_night' => $room->roomType->price_per_night,
                'transit_price_per_hour' => $room->roomType->transit_price_per_hour,
                'packages' => $room->roomType->activeTransitPackages->map(fn ($p) => [
                    'id' => $p->id, 'name' => $p->name, 'hours' => $p->hours, 'price' => $p->price,
                ])->values(),
            ]);
    }

    protected function selectedGuest(): ?array
    {
        $id = old('guest_id', request('guest'));
        $guest = $id ? Guest::query()->find($id) : null;

        return $guest ? ['id' => $guest->id, 'name' => $guest->name, 'phone' => $guest->phone] : null;
    }
}
