<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class BookingScheduleTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
    }

    private function booking(string $room = '101', int $days = 0): Booking
    {
        return app(BookingService::class)->create([
            'guest_id' => $this->guest()->id, 'room_id' => $this->room($room)->id,
            'check_in_date' => today()->addDays($days)->toDateString(),
            'check_out_date' => today()->addDays($days + 2)->toDateString(),
            'down_payment' => 100000, 'payment_method' => 'transfer', 'notes' => 'Jadwal tamu fleksibel',
        ], $this->admin);
    }

    public function test_admin_and_receptionist_can_change_only_dates_without_changing_guest_room_notes_or_payment(): void
    {
        foreach (['101' => $this->admin, '102' => $this->resepsionis] as $number => $user) {
            $booking = $this->booking((string) $number);
            $before = $booking->only(['guest_id', 'room_id', 'notes', 'down_payment']);
            $this->assertSame(RoomStatus::Dipesan, $booking->room->status);
            $this->actingAs($user)->get('/booking')->assertOk()->assertSee('Ubah tanggal');

            $this->from('/booking')->patch(route('bookings.schedule', $booking), [
                'check_in_date' => today()->addDays(4)->toDateString(),
                'check_out_date' => today()->addDays(7)->toDateString(),
                'guest_id' => $this->guest('Tamu lain')->id, 'room_id' => $this->room('103')->id,
                'notes' => 'Tidak boleh tertimpa', 'down_payment' => 0,
            ])->assertRedirect('/booking')->assertSessionHas('success');

            $this->assertSame($before, $booking->refresh()->only(array_keys($before)));
            $this->assertSame(today()->addDays(4)->toDateString(), $booking->check_in_date->toDateString());
            $this->assertSame(today()->addDays(7)->toDateString(), $booking->check_out_date->toDateString());
            $this->assertSame(3, $booking->nights());
            $this->assertSame(RoomStatus::Tersedia, $booking->room->status);
            $this->assertSame(1, $booking->payments()->count());
        }
        $this->assertSame(200000, (int) CashTransaction::query()->sum('amount'));
    }

    public function test_rescheduling_to_today_updates_room_status_and_checkin_uses_new_checkout_date(): void
    {
        $booking = $this->booking(days: 5);
        $this->actingAs($this->resepsionis)->patch(route('bookings.schedule', $booking), [
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(3)->toDateString(),
        ])->assertSessionHas('success');
        $this->assertSame(RoomStatus::Dipesan, $this->room('101')->status);
        $this->post(route('bookings.checkin.store', $booking), ['payment_method' => 'tunai'])->assertRedirect();
        $this->assertSame(3, $booking->stay->duration);
        $this->assertSame(today()->addDays(3)->toDateString(), $booking->stay->planned_checkout_at->toDateString());
    }

    public function test_invalid_or_conflicting_dates_are_rejected_without_changing_booking(): void
    {
        $booking = $this->booking();
        $other = $this->booking(days: 4);
        $original = $booking->check_in_date->toDateString();
        $this->actingAs($this->admin);
        $this->patch(route('bookings.schedule', $booking), [
            'check_in_date' => today()->addDays(4)->toDateString(),
            'check_out_date' => today()->addDays(6)->toDateString(),
        ])->assertSessionHas('error');
        $this->assertSame($original, $booking->refresh()->check_in_date->toDateString());

        $this->patch(route('bookings.schedule', $booking), [
            'check_in_date' => $original, 'check_out_date' => $original,
        ])->assertSessionHasErrors(['check_out_date'], errorBag: 'bookingSchedule');
        $this->patch(route('bookings.schedule', $booking), [
            'check_in_date' => 'invalid', 'check_out_date' => '',
        ])->assertSessionHasErrors(['check_in_date', 'check_out_date'], errorBag: 'bookingSchedule');

        // Moving the arrival to the other booking's departure does not overlap.
        $this->patch(route('bookings.schedule', $booking), [
            'check_in_date' => $other->check_out_date->toDateString(),
            'check_out_date' => $other->check_out_date->copy()->addDay()->toDateString(),
        ])->assertSessionHas('success');
    }

    public function test_processed_bookings_and_users_without_booking_access_cannot_reschedule(): void
    {
        $booking = $this->booking();
        $dates = ['check_in_date' => today()->addDay()->toDateString(), 'check_out_date' => today()->addDays(3)->toDateString()];
        $this->patch(route('bookings.schedule', $booking), $dates)->assertRedirect('/login');
        $this->actingAs($this->housekeeping)->patch(route('bookings.schedule', $booking), $dates)->assertForbidden();
        $this->actingAs($this->admin);
        foreach ([BookingStatus::Cancelled, BookingStatus::CheckedIn] as $status) {
            $booking->update(['status' => $status]);
            $this->patch(route('bookings.schedule', $booking), $dates)->assertSessionHas('error');
            $this->assertSame(today()->toDateString(), $booking->refresh()->check_in_date->toDateString());
        }
    }
}
