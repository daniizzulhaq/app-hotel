<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\CashCategory;
use App\Enums\CashType;
use App\Enums\CleaningStatus;
use App\Enums\IdType;
use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use App\Enums\StayType;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Cleaning;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Service;
use App\Models\Stay;
use App\Models\User;
use App\Support\TransactionCode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh agar dashboard langsung "hidup" (opsional):
 *   php artisan db:seed --class=DemoSeeder
 * Jalankan SETELAH DatabaseSeeder, pada database yang masih kosong transaksinya.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $resepsionis = User::query()->where('email', 'resepsionis@hotel.test')->firstOrFail();
            $rooms = Room::query()->with('roomType.transitPackages')->get()->keyBy('number');

            $guests = collect([
                ['Andi Pratama', '081311112222', IdType::Ktp, '3273010101900001', 'Bandung'],
                ['Siti Rahma', '081322223333', IdType::Ktp, '3273010202920002', 'Cimahi'],
                ['Joko Susilo', '081333334444', IdType::Sim, '920101123456', 'Garut'],
                ['Maria Lestari', '081344445555', IdType::Ktp, '3273010303950003', 'Jakarta'],
                ['Kevin Tan', '081355556666', IdType::Paspor, 'A1234567', 'Singapura'],
            ])->map(fn ($g) => Guest::query()->create([
                'name' => $g[0], 'phone' => $g[1], 'id_type' => $g[2], 'id_number' => $g[3], 'address' => $g[4],
            ]));

            // 1) Menginap 2 malam di 201, cekin kemarin, cekout hari ini
            $room = $rooms['201'];
            $roomPrice = $room->roomType->price_per_night * 2;
            $stay = $this->stay($room, $guests[0], $resepsionis, [
                'type' => StayType::Menginap,
                'checked_in_at' => now()->subDay()->setTime(14, 10),
                'planned_checkout_at' => today()->setTime(12, 0),
                'duration' => 2,
                'room_price' => $roomPrice,
                'tax' => (int) round($roomPrice * 0.10),
                'service_charge' => (int) round($roomPrice * 0.05),
                'down_payment' => 500000,
            ]);
            $this->pay($stay, null, 500000, PaymentMethod::Tunai, CashCategory::Menginap, $resepsionis, now()->subDay()->setTime(14, 10));
            $sarapan = Service::query()->where('name', 'Sarapan')->first();
            $stay->services()->create(['service_id' => $sarapan->id, 'qty' => 2, 'price' => $sarapan->price, 'subtotal' => $sarapan->price * 2]);

            // 2) Menginap 3 malam di 301
            $room = $rooms['301'];
            $roomPrice = $room->roomType->price_per_night * 3;
            $stay = $this->stay($room, $guests[4], $resepsionis, [
                'type' => StayType::Menginap,
                'checked_in_at' => now()->subHours(3),
                'planned_checkout_at' => today()->addDays(3)->setTime(12, 0),
                'duration' => 3,
                'room_price' => $roomPrice,
                'tax' => (int) round($roomPrice * 0.10),
                'service_charge' => (int) round($roomPrice * 0.05),
                'down_payment' => 1000000,
            ]);
            $this->pay($stay, null, 1000000, PaymentMethod::Transfer, CashCategory::Menginap, $resepsionis, now()->subHours(3));

            // 3) Transit paket 3 jam di 102, sisa ±20 menit
            $this->transit($rooms['102'], $guests[1], $resepsionis, 3, now()->subMinutes(160), PaymentMethod::Qris);

            // 4) Transit paket 6 jam di 202, SUDAH LEWAT ±12 menit
            $this->transit($rooms['202'], $guests[2], $resepsionis, 6, now()->subMinutes(372), PaymentMethod::Tunai);

            // 5) Transit paket 12 jam di 103, masih lama
            $this->transit($rooms['103'], $guests[3], $resepsionis, 12, now()->subHour(), PaymentMethod::Tunai);

            // 6) Kamar 104 menunggu dibersihkan (bekas transit)
            $rooms['104']->update(['status' => RoomStatus::Dibersihkan]);
            Cleaning::query()->create(['room_id' => $rooms['104']->id, 'status' => CleaningStatus::Menunggu]);

            // 7) Booking datang hari ini di 203 (DP Rp 200.000)
            $booking = Booking::query()->create([
                'code' => TransactionCode::next(TransactionCode::BOOKING, Booking::class),
                'guest_id' => $guests[3]->id,
                'room_id' => $rooms['203']->id,
                'check_in_date' => today(),
                'check_out_date' => today()->addDays(2),
                'down_payment' => 200000,
                'status' => BookingStatus::Pending,
                'notes' => 'Minta kamar non-smoking',
                'created_by' => $resepsionis->id,
            ]);
            $rooms['203']->update(['status' => RoomStatus::Dipesan]);
            $this->pay(null, $booking, 200000, PaymentMethod::Transfer, CashCategory::DpBooking, $resepsionis, now()->subDays(2));

            // 8) Kamar 302 sedang perbaikan
            $rooms['302']->update(['status' => RoomStatus::Perbaikan]);
        });
    }

    private function stay(Room $room, Guest $guest, User $user, array $data): Stay
    {
        $stay = Stay::query()->create($data + [
            'code' => TransactionCode::next(TransactionCode::STAY, Stay::class),
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'status' => StayStatus::Aktif,
            'created_by' => $user->id,
        ]);

        $room->update(['status' => RoomStatus::Terisi]);

        return $stay;
    }

    private function transit(Room $room, Guest $guest, User $user, int $hours, $checkedInAt, PaymentMethod $method): void
    {
        $package = $room->roomType->transitPackages->firstWhere('hours', $hours);

        $stay = $this->stay($room, $guest, $user, [
            'type' => StayType::Transit,
            'transit_package_id' => $package->id,
            'checked_in_at' => $checkedInAt,
            'planned_checkout_at' => $checkedInAt->copy()->addHours($hours),
            'duration' => $hours,
            'room_price' => $package->price,
            'down_payment' => $package->price,
        ]);

        $this->pay($stay, null, $package->price, $method, CashCategory::Transit, $user, $checkedInAt);
    }

    private function pay(?Stay $stay, ?Booking $booking, int $amount, PaymentMethod $method, CashCategory $category, User $user, $at): void
    {
        $payment = Payment::query()->create([
            'stay_id' => $stay?->id,
            'booking_id' => $booking?->id,
            'amount' => $amount,
            'method' => $method,
            'paid_at' => $at,
            'received_by' => $user->id,
        ]);

        CashTransaction::query()->create([
            'type' => CashType::Masuk,
            'category' => $category->value,
            'amount' => $amount,
            'method' => $method,
            'description' => ($stay?->code ?? $booking?->code),
            'date' => $at->toDateString(),
            'source_type' => Payment::class,
            'source_id' => $payment->id,
            'user_id' => $user->id,
        ]);
    }
}
