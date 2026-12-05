<?php

namespace Tests\Feature\Concerns;

use App\Models\Guest;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

trait SeedsHotel
{
    protected User $admin;

    protected User $resepsionis;

    protected User $housekeeping;

    protected function seedHotel(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::query()->where('email', 'admin@hotel.test')->firstOrFail();
        $this->resepsionis = User::query()->where('email', 'resepsionis@hotel.test')->firstOrFail();
        $this->housekeeping = User::query()->where('email', 'housekeeping@hotel.test')->firstOrFail();
    }

    protected function room(string $number): Room
    {
        return Room::query()->with('roomType.transitPackages')->where('number', $number)->firstOrFail();
    }

    protected function guest(string $name = 'Budi Tamu'): Guest
    {
        return Guest::query()->create(['name' => $name, 'phone' => '081234567890']);
    }
}
