<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Services\BillingCalculator;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class BookingReservationTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(10, 0));
        $this->actingAs($this->resepsionis);
    }

    private function data(): array
    {
        return [
            'room_ids' => [$this->room('101')->id, $this->room('201')->id],
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
            'name' => 'Tamu Booking Bersama', 'address' => 'Jl. Merdeka 12', 'phone' => '081234567890',
            'guest_count' => 4, 'id_type' => 'KTP', 'id_number' => '1234567890123456',
            'down_payment' => 333333, 'payment_method' => 'tunai', 'received' => 400000,
        ];
    }

    public function test_booking_is_one_form_and_search_sorts_by_price_even_when_room_numbers_do_not_match_prices(): void
    {
        $this->room('101')->roomType->update(['price_per_night' => 900000]);
        $this->room('201')->roomType->update(['price_per_night' => 100000]);
        $this->room('301')->roomType->update(['price_per_night' => 500000]);
        $response = $this->get(route('bookings.create'))->assertOk()->assertViewIs('bookings.create')
            ->assertSeeInOrder(['Pilih kamar', 'Nama tamu', 'Alamat', 'No. HP', 'DP dan sisa pembayaran', 'Simpan Booking'])
            ->assertDontSee('Simpan data tamu')->assertDontSee('name="room_id"', false);
        $this->assertSame(['201', '202', '203', '204', '301', '302', '101', '102', '103', '104'], $response->viewData('rooms')->pluck('number')->all());
        $rooms = $this->getJson(route('bookings.rooms', [
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
        ]))->assertOk()->json('rooms');
        $this->assertSame(['201', '202', '203', '204', '301', '302', '101', '102', '103', '104'], array_column($rooms, 'number'));
        $this->assertDatabaseCount('guests', 0);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_multiple_rooms_and_guest_save_together_with_exact_dp_cash_change_and_remaining_balance(): void
    {
        $this->post(route('bookings.store'), $this->data())->assertRedirect(route('bookings.index'))
            ->assertSessionHasNoErrors()->assertSessionHas('success', fn ($message) => str_contains($message, '2 kamar') && str_contains($message, 'Kembalian: Rp 66.667'));
        $this->assertDatabaseCount('guests', 1);
        $this->assertDatabaseHas('guests', ['name' => 'Tamu Booking Bersama', 'address' => 'Jl. Merdeka 12', 'guest_count' => 4]);
        $bookings = Booking::query()->with('room.roomType')->orderBy('room_id')->get();
        $this->assertCount(2, $bookings);
        $this->assertSame(1, $bookings->pluck('guest_id')->unique()->count());
        $this->assertSame([133333, 200000], $bookings->pluck('down_payment')->all());
        $this->assertSame(333333, (int) Payment::query()->sum('amount'));
        $this->assertSame(333333, (int) CashTransaction::query()->sum('amount'));
        $this->assertSame(1166667, $bookings->sum(fn ($booking) => app(BillingCalculator::class)->forBooking($booking)['due']));
        foreach ($bookings as $booking) {
            $this->assertSame(RoomStatus::Dipesan, $booking->room->status);
        }
        $booking = $bookings->first();
        $this->post(route('bookings.checkin.store', $booking), ['payment_method' => 'qris'])->assertSessionHas('success');
        $stay = $booking->stay()->firstOrFail();
        $this->assertSame(133333, $stay->down_payment);
        $this->assertSame(133333, (int) $stay->payments()->sum('amount'));
    }

    public function test_one_conflicting_room_rolls_back_all_rooms_guest_and_payments(): void
    {
        $guest = $this->guest();
        app(BookingService::class)->create([
            'room_id' => $this->room('201')->id, 'guest_id' => $guest->id,
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
        ], $this->admin);
        $this->post(route('bookings.store'), $this->data())->assertSessionHas('error');
        $this->assertDatabaseCount('guests', 1);
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('cash_transactions', 0);
        $this->assertSame(RoomStatus::Tersedia, $this->room('101')->status);
        $this->assertDatabaseMissing('guests', ['name' => 'Tamu Booking Bersama']);
    }

    public function test_duplicate_rooms_invalid_guest_overpayment_and_insufficient_cash_leave_no_records(): void
    {
        $data = $this->data();
        $this->post(route('bookings.store'), array_replace($data, ['room_ids' => [$data['room_ids'][0], $data['room_ids'][0]]]))
            ->assertSessionHasErrors('room_ids.0');
        $this->post(route('bookings.store'), array_replace($data, ['address' => '', 'phone' => 'invalid']))
            ->assertSessionHasErrors(['address', 'phone']);
        $this->post(route('bookings.store'), array_replace($data, ['down_payment' => 1500001]))->assertSessionHas('error');
        $this->post(route('bookings.store'), array_replace($data, ['received' => 10]))->assertSessionHas('error');
        $this->assertDatabaseCount('guests', 0);
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(RoomStatus::Tersedia, $this->room('101')->status);
    }

    public function test_existing_guest_is_reused_and_booking_can_be_saved_without_dp_or_identity(): void
    {
        $guest = $this->guest();
        $data = array_replace($this->data(), ['guest_id' => $guest->id, 'down_payment' => 0, 'id_type' => null, 'id_number' => null]);
        $this->post(route('bookings.store'), $data)->assertSessionHasNoErrors()->assertRedirect(route('bookings.index'));
        $this->assertDatabaseCount('guests', 1);
        $this->assertSame('Tamu Booking Bersama', $guest->refresh()->name);
        $this->assertSame(2, $guest->bookings()->count());
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_booking_badge_counts_pending_bookings_on_mobile_and_desktop_and_drops_on_cancel_and_checkin(): void
    {
        $this->get('/dashboard')->assertOk()->assertDontSee('data-booking-count=', false);
        $this->post(route('bookings.store'), array_replace($this->data(), ['down_payment' => 0]))->assertRedirect();
        $page = $this->get('/dashboard')->assertOk()->assertSee('data-booking-count="2"', false);
        $this->assertSame(2, substr_count($page->getContent(), 'data-booking-count="2"'));
        $bookings = Booking::query()->orderBy('id')->get();
        $this->patch(route('bookings.cancel', $bookings[0]))->assertSessionHas('success');
        $this->get('/dashboard')->assertSee('data-booking-count="1"', false)->assertDontSee('data-booking-count="2"', false);
        $this->post(route('bookings.checkin.store', $bookings[1]), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->get('/dashboard')->assertDontSee('data-booking-count=', false);
        $this->assertSame(BookingStatus::CheckedIn, $bookings[1]->refresh()->status);
    }

    public function test_availability_validates_dates_and_is_not_accessible_to_housekeeping(): void
    {
        $this->getJson(route('bookings.rooms', ['check_in_date' => '2026-02-30', 'check_out_date' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors(['check_in_date', 'check_out_date']);
        $this->actingAs($this->housekeeping)->getJson(route('bookings.rooms', [
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDay()->toDateString(),
        ]))->assertForbidden();
    }
}
