<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Guest;
use App\Models\Room;
use App\Models\Service;
use App\Models\Stay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class TransitReservationFlowTest extends TestCase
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
        return [
            'guest_id' => $this->guest()->id, 'room_ids' => [$this->room('101')->id],
            'mode' => 'manual', 'started_at' => today()->format('Y-m-d').' 14:30',
            'ends_at' => today()->format('Y-m-d').' 17:00', 'payment_method' => 'qris',
        ];
    }

    public function test_transit_form_has_only_name_phone_checkin_date_and_arrival_departure_times(): void
    {
        $this->get(route('transits.create'))->assertOk()->assertSee('Reservasi Transit')->assertSee('Nama tamu')->assertSee('No. HP')
            ->assertSee('Pilihan kamar')->assertSee('Tambahan layanan')->assertSee('Tanggal cekin')->assertSee('Jam masuk')->assertSee('Jam keluar')->assertSee('Total durasi')
            ->assertDontSee('name="id_number"', false)->assertDontSee('name="address"', false)->assertDontSee('name="guest_count"', false)
            ->assertDontSee('id="end_date"', false)->assertSee('Simpan data tamu')->assertSee('Ubah harga');
    }

    public function test_name_and_phone_are_saved_to_guest_book_before_rooms_and_existing_identity_is_preserved(): void
    {
        $this->postJson(route('transits.guest'), [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone']);
        $this->postJson(route('transits.guest'), ['name' => 'Tamu Transit', 'phone' => '081234567890'])
            ->assertOk()->assertJsonPath('guest.name', 'Tamu Transit');
        $guest = Guest::query()->firstOrFail();
        $this->assertDatabaseCount('stays', 0);
        $this->get(route('guests.index'))->assertSee('Tamu Transit');
        $guest->update(['id_type' => 'KTP', 'id_number' => '1234567890', 'address' => 'Bandung']);
        $this->postJson(route('transits.guest'), ['guest_id' => $guest->id, 'name' => 'Tamu Lama', 'phone' => '089999999999', 'address' => 'Tidak boleh mengganti alamat'])
            ->assertOk()->assertJsonPath('guest.name', 'Tamu Lama');
        $this->assertDatabaseCount('guests', 1);
        $this->assertSame('Bandung', $guest->refresh()->address);
        $this->assertSame('1234567890', $guest->id_number);
    }

    public function test_multiple_rooms_services_custom_price_and_exact_times_share_one_invoice_and_one_payment_total(): void
    {
        $data = array_replace($this->data(), [
            'room_ids' => [$this->room('101')->id, $this->room('201')->id],
            'room_prices' => [$this->room('101')->id => 125000],
            'services' => [['service_id' => Service::query()->where('name', 'Sarapan')->value('id'), 'qty' => 2]],
            'payment_method' => 'tunai', 'received' => 500000,
        ]);
        $this->postJson(route('transits.store'), $data)->assertOk()->assertJsonStructure(['redirect'])
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'Kembalian: Rp 80.000'));
        $stays = Stay::query()->get();
        $this->assertCount(2, $stays);
        $this->assertSame($stays[0]->invoice_group, $stays[1]->invoice_group);
        $this->assertSame(420000, (int) $stays->sum('total'));
        $this->assertSame(420000, (int) $stays->sum('down_payment'));
        $this->assertSame(350000, (int) CashTransaction::query()->where('category', 'Transit')->sum('amount'));
        $this->assertSame(70000, (int) CashTransaction::query()->where('category', 'Layanan')->sum('amount'));
        $this->assertDatabaseCount('stay_services', 1);
        foreach ($stays as $stay) {
            $this->assertSame('14:30', $stay->checked_in_at->format('H:i'));
            $this->assertSame('17:00', $stay->planned_checkout_at->format('H:i'));
            $this->assertSame(3, $stay->duration);
            $this->get(route('stays.invoice', $stay))->assertOk()->assertSee('Sarapan × 2')->assertSee('Rp 420.000')->assertSee('LUNAS')->assertDontSee('Pajak');
            $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
        }
        $this->assertSame(420000, (int) CashTransaction::query()->sum('amount'));
        $this->assertSame(50000, $this->room('101')->roomType->transit_price_per_hour);
    }

    public function test_transit_can_cross_midnight_without_adding_an_overnight_stay(): void
    {
        $this->travelTo(now()->setTime(23, 0));
        $this->postJson(route('transits.store'), array_replace($this->data(), [
            'started_at' => today()->format('Y-m-d').' 22:00', 'ends_at' => today()->addDay()->format('Y-m-d').' 02:00',
        ]))->assertOk();
        $stay = Stay::query()->firstOrFail();
        $this->assertTrue($stay->isTransit());
        $this->assertSame(4, $stay->duration);
        $this->assertSame(200000, $stay->total);
        $this->assertSame(today()->addDay()->format('Y-m-d').' 02:00', $stay->planned_checkout_at->format('Y-m-d H:i'));
    }

    public function test_invalid_or_expired_windows_do_not_create_stays_or_payments(): void
    {
        $data = $this->data();
        foreach ([
            ['started_at' => today()->format('Y-m-d').' 16:00'],
            ['ends_at' => today()->format('Y-m-d').' 14:30'],
            ['ends_at' => today()->addDay()->format('Y-m-d').' 16:00'],
            ['started_at' => today()->format('Y-m-d').' 10:00', 'ends_at' => today()->format('Y-m-d').' 11:00'],
        ] as $window) {
            $this->postJson(route('transits.store'), array_replace($data, $window))->assertUnprocessable();
        }
        $this->assertDatabaseCount('stays', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(RoomStatus::Tersedia, $this->room('101')->status);
    }

    public function test_bad_services_prices_and_unavailable_room_roll_back_the_complete_order(): void
    {
        $data = $this->data();
        $service = Service::query()->firstOrFail();
        $this->postJson(route('transits.store'), $data + ['room_prices' => [$this->room('201')->id => 1]])->assertUnprocessable()->assertJsonValidationErrors('room_prices');
        $service->update(['is_active' => false]);
        $this->postJson(route('transits.store'), $data + ['services' => [['service_id' => $service->id, 'qty' => 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors('services.0.service_id');
        $service->update(['is_active' => true]);
        $this->room('201')->update(['status' => RoomStatus::Terisi]);
        $this->postJson(route('transits.store'), array_replace($data, [
            'room_ids' => [$this->room('101')->id, $this->room('201')->id],
            'services' => [['service_id' => $service->id, 'qty' => 1]],
        ]))->assertUnprocessable();
        $this->assertDatabaseCount('stays', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('stay_services', 0);
        $this->assertDatabaseCount('guests', 1);
    }

    public function test_packages_can_have_different_departure_times_and_include_services_once(): void
    {
        $a = $this->room('101');
        $b = $this->room('201');
        $pa = $a->roomType->transitPackages->firstWhere('hours', 3);
        $pb = $b->roomType->transitPackages->firstWhere('hours', 6);
        $service = Service::query()->where('name', 'Extra Bed')->firstOrFail();
        $data = array_replace($this->data(), [
            'mode' => 'paket', 'room_ids' => [$a->id, $b->id], 'packages' => [$a->id => $pa->id, $b->id => $pb->id],
            'services' => [['service_id' => $service->id, 'qty' => 1]],
        ]);
        unset($data['ends_at']);
        $this->postJson(route('transits.store'), $data)->assertOk();
        $this->assertSame('17:30', Stay::query()->where('room_id', $a->id)->first()->planned_checkout_at->format('H:i'));
        $this->assertSame('20:30', Stay::query()->where('room_id', $b->id)->first()->planned_checkout_at->format('H:i'));
        $this->assertSame($pa->price + $pb->price + $service->price, (int) Stay::query()->sum('total'));
        $this->assertDatabaseCount('stay_services', 1);
    }

    public function test_all_available_rooms_can_be_selected_without_a_limit_of_one_hundred(): void
    {
        $room = $this->room('101');
        $ids = [];
        for ($i = 1; $i <= 101; $i++) {
            $ids[] = Room::query()->create(['number' => 'TR'.$i, 'floor' => 4, 'room_type_id' => $room->room_type_id, 'status' => RoomStatus::Tersedia])->id;
        }
        $this->postJson(route('transits.store'), array_replace($this->data(), ['room_ids' => $ids, 'room_prices' => array_fill_keys($ids, 0)]))->assertOk();
        $this->assertDatabaseCount('stays', 101);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(0, (int) Stay::query()->sum('total'));
    }

    public function test_overnight_transit_cannot_overlap_next_day_booking_arrival(): void
    {
        $this->travelTo(now()->setTime(23, 0));
        $data = array_replace($this->data(), ['started_at' => today()->format('Y-m-d').' 23:00', 'ends_at' => today()->addDay()->format('Y-m-d').' 15:00']);
        Booking::query()->create([
            'code' => 'BK-OVERNIGHT', 'guest_id' => $this->guest('Tamu Booking')->id, 'room_id' => $this->room('101')->id,
            'check_in_date' => today()->addDay(), 'check_out_date' => today()->addDays(2), 'status' => 'pending', 'created_by' => $this->resepsionis->id,
        ]);
        $this->postJson(route('transits.store'), $data)->assertUnprocessable();
        $this->assertDatabaseCount('stays', 0);
        $this->postJson(route('transits.store'), array_replace($data, ['ends_at' => today()->addDay()->format('Y-m-d').' 06:00']))->assertOk();
        $this->assertDatabaseCount('stays', 1);
    }
}
