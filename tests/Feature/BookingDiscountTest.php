<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Services\BillingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class BookingDiscountTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(14, 0));
        $this->actingAs($this->resepsionis);
    }

    private function data(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Tamu Diskon', 'address' => 'Jl. Merdeka', 'phone' => '081234567890', 'guest_count' => 1,
            'room_ids' => [$this->room('101')->id],
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
            'discount_type' => 'nominal', 'discount_value' => 0,
            'down_payment' => 0, 'payment_method' => 'transfer',
        ], $overrides);
    }

    public function test_percentage_discount_updates_booking_balance_payment_page_and_invoice(): void
    {
        $this->get(route('bookings.create'))->assertOk()->assertSee('name="discount_value"', false);
        $this->post(route('bookings.store'), $this->data([
            'discount_type' => 'persen', 'discount_value' => 12.5, 'down_payment' => 100000,
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');
        $booking = Booking::query()->firstOrFail();
        $this->assertSame(75000, $booking->discount_amount);
        $bill = app(BillingCalculator::class)->forBooking($booking);
        $this->assertSame(525000, $bill['total']);
        $this->assertSame(425000, $bill['due']);
        $this->get(route('bookings.index'))->assertOk()->assertSee('Diskon Rp 75.000');
        $this->get(route('bookings.payment', $booking))->assertOk()->assertSee('Rp 75.000')->assertSee('Rp 425.000');
        $invoice = $this->get(route('bookings.invoice', $booking))->assertOk()->assertSee('Diskon')->assertSee('Rp 75.000');
        $this->assertSame(525000, $invoice->viewData('bill')['total']);
        $this->get(route('bookings.invoice.pdf', $booking))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->post(route('bookings.pay', $booking), ['payment_amount' => 425001, 'payment_method' => 'qris'])->assertSessionHas('error');
        $this->post(route('bookings.pay', $booking), ['payment_amount' => 425000, 'payment_method' => 'qris'])->assertSessionHas('success');
        $this->assertSame(525000, (int) CashTransaction::query()->sum('amount'));
    }

    public function test_group_discount_and_full_payment_allocate_exactly_without_overpaying_any_room(): void
    {
        $this->post(route('bookings.store'), $this->data([
            'room_ids' => [$this->room('101')->id, $this->room('201')->id],
            'discount_value' => 33333, 'down_payment' => 1466667,
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');
        $bookings = Booking::query()->get();
        $this->assertCount(2, $bookings);
        $this->assertSame(33333, (int) $bookings->sum('discount_amount'));
        $this->assertSame(1466667, (int) $bookings->sum('down_payment'));
        foreach ($bookings as $booking) {
            $this->assertSame(0, app(BillingCalculator::class)->forBooking($booking)['due']);
        }
        $this->assertSame(1466667, (int) Payment::query()->sum('amount'));
        $invoice = $this->get(route('bookings.invoice', $bookings->first()))->assertOk();
        $this->assertSame(['total' => 1466667, 'paid' => 1466667, 'due' => 0], $invoice->viewData('bill'));
    }

    public function test_invalid_discount_and_deposit_over_net_total_leave_no_bookings_guests_or_payments(): void
    {
        foreach ([
            ['discount_value' => -1], ['discount_value' => 'abc'], ['discount_value' => 0.001], ['discount_type' => 'invalid'],
        ] as $invalid) {
            $this->post(route('bookings.store'), $this->data($invalid))->assertSessionHasErrors();
        }
        foreach ([
            ['discount_type' => 'persen', 'discount_value' => 100.01],
            ['discount_value' => 600001], ['discount_value' => 100000, 'down_payment' => 500001],
        ] as $invalid) {
            $this->postJson(route('bookings.store'), $this->data($invalid))->assertUnprocessable();
        }
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('guests', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('cash_transactions', 0);
    }

    public function test_full_discount_creates_no_payment_and_remains_free_after_checkin(): void
    {
        $this->post(route('bookings.store'), $this->data([
            'discount_type' => 'persen', 'discount_value' => 100,
        ]))->assertSessionHas('success');
        $booking = Booking::query()->firstOrFail();
        $this->assertSame(600000, $booking->discount_amount);
        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => 1, 'payment_method' => 'tunai',
        ])->assertSessionHas('success');
        $stay = $booking->stay()->firstOrFail();
        $this->assertSame(600000, $stay->discount_amount);
        $this->assertSame(0, $stay->total);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('cash_transactions', 0);
    }

    public function test_discount_carries_through_checkin_extension_settlement_and_checkout(): void
    {
        $this->post(route('bookings.store'), $this->data([
            'discount_value' => 33333, 'down_payment' => 100000,
        ]))->assertSessionHas('success');
        $booking = Booking::query()->firstOrFail();
        $form = $this->get(route('bookings.checkin', $booking))->assertOk()->assertSee('Diskon booking');
        $this->assertSame(566667, $form->viewData('estimate')['total']);
        $this->room('101')->roomType->update(['price_per_night' => 999999]);
        $this->post(route('bookings.checkin.store', $booking), [
            'settle_balance' => 1, 'payment_method' => 'qris', 'checkout_time' => '14:00',
        ])->assertSessionHas('success');
        $stay = $booking->stay()->firstOrFail();
        $this->assertSame(33333, $stay->discount_amount);
        $this->assertSame(616667, $stay->total);
        $this->assertSame(616667, $stay->down_payment);
        $this->get(route('stays.receipt', $stay))->assertOk()->assertSee('Diskon')->assertSee('Rp 33.333');
        $this->post(route('checkouts.store', $stay), ['payment_method' => 'transfer'])->assertSessionHas('success');
        $this->assertSame(616667, (int) CashTransaction::query()->sum('amount'));
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_edit_and_reschedule_keep_fixed_discount_and_reject_overpaid_or_excessive_discounts(): void
    {
        $this->post(route('bookings.store'), $this->data([
            'discount_type' => 'persen', 'discount_value' => 10, 'down_payment' => 100000,
        ]))->assertSessionHas('success');
        $booking = Booking::query()->firstOrFail();
        $this->get(route('bookings.edit', $booking))->assertOk()->assertSee('name="discount_value"', false);
        $schedule = ['check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(3)->toDateString()];
        $this->patch(route('bookings.schedule', $booking), $schedule)->assertSessionHas('success');
        $this->assertSame(60000, $booking->refresh()->discount_amount);
        $edit = $schedule + ['guest_id' => $booking->guest_id, 'room_id' => $booking->room_id];
        $this->put(route('bookings.update', $booking), $edit + ['discount_type' => 'persen', 'discount_value' => 20])->assertSessionHas('success');
        $this->assertSame(180000, $booking->refresh()->discount_amount);
        $this->put(route('bookings.update', $booking), $edit + ['discount_value' => 850000])->assertSessionHas('error');
        $this->assertSame(180000, $booking->refresh()->discount_amount);
        $this->put(route('bookings.update', $booking), $edit + ['discount_value' => 900001])->assertSessionHas('error');
        $this->assertSame(180000, $booking->refresh()->discount_amount);
        $this->put(route('bookings.update', $booking), $edit + ['discount_value' => ''])->assertSessionHas('success');
        $this->assertSame(0, $booking->refresh()->discount_amount);
        $this->post(route('bookings.checkin.store', $booking), ['payment_method' => 'tunai', 'settle_balance' => 0])->assertSessionHas('success');
        $this->put(route('bookings.update', $booking), $edit + ['discount_value' => 1])->assertSessionHas('error');
        $this->assertSame(BookingStatus::CheckedIn, $booking->refresh()->status);
    }
}
