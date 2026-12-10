<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use App\Models\Stay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class CheckoutQueueTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(10, 0));
        $this->seedHotel();
        $this->actingAs($this->resepsionis);
    }

    private function checkIn(): Stay
    {
        $this->post(route('checkins.store'), [
            'room_id' => $this->room('101')->id, 'guest_id' => $this->guest()->id,
            'nights' => 1, 'checkout_date' => today()->toDateString(), 'checkout_time' => '12:00',
            'paid_in_full' => true, 'payment_method' => 'qris',
        ])->assertSessionHas('success');

        return Stay::query()->firstOrFail();
    }

    private function assertLists(Stay $stay, int $checkinCount, int $checkoutCount): void
    {
        $checkins = $this->get(route('checkins.index'))->assertOk();
        $checkouts = $this->get(route('checkouts.index'))->assertOk();
        $stats = $this->get(route('dashboard'))->assertOk()->viewData('stats');
        $this->assertSame($checkinCount, $checkins->viewData('stays')->total());
        $this->assertSame($checkoutCount, $checkouts->viewData('stays')->total());
        $this->assertSame($checkinCount, $stats['checkin_active']);
        $this->assertSame($checkoutCount, $stats['checkout_active']);
        $this->assertSame($checkinCount > 0, $checkins->viewData('stays')->contains('id', $stay->id));
        $this->assertSame($checkoutCount > 0, $checkouts->viewData('stays')->contains('id', $stay->id));
    }

    public function test_guest_moves_at_the_exact_checkout_time_and_still_requires_operator_processing(): void
    {
        $stay = $this->checkIn();
        $this->assertLists($stay, 1, 0);
        $this->get(route('checkins.index'))->assertSee(route('checkouts.request', $stay));

        $this->travelTo(today()->setTime(11, 59, 59));
        $this->assertLists($stay, 1, 0);
        $this->travelTo(today()->setTime(12, 0));
        $this->assertLists($stay, 0, 1);
        $this->assertSame(StayStatus::Aktif, $stay->refresh()->status);
        $this->assertNull($stay->checked_out_at);
        $this->assertNull($stay->checkout_requested_at);
        $this->assertSame(RoomStatus::Terisi, $stay->room->status);
        $this->assertDatabaseCount('cleanings', 0);

        $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->assertLists($stay, 0, 0);
        $this->assertSame(StayStatus::Selesai, $stay->refresh()->status);
        $this->assertSame(RoomStatus::Dibersihkan, $stay->room->refresh()->status);
        $this->assertDatabaseCount('cleanings', 1);
    }

    public function test_early_checkout_request_moves_the_guest_without_changing_the_schedule_bill_or_room(): void
    {
        $stay = $this->checkIn();
        $before = $stay->only(['checked_in_at', 'planned_checkout_at', 'duration', 'room_price', 'total', 'down_payment']);
        $this->patch(route('checkouts.request', $stay))->assertRedirect(route('checkouts.index'))->assertSessionHas('success');
        $this->assertLists($stay, 0, 1);

        $stay->refresh();
        $this->assertNotNull($stay->checkout_requested_at);
        $this->assertNull($stay->checked_out_at);
        $this->assertSame(StayStatus::Aktif, $stay->status);
        $this->assertEquals($before, $stay->only(array_keys($before)));
        $this->assertSame(RoomStatus::Terisi, $stay->room->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('cleanings', 0);

        $requestedAt = $stay->checkout_requested_at->toDateTimeString();
        $this->travel(5)->minutes();
        $this->patch(route('checkouts.request', $stay))->assertSessionHas('success');
        $this->assertSame($requestedAt, $stay->refresh()->checkout_requested_at->toDateTimeString());

        $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->assertSame(StayStatus::Selesai, $stay->refresh()->status);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_transit_also_moves_only_when_its_scheduled_time_arrives(): void
    {
        $this->post('/transit', [
            'room_id' => $this->room('101')->id, 'guest_id' => $this->guest()->id,
            'mode' => 'manual', 'hours' => 1, 'payment_method' => 'qris',
        ])->assertSessionHas('success');
        $stay = Stay::query()->firstOrFail();
        $this->assertLists($stay, 1, 0);
        $this->travelTo($stay->planned_checkout_at);
        $this->assertLists($stay, 0, 1);
    }

    public function test_manual_transfer_requires_front_desk_access_and_rejects_completed_stays(): void
    {
        $stay = $this->checkIn();
        $this->actingAs($this->housekeeping)->patch(route('checkouts.request', $stay))->assertForbidden();
        $this->assertNull($stay->refresh()->checkout_requested_at);
        $this->actingAs($this->admin)->patch(route('checkouts.request', $stay))->assertSessionHas('success');
        $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->patch(route('checkouts.request', $stay))->assertSessionHas('error');
        $this->assertSame(StayStatus::Selesai, $stay->refresh()->status);
        auth()->logout();
        $this->patch(route('checkouts.request', $stay))->assertRedirect(route('login'));
    }
}
