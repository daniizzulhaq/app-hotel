<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Services\BillingCalculator;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class BookingPaymentTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(10, 0));
    }

    private function booking(int $dp = 100000): Booking
    {
        return app(BookingService::class)->create([
            'guest_id' => $this->guest()->id, 'room_id' => $this->room('101')->id,
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
            'down_payment' => $dp, 'payment_method' => 'transfer',
        ], $this->admin);
    }

    public function test_deposit_partial_payment_and_settlement_are_recorded_once_and_carried_to_checkin(): void
    {
        $booking = $this->booking(); // Total 600.000, DP 100.000.
        $this->actingAs($this->resepsionis)->get('/booking')->assertSee('Bayar sisa')->assertSee('Sisa Rp 500.000');
        $this->get(route('bookings.payment', $booking))->assertOk()->assertSee('Riwayat pembayaran')
            ->assertViewHas('bill', fn ($bill) => $bill['paid'] === 100000 && $bill['due'] === 500000);

        $this->post(route('bookings.pay', $booking), ['payment_amount' => 200000, 'payment_method' => 'tunai', 'received' => 250000])
            ->assertRedirect(route('bookings.payment', $booking))
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'Kembalian: Rp 50.000'));
        $this->assertSame(300000, $booking->refresh()->down_payment);
        $this->assertSame(300000, app(BillingCalculator::class)->forBooking($booking)['due']);

        $this->actingAs($this->admin)->post(route('bookings.pay', $booking), ['payment_amount' => 300000, 'payment_method' => 'qris'])
            ->assertSessionHas('success');
        $this->assertSame(600000, $booking->refresh()->down_payment);
        $this->assertSame(3, $booking->payments()->count());
        $this->assertSame(600000, (int) $booking->payments()->sum('amount'));
        $this->assertSame(600000, (int) CashTransaction::query()->sum('amount'));
        $this->get(route('bookings.payment', $booking))->assertSee('Pembayaran booking lunas')->assertDontSee('Simpan pembayaran');
        $this->get('/booking')->assertSee('Lunas')->assertDontSee('Bayar sisa');

        $this->post(route('bookings.checkin.store', $booking), ['payment_method' => 'tunai'])->assertRedirect();
        $stay = $booking->stay()->firstOrFail();
        $this->assertSame(600000, $stay->down_payment);
        $this->assertSame(600000, $stay->total);
        $this->assertSame(3, $stay->payments()->count());
        $this->assertSame(600000, (int) CashTransaction::query()->sum('amount'));
        $this->get(route('stays.invoice', $stay))->assertOk()->assertSee('LUNAS')->assertSee('Rp 600.000');
    }

    public function test_booking_without_initial_deposit_can_receive_partial_payment(): void
    {
        $booking = $this->booking(0);
        $this->assertSame(0, $booking->payments()->count());
        $this->actingAs($this->resepsionis)->post(route('bookings.pay', $booking), [
            'payment_amount' => 150000, 'payment_method' => 'transfer',
        ])->assertSessionHas('success');
        $this->assertSame(150000, $booking->refresh()->down_payment);
        $this->assertSame(450000, app(BillingCalculator::class)->forBooking($booking)['due']);
    }

    public function test_excessive_initial_deposit_and_short_cash_are_rejected_atomically(): void
    {
        $data = [
            'guest_id' => $this->guest()->id, 'room_id' => $this->room('101')->id,
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDay()->toDateString(),
            'down_payment' => 400000, 'payment_method' => 'tunai',
        ];
        $this->actingAs($this->admin)->post('/booking', $data)->assertSessionHas('error');
        $this->post('/booking', array_replace($data, ['down_payment' => 100000, 'received' => 50000]))->assertSessionHas('error');
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('cash_transactions', 0);
    }

    public function test_overpayment_short_cash_and_repeated_settlement_do_not_change_records(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->admin)->post(route('bookings.pay', $booking), [
            'payment_amount' => 500001, 'payment_method' => 'transfer',
        ])->assertSessionHas('error');
        $this->post(route('bookings.pay', $booking), [
            'payment_amount' => 100000, 'payment_method' => 'tunai', 'received' => 90000,
        ])->assertSessionHas('error');
        $this->assertSame(100000, $booking->refresh()->down_payment);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('cash_transactions', 1);

        $full = ['payment_amount' => 500000, 'payment_method' => 'transfer'];
        $this->post(route('bookings.pay', $booking), $full)->assertSessionHas('success');
        $this->post(route('bookings.pay', $booking), $full)->assertSessionHas('error');
        $this->assertSame(600000, $booking->refresh()->down_payment);
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(600000, (int) CashTransaction::query()->sum('amount'));
    }

    public function test_invalid_payment_fields_are_rejected(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->admin);
        foreach ([0, -1, '1.5', null] as $amount) {
            $this->post(route('bookings.pay', $booking), ['payment_amount' => $amount, 'payment_method' => 'transfer'])
                ->assertSessionHasErrors('payment_amount');
        }
        $this->post(route('bookings.pay', $booking), ['payment_amount' => 100000, 'payment_method' => 'invalid'])
            ->assertSessionHasErrors('payment_method');
        $this->assertSame(100000, $booking->refresh()->down_payment);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_cancelled_and_checked_in_bookings_cannot_receive_booking_payments(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->admin);
        foreach ([BookingStatus::Cancelled, BookingStatus::CheckedIn] as $status) {
            $booking->update(['status' => $status]);
            $this->post(route('bookings.pay', $booking), ['payment_amount' => 100000, 'payment_method' => 'transfer'])
                ->assertSessionHas('error');
            $this->get(route('bookings.payment', $booking))->assertRedirect(route('bookings.index'));
        }
        $this->assertSame(100000, $booking->refresh()->down_payment);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_schedule_changes_recalculate_balance_and_cannot_reduce_total_below_payments(): void
    {
        $booking = $this->booking(400000);
        $this->actingAs($this->admin)->patch(route('bookings.schedule', $booking), [
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDay()->toDateString(),
        ])->assertSessionHas('error');
        $this->assertSame(2, $booking->refresh()->nights());
        $this->patch(route('bookings.schedule', $booking), [
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(3)->toDateString(),
        ])->assertSessionHas('success');
        $this->assertSame(500000, app(BillingCalculator::class)->forBooking($booking->refresh())['due']);
    }

    public function test_only_admin_and_receptionist_have_access_to_booking_payments(): void
    {
        $booking = $this->booking();
        $data = ['payment_amount' => 100000, 'payment_method' => 'transfer'];
        $this->get(route('bookings.payment', $booking))->assertRedirect('/login');
        $this->post(route('bookings.pay', $booking), $data)->assertRedirect('/login');
        $this->actingAs($this->housekeeping)->get(route('bookings.payment', $booking))->assertForbidden();
        $this->post(route('bookings.pay', $booking), $data)->assertForbidden();
        $this->assertSame(100000, $booking->refresh()->down_payment);
        $this->assertSame(1, Payment::query()->count());
    }
}
