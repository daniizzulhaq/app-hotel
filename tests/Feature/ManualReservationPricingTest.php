<?php

namespace Tests\Feature;

use App\Models\CashTransaction;
use App\Models\HotelSetting;
use App\Models\Service;
use App\Models\Stay;
use App\Services\BillingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class ManualReservationPricingTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(15, 0));
        $this->actingAs($this->resepsionis);
    }

    private function data(): array
    {
        return ['guest_id' => $this->guest()->id, 'room_ids' => [$this->room('101')->id], 'nights' => 1, 'paid_in_full' => true, 'payment_method' => 'qris'];
    }

    public function test_custom_room_rate_and_custom_extension_are_charged_without_tax_or_service_and_keep_master_prices(): void
    {
        HotelSetting::query()->update(['tax_percent' => 10, 'service_percent' => 5]);
        Once::flush();
        $standard = $this->room('101');
        $deluxe = $this->room('201');
        $data = array_replace($this->data(), [
            'room_ids' => [$deluxe->id, $standard->id], 'room_rates' => [$standard->id => 225000], 'nights' => 2,
            'checkout_time' => '13:30', 'checkout_extension_fee' => 42500,
            'services' => [['service_id' => Service::query()->where('name', 'Extra Bed')->value('id'), 'qty' => 1]],
            'discount_type' => 'persen', 'discount_value' => 10,
        ]);
        $this->postJson(route('checkins.store'), $data)->assertOk();
        $this->assertSame(300000, $standard->roomType->refresh()->price_per_night);
        $this->assertSame(450000, $deluxe->roomType->refresh()->price_per_night);
        $stays = Stay::query()->orderBy('room_id')->get();
        $this->assertSame(225000, $stays[0]->nightly_rate);
        $this->assertSame(450000, $stays[1]->nightly_rate);
        $this->assertSame(85000, (int) $stays->sum('checkout_extension_fee'));
        $this->assertSame(1381500, (int) $stays->sum('total'));
        $this->assertSame(1381500, (int) CashTransaction::query()->sum('amount'));
        $this->assertSame(0, (int) $stays->sum('tax'));
        $this->assertSame(0, (int) $stays->sum('service_charge'));
        $this->get(route('stays.invoice', $stays[0]))->assertOk()->assertSee('Rp 225.000')->assertSee('Rp 1.381.500')
            ->assertSee('58 mm')->assertDontSee('Pajak')->assertDontSee('Service');
    }

    public function test_custom_rate_and_extension_survive_rescheduling_and_master_rate_changes(): void
    {
        $room = $this->room('101');
        $this->postJson(route('checkins.store'), array_replace($this->data(), [
            'room_rates' => [$room->id => 225000], 'checkout_time' => '13:30', 'checkout_extension_fee' => 10000,
        ]))->assertOk();
        $stay = Stay::query()->firstOrFail();
        $room->roomType->update(['price_per_night' => 950000]);
        $this->patch(route('stays.schedule', $stay), ['checkout_date' => today()->addDays(2)->toDateString(), 'checkout_time' => '13:30'])
            ->assertSessionHas('success');
        $stay->refresh();
        $this->assertSame(225000, $stay->nightlyRate());
        $this->assertSame(450000, $stay->room_price);
        $this->assertSame(10000, $stay->checkout_extension_fee);
        $this->assertSame(460000, $stay->total);
        $this->get(route('stays.invoice', $stay))->assertSee('Rp 225.000')->assertDontSee('Rp 950.000');
        $this->travelTo($stay->planned_checkout_at->copy()->addMinutes(15));
        $bill = app(BillingCalculator::class)->forStay($stay->load(['room.roomType', 'services']));
        $this->assertSame(0, $bill['late_fee']);
        $this->assertSame(10000, $bill['checkout_extension_fee']);
    }

    public function test_manual_checkout_fee_can_be_zero_or_set_without_a_standard_hourly_rate(): void
    {
        HotelSetting::query()->update(['late_fee_per_hour' => 0]);
        Once::flush();
        $data = $this->data();
        $this->postJson(route('checkins.store'), $data + ['checkout_time' => '15:00', 'checkout_extension_fee' => 0])->assertOk();
        $stay = Stay::query()->firstOrFail();
        $this->assertSame(300000, $stay->total);
        $this->assertSame(3, $stay->checkout_extension_hours);
        $this->assertSame(0, $stay->checkout_extension_fee);

        $this->postJson(route('checkins.store'), array_replace($data, [
            'room_ids' => [$this->room('201')->id], 'checkout_time' => '17:00', 'checkout_extension_fee' => 75000,
        ]))->assertOk();
        $second = Stay::query()->latest('id')->firstOrFail();
        $this->assertSame(75000, $second->checkout_extension_fee);
        $this->assertSame(525000, $second->total);
    }

    public function test_invalid_prices_and_prices_for_unselected_rooms_are_rejected(): void
    {
        $data = $this->data();
        foreach ([-1, 'abc', 100.5] as $price) {
            $this->postJson(route('checkins.store'), $data + ['room_rates' => [$this->room('101')->id => $price]])
                ->assertUnprocessable()->assertJsonValidationErrors('room_rates.'.$this->room('101')->id);
        }
        $this->postJson(route('checkins.store'), $data + ['room_rates' => [$this->room('201')->id => 200000]])
            ->assertUnprocessable()->assertJsonValidationErrors('room_rates');
        $this->postJson(route('checkins.store'), $data + ['checkout_time' => '13:00', 'checkout_extension_fee' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors('checkout_extension_fee');
        $this->assertDatabaseCount('stays', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_free_room_rate_is_saved_and_no_payment_is_fabricated(): void
    {
        $this->postJson(route('checkins.store'), $this->data() + ['room_rates' => [$this->room('101')->id => 0]])->assertOk();
        $stay = Stay::query()->firstOrFail();
        $this->assertSame(0, $stay->nightlyRate());
        $this->assertSame(0, $stay->total);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(300000, $this->room('101')->roomType->price_per_night);
    }

    public function test_settings_no_longer_offer_or_accept_tax_and_service_charges(): void
    {
        $this->actingAs($this->admin)->get(route('settings.edit'))->assertOk()->assertDontSee('tax_percent')->assertDontSee('service_percent');
        $this->put(route('settings.update'), [
            'checkin_time' => '14:00', 'checkout_time' => '12:00', 'late_fee_per_hour' => 25000,
            'transit_warning_minutes' => 15, 'tax_percent' => 10, 'service_percent' => 5,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertDatabaseHas('hotel_settings', ['tax_percent' => 0, 'service_percent' => 0]);
    }
}
