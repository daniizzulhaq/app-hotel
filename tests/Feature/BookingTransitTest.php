<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use App\Enums\StayType;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Stay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class BookingTransitTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(10, 0));
    }

    private function book(string $room, string $from, string $to, int $dp = 0): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->resepsionis)->post('/booking', [
            'guest_id' => $this->guest()->id, 'room_id' => $this->room($room)->id,
            'check_in_date' => $from, 'check_out_date' => $to,
            'down_payment' => $dp, 'payment_method' => $dp ? 'transfer' : null,
        ]);
    }

    public function test_booking_with_dp_conflict_detection_and_available_rooms(): void
    {
        $from = today()->addDays(3)->toDateString();
        $to = today()->addDays(5)->toDateString();

        $this->book('101', $from, $to, 200000)->assertRedirect('/booking');

        $booking = Booking::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^BK-\d{8}-0001$/', $booking->code);
        $this->assertDatabaseHas('cash_transactions', ['category' => 'DP Booking', 'amount' => 200000]);
        $this->assertSame(RoomStatus::Tersedia, $this->room('101')->status); // belum hari kedatangan

        // Bentrok (irisan 1 malam) ditolak.
        $this->book('101', today()->addDays(4)->toDateString(), today()->addDays(6)->toDateString())->assertSessionHas('error');
        // Cekout tgl 5 & cekin tgl 5 tidak bentrok.
        $this->book('101', $to, today()->addDays(7)->toDateString())->assertRedirect('/booking');

        // Kamar 101 tidak muncul di pencarian kamar kosong untuk tanggal tsb.
        $rooms = $this->actingAs($this->resepsionis)->get("/booking/create?check_in_date={$from}&check_out_date={$to}")->viewData('rooms');
        $this->assertNotContains('101', $rooms->pluck('number'));
        $this->assertContains('102', $rooms->pluck('number'));

        // Walk-in 4 malam di 101 bentrok dengan booking.
        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $this->room('101')->id, 'guest_id' => $this->guest()->id, 'nights' => 4, 'payment_method' => 'tunai',
        ])->assertSessionHas('error', fn ($m) => str_contains($m, 'sudah dibooking'));

        // Ubah lalu batalkan.
        $this->actingAs($this->resepsionis)->put("/booking/{$booking->id}", [
            'guest_id' => $booking->guest_id, 'room_id' => $this->room('102')->id,
            'check_in_date' => $from, 'check_out_date' => $to, 'notes' => 'Pindah kamar',
        ])->assertRedirect('/booking');
        $this->assertSame($this->room('102')->id, $booking->refresh()->room_id);

        $this->actingAs($this->resepsionis)->patch("/booking/{$booking->id}/batal")->assertSessionHas('success');
        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
    }

    public function test_booking_today_marks_room_and_checkin_carries_dp(): void
    {
        $this->book('203', today()->toDateString(), today()->addDays(2)->toDateString(), 300000);
        $booking = Booking::query()->firstOrFail();

        $this->assertSame(RoomStatus::Dipesan, $this->room('203')->status);
        $this->actingAs($this->resepsionis)->get("/booking/{$booking->id}/cekin")->assertOk();

        $this->actingAs($this->resepsionis)->post("/booking/{$booking->id}/cekin", ['payment_amount' => 100000, 'payment_method' => 'tunai'])
            ->assertRedirect();

        $stay = Stay::query()->firstOrFail();
        $this->assertSame($booking->id, $stay->booking_id);
        $this->assertSame(400000, $stay->down_payment);
        $this->assertSame(2, $stay->duration);
        $this->assertSame(BookingStatus::CheckedIn, $booking->refresh()->status);
        $this->assertSame(RoomStatus::Terisi, $this->room('203')->status);
        $this->assertSame(2, $stay->payments()->count()); // DP booking ikut tertaut ke stay

        // Batalkan booking yang sudah cekin tidak boleh.
        $this->actingAs($this->resepsionis)->patch("/booking/{$booking->id}/batal")->assertSessionHas('error');
    }

    public function test_cancel_booking_today_releases_room(): void
    {
        $this->book('204', today()->toDateString(), today()->addDay()->toDateString());
        $booking = Booking::query()->firstOrFail();
        $this->assertSame(RoomStatus::Dipesan, $this->room('204')->status);

        $this->actingAs($this->resepsionis)->patch("/booking/{$booking->id}/batal");
        $this->assertSame(RoomStatus::Tersedia, $this->room('204')->status);
    }

    public function test_transit_package_manual_extend_and_overdue_checkout(): void
    {
        $room = $this->room('102'); // Standard: 50.000/jam, jam tambahan 40.000, paket 3 jam 120.000
        $package = $room->roomType->transitPackages->firstWhere('hours', 3);

        $this->actingAs($this->resepsionis)->post('/transit', [
            'room_id' => $room->id, 'guest_id' => $this->guest()->id, 'mode' => 'paket',
            'transit_package_id' => $package->id, 'payment_method' => 'tunai', 'received' => 150000,
        ])->assertRedirect()->assertSessionHas('success', fn ($m) => str_contains($m, 'Kembalian: Rp 30.000'));

        $stay = Stay::query()->firstOrFail();
        $this->assertSame(StayType::Transit, $stay->type);
        $this->assertSame(120000, $stay->room_price);
        $this->assertSame('13:00', $stay->planned_checkout_at->format('H:i'));
        $this->assertSame(RoomStatus::Terisi, $room->refresh()->status);

        // Paket milik tipe lain ditolak.
        $other = $this->room('301')->roomType->transitPackages->first();
        $this->actingAs($this->resepsionis)->post('/transit', [
            'room_id' => $this->room('103')->id, 'guest_id' => $this->guest()->id, 'mode' => 'paket',
            'transit_package_id' => $other->id, 'payment_method' => 'tunai',
        ])->assertSessionHas('error');

        // Jam manual: 2 jam × 50.000.
        $this->actingAs($this->resepsionis)->post('/transit', [
            'room_id' => $this->room('103')->id, 'guest_id' => $this->guest()->id, 'mode' => 'manual', 'hours' => 2, 'payment_method' => 'qris',
        ]);
        $this->assertSame(100000, Stay::query()->where('room_id', $this->room('103')->id)->value('room_price'));

        // Perpanjang 1 jam manual (50.000).
        $this->actingAs($this->resepsionis)->post("/transit/{$stay->id}/perpanjang", ['mode' => 'manual', 'hours' => 1, 'payment_method' => 'tunai'])
            ->assertSessionHas('success');
        $stay->refresh();
        $this->assertSame('14:00', $stay->planned_checkout_at->format('H:i'));
        $this->assertSame(170000, $stay->down_payment);
        $this->assertSame(4, $stay->duration);

        $this->actingAs($this->resepsionis)->get('/transit')->assertOk()->assertSee('102');

        // Lewat 61 menit → 2 jam tambahan × 40.000 = 80.000.
        $this->travelTo($stay->planned_checkout_at->copy()->addMinutes(61));
        $this->actingAs($this->resepsionis)->post("/cekout/{$stay->id}", ['payment_method' => 'tunai'])->assertRedirect();

        $stay->refresh();
        $this->assertSame(2, $stay->extra_hours);
        $this->assertSame(80000, $stay->extra_hour_fee);
        $this->assertSame(250000, $stay->total);
        $this->assertSame(0, $stay->tax);
        $this->assertSame(250000, (int) CashTransaction::query()->where('category', 'Transit')->whereIn('source_id', $stay->payments()->pluck('id'))->sum('amount'));
        $this->assertSame(RoomStatus::Dibersihkan, $room->refresh()->status);
        $this->actingAs($this->resepsionis)->get("/stay/{$stay->id}/invoice")->assertSee('STRUK TRANSIT');
    }

    public function test_transit_can_be_converted_to_menginap(): void
    {
        $room = $this->room('201'); // Deluxe 450.000/malam, paket 3 jam 175.000
        $this->actingAs($this->resepsionis)->post('/transit', [
            'room_id' => $room->id, 'guest_id' => $this->guest()->id, 'mode' => 'paket',
            'transit_package_id' => $room->roomType->transitPackages->firstWhere('hours', 3)->id, 'payment_method' => 'tunai',
        ]);
        $stay = Stay::query()->firstOrFail();

        $this->actingAs($this->resepsionis)->post("/transit/{$stay->id}/menginap", ['nights' => 1])->assertRedirect("/cekout/{$stay->id}");

        $stay->refresh();
        $this->assertSame(StayType::Menginap, $stay->type);
        $this->assertSame(450000, $stay->room_price);
        $this->assertSame(175000, $stay->down_payment); // uang transit jadi DP
        $this->assertNull($stay->transit_package_id);
        $this->assertSame(today()->addDay()->setTime(12, 0)->toDateTimeString(), $stay->planned_checkout_at->toDateTimeString());
    }
}
