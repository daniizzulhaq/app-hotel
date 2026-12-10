<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\CashTransaction;
use App\Models\HotelSetting;
use App\Models\Room;
use App\Models\Service;
use App\Models\Stay;
use App\Services\BillingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(15, 20));
        $this->actingAs($this->resepsionis);
    }

    private function reservationData(): array
    {
        return [
            'guest_id' => $this->guest()->id, 'room_ids' => [$this->room('101')->id], 'nights' => 1,
            'automatic_checkin' => true, 'checkout_time' => '12:00', 'payment_method' => 'qris', 'paid_in_full' => true,
        ];
    }

    public function test_full_day_guest_save_does_not_redirect_json_clients_and_booking_has_its_own_form(): void
    {
        $this->get('/cekin/baru')->assertOk()->assertViewIs('checkins.create')->assertViewHas('guestSaved', false)
            ->assertSee('Simpan data tamu')->assertSee('Diskon')->assertSee('Simpan Reservasi')->assertDontSee('Langkah 1 dari 3')
            ->assertSee('name="checkin_date"', false)->assertSee('Tanggal bisa diubah. Jam otomatis.');

        $this->postJson(route('checkins.guest'), [
            'id_type' => 'KTP', 'id_number' => '1234567890123456', 'name' => 'Tamu Reservasi',
            'address' => 'Jl. Merdeka 1', 'phone' => '081234567890', 'guest_count' => 3,
        ])->assertOk()->assertJsonPath('guest.name', 'Tamu Reservasi')->assertJsonPath('guest.guest_count', 3)
            ->assertJsonPath('today', today()->toDateString())->assertJsonPath('nowTime', '15:20');
        $this->assertDatabaseCount('guests', 1);
        $this->assertDatabaseCount('stays', 0);
        $this->get('/tamu')->assertSee('Tamu Reservasi');
        $this->get('/booking/create?scheduled=1')->assertOk()->assertViewIs('bookings.create');
        $this->get('/booking/create')->assertOk()->assertViewIs('bookings.create');
    }

    public function test_extension_discount_and_full_payment_match_invoice_and_are_not_charged_twice(): void
    {
        $data = $this->reservationData();
        $data['room_ids'][] = $this->room('201')->id;
        $data['services'] = [['service_id' => Service::query()->where('name', 'Sarapan')->value('id'), 'qty' => 2]];
        $data['checkout_time'] = '13:30';
        $data['discount_type'] = 'persen';
        $data['discount_value'] = 10;
        $data['payment_method'] = 'tunai';
        $data['received'] = 1000000;
        $this->postJson(route('checkins.store'), $data)->assertOk()->assertJsonStructure(['redirect'])
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'Kembalian: Rp 172.000'));

        $this->assertDatabaseCount('stays', 2);
        $this->assertDatabaseCount('stay_services', 1);
        $this->assertSame(100000, (int) Stay::query()->sum('checkout_extension_fee'));
        $this->assertSame(92000, (int) Stay::query()->sum('discount_amount'));
        $this->assertSame(828000, (int) Stay::query()->sum('total'));
        $this->assertSame(828000, (int) Stay::query()->sum('down_payment'));
        $this->assertSame(828000, (int) CashTransaction::query()->sum('amount'));

        $stay = Stay::query()->firstOrFail();
        $this->get(route('stays.receipt', $stay))->assertOk()->assertSee('Perpanjangan cekout 2 jam')->assertSee('Diskon')->assertSee('Rp 828.000')->assertSee('LUNAS');
        $this->get(route('stays.invoice.pdf', $stay))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->travelTo($stay->planned_checkout_at->copy()->addMinutes(15));
        foreach (Stay::query()->with(['room.roomType', 'services'])->get() as $entry) {
            $bill = app(BillingCalculator::class)->forStay($entry);
            $this->assertSame(0, $bill['late_fee']);
            $this->assertSame(0, $bill['due']);
            $this->post(route('checkouts.store', $entry), ['payment_method' => 'qris'])->assertSessionHas('success');
        }
        $this->assertSame(828000, (int) CashTransaction::query()->sum('amount'));
        $this->get(route('stays.invoice', $stay))->assertOk()->assertSee('Diskon')->assertSee('Rp 828.000')->assertSee('LUNAS');
    }

    public function test_selected_checkin_date_is_saved_for_all_rooms_and_drives_checkout_and_invoice(): void
    {
        $data = array_replace($this->reservationData(), [
            'room_ids' => [$this->room('101')->id, $this->room('201')->id],
            'checkin_date' => today()->subDays(2)->toDateString(), 'nights' => 3,
        ]);
        $this->postJson(route('checkins.store'), $data)->assertOk();

        $this->assertDatabaseCount('stays', 2);
        foreach (Stay::query()->get() as $stay) {
            $this->assertSame($data['checkin_date'].' 15:20', $stay->checked_in_at->format('Y-m-d H:i'));
            $this->assertSame(today()->addDay()->format('Y-m-d').' 12:00', $stay->planned_checkout_at->format('Y-m-d H:i'));
            $this->assertSame(3, $stay->duration);
            $this->get(route('stays.receipt', $stay))->assertOk()
                ->assertSee(tanggal_jam($stay->checked_in_at));
        }
        $this->assertSame(2250000, (int) Stay::query()->sum('total'));
    }

    public function test_invalid_or_future_checkin_dates_and_expired_checkout_cannot_create_a_reservation(): void
    {
        $data = $this->reservationData();
        foreach (['invalid', '2026-02-30', today()->addDay()->toDateString()] as $date) {
            $this->postJson(route('checkins.store'), array_replace($data, ['checkin_date' => $date]))
                ->assertUnprocessable()->assertJsonValidationErrors('checkin_date');
        }
        $this->postJson(route('checkins.store'), array_replace($data, ['checkin_date' => today()->subDays(2)->toDateString()]))
            ->assertUnprocessable();
        $this->assertDatabaseCount('stays', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(RoomStatus::Tersedia, $this->room('101')->status);
    }

    public function test_early_morning_checkin_can_checkout_at_noon_the_same_day_for_one_night(): void
    {
        $this->travelTo(today()->setTime(1, 0));
        $data = array_replace($this->reservationData(), [
            'room_ids' => [$this->room('101')->id, $this->room('201')->id],
            'checkin_date' => today()->toDateString(), 'checkout_date' => today()->toDateString(),
        ]);
        $this->postJson(route('checkins.store'), $data)->assertOk();

        $this->assertDatabaseCount('stays', 2);
        foreach (Stay::query()->with('room.roomType')->get() as $stay) {
            $this->assertSame(today()->format('Y-m-d').' 01:00', $stay->checked_in_at->format('Y-m-d H:i'));
            $this->assertSame(today()->format('Y-m-d').' 12:00', $stay->planned_checkout_at->format('Y-m-d H:i'));
            $this->assertSame(1, $stay->duration);
            $this->assertSame($stay->room->roomType->price_per_night, $stay->room_price);
            $this->assertSame(0, $stay->checkout_extension_fee);
            $this->get(route('stays.receipt', $stay))->assertOk()->assertSee(tanggal_jam($stay->planned_checkout_at));
        }
        $this->assertSame(750000, (int) Stay::query()->sum('total'));
        $this->assertSame(750000, (int) CashTransaction::query()->sum('amount'));

        $this->travelTo(today()->setTime(12, 0));
        foreach (Stay::query()->get() as $stay) {
            $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
            $this->assertSame(0, $stay->refresh()->late_fee);
        }
        $this->assertSame(750000, (int) CashTransaction::query()->sum('amount'));
    }

    public function test_selected_checkout_date_drives_nights_and_payment_even_if_submitted_nights_differ(): void
    {
        $data = array_replace($this->reservationData(), [
            'checkout_date' => today()->addDays(3)->toDateString(), 'checkout_time' => '10:30', 'nights' => 1,
        ]);
        $this->postJson(route('checkins.store'), $data)->assertOk();

        $stay = Stay::query()->firstOrFail();
        $this->assertSame(today()->addDays(3)->format('Y-m-d').' 10:30', $stay->planned_checkout_at->format('Y-m-d H:i'));
        $this->assertSame(3, $stay->duration);
        $this->assertSame(900000, $stay->room_price);
        $this->assertSame(900000, $stay->total);
        $this->assertSame(900000, $stay->down_payment);
        $this->assertSame(0, $stay->checkout_extension_fee);
    }

    public function test_invalid_checkout_dates_or_times_do_not_create_stays_or_payments(): void
    {
        $data = $this->reservationData();
        foreach (['invalid', '2026-02-30'] as $date) {
            $this->postJson(route('checkins.store'), array_replace($data, ['checkout_date' => $date]))
                ->assertUnprocessable()->assertJsonValidationErrors('checkout_date');
        }
        foreach ([today()->subDay(), today(), today()->addDays(61)] as $date) {
            $this->postJson(route('checkins.store'), array_replace($data, ['checkout_date' => $date->toDateString()]))
                ->assertUnprocessable();
        }
        $this->postJson(route('checkins.store'), array_replace($data, [
            'checkout_date' => today()->toDateString(), 'checkout_time' => '15:20',
        ]))->assertUnprocessable();
        $this->postJson(route('checkins.store'), array_replace($data, [
            'checkin_date' => today()->subDays(2)->toDateString(),
            'checkout_date' => today()->subDay()->toDateString(),
        ]))->assertUnprocessable();

        $this->assertDatabaseCount('stays', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(RoomStatus::Tersedia, $this->room('101')->status);
    }

    public function test_lateness_after_the_paid_extension_adds_only_unpaid_hours_and_keeps_discount(): void
    {
        $data = array_replace($this->reservationData(), ['checkout_time' => '13:30', 'discount_type' => 'nominal', 'discount_value' => 33333]);
        $this->postJson(route('checkins.store'), $data)->assertOk();
        $stay = Stay::query()->with(['room.roomType', 'services'])->firstOrFail();
        $this->assertSame(316667, $stay->total); // 300.000 + 50.000 − 33.333
        $this->travelTo($stay->planned_checkout_at->copy()->setTime(14, 1));
        $bill = app(BillingCalculator::class)->forStay($stay);
        $this->assertSame(1, $bill['late_hours']);
        $this->assertSame(25000, $bill['late_fee']);
        $this->assertSame(25000, $bill['due']);
        $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->assertSame(33333, $stay->refresh()->discount_amount);
        $this->assertSame(341667, $stay->total);
    }

    public function test_more_than_one_hundred_rooms_can_be_reserved_with_exact_discount_allocation(): void
    {
        $template = $this->room('101');
        $ids = [];
        for ($i = 1; $i <= 101; $i++) {
            $ids[] = Room::query()->create([
                'number' => 'U'.$i, 'floor' => 4, 'room_type_id' => $template->room_type_id, 'status' => RoomStatus::Tersedia,
            ])->id;
        }
        $data = array_replace($this->reservationData(), ['room_ids' => $ids, 'discount_type' => 'nominal', 'discount_value' => 100001]);
        $this->postJson(route('checkins.store'), $data)->assertOk();
        $this->assertDatabaseCount('stays', 101);
        $this->assertSame(100001, (int) Stay::query()->sum('discount_amount'));
        $this->assertSame(30199999, (int) Stay::query()->sum('total'));
        $this->assertSame(30199999, (int) Stay::query()->sum('down_payment'));
        $this->assertSame(1, Stay::query()->distinct()->count('invoice_group'));
    }

    public function test_invalid_discounts_and_invalid_checkout_time_leave_all_rooms_available(): void
    {
        $data = $this->reservationData();
        $this->postJson(route('checkins.store'), array_replace($data, ['discount_type' => 'persen', 'discount_value' => 101]))
            ->assertUnprocessable()->assertJsonPath('message', 'Diskon persen harus antara 0 sampai 100.');
        $this->postJson(route('checkins.store'), array_replace($data, ['discount_value' => 999999]))->assertUnprocessable();
        $this->postJson(route('checkins.store'), array_replace($data, ['checkout_time' => '25:00']))
            ->assertUnprocessable()->assertJsonValidationErrors('checkout_time');
        HotelSetting::query()->update(['late_fee_per_hour' => 0]);
        Once::flush();
        $this->postJson(route('checkins.store'), array_replace($data, ['checkout_time' => '13:00']))->assertUnprocessable();
        $this->assertDatabaseCount('stays', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('guests', 1);
        $this->assertSame(RoomStatus::Tersedia, $this->room('101')->status);
    }

    public function test_full_discount_creates_zero_balance_without_recording_a_fake_payment_and_clock_is_automatic(): void
    {
        $data = array_replace($this->reservationData(), [
            'discount_type' => 'persen', 'discount_value' => 100, 'checkin_time' => '01:00',
        ]);
        $this->postJson(route('checkins.store'), $data)->assertOk();
        $stay = Stay::query()->firstOrFail();
        $this->assertSame('15:20', $stay->checked_in_at->format('H:i'));
        $this->assertSame('12:00', $stay->planned_checkout_at->format('H:i'));
        $this->assertSame(300000, $stay->discount_amount);
        $this->assertSame(0, $stay->total);
        $this->assertDatabaseCount('payments', 0);
        $this->get(route('stays.receipt', $stay))->assertOk()->assertSee('Diskon')->assertSee('LUNAS');
    }

    public function test_reschedule_recalculates_paid_extension_and_keeps_the_original_discount(): void
    {
        $this->postJson(route('checkins.store'), array_replace($this->reservationData(), ['discount_type' => 'nominal', 'discount_value' => 33333]))->assertOk();
        $stay = Stay::query()->firstOrFail();
        $this->patch(route('stays.schedule', $stay), ['checkout_date' => today()->addDays(2)->toDateString(), 'checkout_time' => '13:00'])
            ->assertSessionHas('success');
        $stay->refresh();
        $this->assertSame(33333, $stay->discount_amount);
        $this->assertSame(25000, $stay->checkout_extension_fee);
        $this->assertSame(591667, $stay->total);
    }
}
