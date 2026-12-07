<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Service;
use App\Services\BillingCalculator;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class BookingSettlementTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(14, 49));
        $this->actingAs($this->resepsionis);
    }

    private function booking(): Booking
    {
        $this->room('101')->roomType->update(['price_per_night' => 150000]);

        return app(BookingService::class)->create([
            'guest_id' => $this->guest()->id, 'room_id' => $this->room('101')->id,
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDay()->toDateString(),
            'nightly_rate' => 150000, 'down_payment' => 66667, 'payment_method' => 'transfer',
        ], $this->admin);
    }

    public function test_checkin_settles_exact_remaining_balance_with_one_cash_field_and_change(): void
    {
        $booking = $this->booking();
        $this->get(route('bookings.checkin', $booking))->assertOk()
            ->assertSee('Lunasi saat cekin')->assertSee('Bayar nanti sebelum cekout')
            ->assertDontSee('Tambahan bayar sekarang')->assertDontSee('name="payment_amount"', false);

        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => '1', 'payment_method' => 'tunai', 'received' => 84000,
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'Kembalian: Rp 667'));

        $stay = $booking->stay()->firstOrFail();
        $this->assertSame(150000, $stay->total);
        $this->assertSame(150000, $stay->down_payment);
        $this->assertSame(150000, (int) $stay->payments()->sum('amount'));
        $this->assertSame(150000, (int) CashTransaction::query()->sum('amount'));
        $this->assertSame(0, app(BillingCalculator::class)->forStay($stay)['due']);
        $this->assertSame(BookingStatus::CheckedIn, $booking->refresh()->status);

        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => '1', 'payment_method' => 'tunai', 'received' => 84000,
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('stays', 1);
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_booking_can_check_in_without_payment_then_settle_before_checkout_without_charging_twice(): void
    {
        $booking = $this->booking();
        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => '0', 'payment_method' => 'tunai', 'received' => 1,
            'payment_amount' => 999999,
        ])->assertSessionHas('success');
        $stay = $booking->stay()->firstOrFail();
        $this->assertSame(66667, $stay->down_payment);
        $this->assertDatabaseCount('payments', 1);
        $this->get(route('checkins.index'))->assertSee(route('stays.payment', $stay), false);
        $this->get(route('bookings.index', ['status' => 'checked_in']))
            ->assertSee(route('stays.payment', $stay), false);
        $this->get(route('bookings.payment', $booking))->assertRedirect(route('stays.payment', $stay));
        $this->get(route('stays.payment', $stay))->assertOk()->assertSee('Rp 83.333')
            ->assertDontSee('name="payment_amount"', false);

        $this->post(route('stays.pay', $stay), ['payment_method' => 'tunai', 'received' => 84000])
            ->assertRedirect(route('checkins.index'))
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'Kembalian: Rp 667'));
        $stay->refresh();
        $this->assertSame(150000, $stay->down_payment);
        $this->assertSame(StayStatus::Aktif, $stay->status);
        $this->assertNull($stay->checked_out_at);
        $this->assertSame(RoomStatus::Terisi, $stay->room->status);
        $this->assertDatabaseCount('cleanings', 0);
        $this->assertSame(150000, (int) $stay->payments()->sum('amount'));

        $this->post(route('stays.pay', $stay), ['payment_method' => 'transfer'])->assertSessionHas('error');
        $this->get(route('stays.payment', $stay))->assertSee('Tagihan sudah lunas')->assertDontSee('Lunasi sekarang');
        $this->post(route('checkouts.store', $stay), ['payment_method' => 'tunai'])->assertSessionHas('success');
        $this->assertSame(StayStatus::Selesai, $stay->refresh()->status);
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(150000, (int) CashTransaction::query()->sum('amount'));
    }

    public function test_settlement_includes_checkout_extension_and_ignores_received_for_noncash(): void
    {
        $booking = $this->booking();
        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => '1', 'payment_method' => 'qris', 'received' => 1, 'checkout_time' => '14:00',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $stay = $booking->stay()->firstOrFail();
        $this->assertSame(200000, $stay->total);
        $this->assertSame(200000, $stay->down_payment);
        $this->assertSame(200000, (int) CashTransaction::query()->sum('amount'));
    }

    public function test_short_cash_rejects_settlement_and_checkin_without_changes(): void
    {
        $booking = $this->booking();
        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => '1', 'payment_method' => 'tunai', 'received' => 83000,
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('stays', 0);
        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
        $this->assertDatabaseCount('payments', 1);

        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => '0', 'payment_method' => 'tunai',
        ])->assertSessionHas('success');
        $stay = $booking->stay()->firstOrFail();
        $this->post(route('stays.pay', $stay), ['payment_method' => 'tunai', 'received' => 83000])
            ->assertSessionHas('error');
        $this->assertSame(66667, $stay->refresh()->down_payment);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(66667, (int) CashTransaction::query()->sum('amount'));
    }

    public function test_services_paid_before_checkout_are_allocated_once_and_new_services_can_be_paid_later(): void
    {
        $booking = $this->booking();
        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => '0', 'payment_method' => 'tunai',
        ])->assertSessionHas('success');
        $stay = $booking->stay()->firstOrFail();
        $service = Service::query()->where('name', 'Sarapan')->firstOrFail();
        $this->post(route('stay-services.store'), ['stay_id' => $stay->id, 'service_id' => $service->id, 'qty' => 1])
            ->assertSessionHas('success');
        $this->post(route('stays.pay', $stay), ['payment_method' => 'transfer'])->assertSessionHas('success');
        $this->assertSame(185000, $stay->refresh()->down_payment);
        $this->assertSame(35000, (int) CashTransaction::query()->where('category', 'Layanan')->sum('amount'));

        $this->post(route('stay-services.store'), ['stay_id' => $stay->id, 'service_id' => $service->id, 'qty' => 1])
            ->assertSessionHas('success');
        $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->assertSame(70000, (int) CashTransaction::query()->where('category', 'Layanan')->sum('amount'));
        $this->assertSame(83333, (int) CashTransaction::query()->where('category', 'Menginap')->sum('amount'));
        $this->assertSame(66667, (int) CashTransaction::query()->where('category', 'DP Booking')->sum('amount'));
        $this->assertSame(220000, (int) $stay->payments()->sum('amount'));
    }

    public function test_finished_stays_invalid_fields_and_unauthorized_users_cannot_pay(): void
    {
        $booking = $this->booking();
        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => '0', 'payment_method' => 'tunai',
        ])->assertSessionHas('success');
        $stay = $booking->stay()->firstOrFail();
        $this->post(route('stays.pay', $stay), ['payment_method' => 'invalid'])->assertSessionHasErrors('payment_method');
        $this->post(route('stays.pay', $stay), ['payment_method' => 'tunai', 'received' => -1])->assertSessionHasErrors('received');
        $this->actingAs($this->housekeeping)->get(route('stays.payment', $stay))->assertForbidden();
        $this->post(route('stays.pay', $stay), ['payment_method' => 'transfer'])->assertForbidden();
        $this->actingAs($this->admin);
        $stay->update(['status' => StayStatus::Selesai]);
        $this->get(route('stays.payment', $stay))->assertRedirect(route('checkins.index'));
        $this->post(route('stays.pay', $stay), ['payment_method' => 'transfer'])->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 1);
    }
}
