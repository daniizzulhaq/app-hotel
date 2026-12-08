<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class BookingInvoiceTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(10, 0));
        $this->actingAs($this->resepsionis);
    }

    private function bookMany(): Booking
    {
        $response = $this->post(route('bookings.store'), [
            'room_ids' => [$this->room('101')->id, $this->room('201')->id],
            'name' => 'Tamu Bukti Booking', 'address' => 'Jl. Merdeka 99', 'phone' => '081234567890', 'guest_count' => 3,
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
            'down_payment' => 333333, 'payment_method' => 'qris',
        ])->assertSessionHasNoErrors()->assertRedirect(route('bookings.index'));
        $booking = Booking::query()->firstOrFail();
        $response->assertSessionHas('booking_invoice_id', $booking->id);

        return $booking;
    }

    private function bookOne(int $paid = 100000): Booking
    {
        return app(BookingService::class)->create([
            'guest_id' => $this->guest('Tamu Satu Kamar')->id, 'room_id' => $this->room('101')->id,
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
            'down_payment' => $paid, 'payment_method' => 'transfer',
        ], $this->resepsionis);
    }

    public function test_receptionist_and_admin_can_print_and_download_group_booking_proof_without_changing_payments(): void
    {
        $booking = $this->bookMany();
        $this->get(route('bookings.index'))->assertOk()->assertSee('data-booking-invoice-ready', false)
            ->assertSee(route('bookings.invoice', $booking))->assertSee('Cetak invoice booking');
        foreach ([$this->resepsionis, $this->admin] as $user) {
            $this->actingAs($user)->get(route('bookings.invoice', $booking))->assertOk()
                ->assertSee('INVOICE BOOKING')->assertSee('Cetak 58 mm')->assertSee('Unduh PDF')
                ->assertSee(asset('js/thermal-print.js'))->assertSee('PDF 58 mm (aplikasi cetak)')
                ->assertDontSee('RawBT')->assertDontSee('dialog cetak')->assertDontSee('id="print-method"', false)
                ->assertSee('data-pdf-url="'.route('bookings.invoice.pdf', $booking).'"', false)->assertSee('Pilih aplikasi cetak')
                ->assertSee('Tamu Bukti Booking')->assertSee('Jl. Merdeka 99')->assertSee('081234567890')
                ->assertSee('Kamar 101')->assertSee('Kamar 201')->assertSee('DP DITERIMA')
                ->assertSee('Rp 1.500.000')->assertSee('Rp 333.333')->assertSee('Rp 1.166.667')
                ->assertSee(tanggal(today(), 'j M Y'))->assertSee('14:00')->assertSee('12:00');
            $pdf = $this->get(route('bookings.invoice.pdf', $booking))->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringContainsString('invoice-booking-'.$booking->code.'.pdf', $pdf->headers->get('content-disposition'));
            preg_match_all('/\/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)\s*\]/', $pdf->getContent(), $pages, PREG_SET_ORDER);
            $this->assertNotEmpty($pages);
            $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $pdf->getContent()));
            foreach ($pages as $page) {
                $this->assertEqualsWithDelta(58 / 25.4 * 72, (float) $page[1], 0.01);
            }
            $this->assertLessThan(14400, (float) $pages[0][2]);
        }
        $this->assertDatabaseCount('bookings', 2);
        $this->assertDatabaseCount('guests', 1);
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(333333, (int) CashTransaction::query()->sum('amount'));
    }

    public function test_group_members_share_invoice_but_separate_bookings_for_same_guest_are_not_merged(): void
    {
        $booking = $this->bookMany();
        $other = app(BookingService::class)->create([
            'guest_id' => $booking->guest_id, 'room_id' => $this->room('103')->id,
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
        ], $this->admin);
        $this->assertNull($other->invoice_group);
        $this->assertNotNull($booking->invoice_group);
        foreach (Booking::query()->where('invoice_group', $booking->invoice_group)->get() as $member) {
            $response = $this->get(route('bookings.invoice', $member))->assertOk()->assertSee('Kamar 101')->assertSee('Kamar 201')
                ->assertDontSee('Kamar 103')->assertDontSee($other->code);
            $this->assertCount(2, $response->viewData('entries'));
            $this->assertSame(1500000, $response->viewData('bill')['total']);
        }
        $this->get(route('bookings.invoice', $other))->assertOk()->assertSee('Kamar 103')->assertDontSee('Kamar 101');
    }

    public function test_invoice_updates_after_booking_payments_and_distinguishes_paid_and_unpaid_bookings(): void
    {
        $booking = $this->bookOne(0);
        $this->get(route('bookings.invoice', $booking))->assertOk()->assertSee('BELUM DIBAYAR')->assertDontSee('LUNAS');
        $this->post(route('bookings.pay', $booking), ['payment_amount' => 200000, 'payment_method' => 'transfer'])->assertSessionHas('success');
        $partial = $this->get(route('bookings.invoice', $booking))->assertOk()->assertSee('DP DITERIMA')->assertSee('Transfer');
        $this->assertSame(['total' => 600000, 'paid' => 200000, 'due' => 400000], $partial->viewData('bill'));
        $this->post(route('bookings.pay', $booking), ['payment_amount' => 400000, 'payment_method' => 'qris'])->assertSessionHas('success');
        $paid = $this->get(route('bookings.invoice', $booking))->assertOk()->assertSee('LUNAS');
        $this->assertSame(0, $paid->viewData('bill')['due']);
        $this->assertSame(600000, (int) Payment::query()->sum('amount'));
    }

    public function test_cancelled_room_deposit_cannot_reduce_active_rooms_balance_and_cancelled_invoice_is_labelled(): void
    {
        $booking = $this->bookMany();
        $this->patch(route('bookings.cancel', $booking))->assertSessionHas('success');
        $partial = $this->get(route('bookings.invoice', $booking))->assertOk()->assertSee('DIBATALKAN')->assertSee('DP kamar dibatalkan');
        $this->assertSame(['total' => 900000, 'paid' => 200000, 'due' => 700000], $partial->viewData('bill'));
        $this->assertSame(133333, $partial->viewData('cancelledPaid'));
        $other = Booking::query()->whereKeyNot($booking->id)->firstOrFail();
        $this->patch(route('bookings.cancel', $other))->assertSessionHas('success');
        $cancelled = $this->get(route('bookings.invoice', $booking))->assertOk()->assertSee('DIBATALKAN')->assertDontSee('LUNAS');
        $this->assertTrue($cancelled->viewData('allCancelled'));
        $this->assertSame(0, $cancelled->viewData('bill')['due']);
        $this->assertSame(333333, $cancelled->viewData('cancelledPaid'));
    }

    public function test_invoice_and_checkin_keep_booked_rate_when_master_room_price_changes(): void
    {
        $booking = $this->bookOne();
        $this->room('101')->roomType->update(['price_per_night' => 999999]);
        $this->get(route('bookings.invoice', $booking))->assertOk()->assertSee('Rp 300.000')->assertSee('Rp 600.000')->assertDontSee('Rp 999.999');
        $form = $this->get(route('bookings.checkin', $booking))->assertOk();
        $this->assertSame(600000, $form->viewData('estimate')['total']);
        $this->post(route('bookings.checkin.store', $booking), ['payment_method' => 'qris'])->assertSessionHas('success');
        $stay = $booking->stay()->firstOrFail();
        $this->assertSame(300000, $stay->nightly_rate);
        $this->assertSame(600000, $stay->total);
    }

    public function test_schedule_changes_keep_booked_rate_and_room_changes_use_the_new_rooms_rate(): void
    {
        $booking = $this->bookOne();
        $this->room('101')->roomType->update(['price_per_night' => 999999]);
        $this->patch(route('bookings.schedule', $booking), [
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(3)->toDateString(),
        ])->assertSessionHas('success');
        $this->assertSame(300000, $booking->refresh()->nightly_rate);
        $response = $this->get(route('bookings.invoice', $booking))->assertOk();
        $this->assertSame(900000, $response->viewData('bill')['total']);
        $this->put(route('bookings.update', $booking), [
            'guest_id' => $booking->guest_id, 'room_id' => $this->room('201')->id,
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(3)->toDateString(),
        ])->assertSessionHas('success');
        $this->assertSame(450000, $booking->refresh()->nightly_rate);
        $this->assertSame(1350000, $this->get(route('bookings.invoice', $booking))->viewData('bill')['total']);
    }

    public function test_old_single_bookings_without_invoice_group_or_snapshot_can_still_be_printed(): void
    {
        $booking = $this->bookOne();
        $booking->update(['invoice_group' => null, 'nightly_rate' => null]);
        $response = $this->get(route('bookings.invoice', $booking))->assertOk()->assertSee($booking->code);
        $this->assertCount(1, $response->viewData('entries'));
        $this->assertSame(600000, $response->viewData('bill')['total']);
    }

    public function test_invoice_and_pdf_require_admin_or_receptionist_and_unknown_booking_is_not_found(): void
    {
        $booking = $this->bookOne();
        auth()->logout();
        foreach (['bookings.invoice', 'bookings.invoice.pdf'] as $route) {
            $this->get(route($route, $booking))->assertRedirect('/login');
        }
        foreach (['bookings.invoice', 'bookings.invoice.pdf'] as $route) {
            $this->actingAs($this->housekeeping)->get(route($route, $booking))->assertForbidden();
            $this->actingAs($this->admin)->get(route($route, 999999))->assertNotFound();
        }
        $this->assertDatabaseCount('guests', 1);
        $this->assertSame(100000, (int) CashTransaction::query()->sum('amount'));
    }
}
