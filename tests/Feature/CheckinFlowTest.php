<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\CashTransaction;
use App\Models\Guest;
use App\Models\Room;
use App\Models\Service;
use App\Models\Stay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class CheckinFlowTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(15, 0));
        $this->actingAs($this->resepsionis);
    }

    private function guestData(): array
    {
        return [
            'id_type' => 'KTP', 'id_number' => '3273012345678901', 'name' => 'Tamu Baru',
            'address' => 'Jalan Merdeka 10, Bandung', 'phone' => '081234567890', 'guest_count' => 2,
        ];
    }

    public function test_guest_is_saved_in_guest_book_before_room_selection_without_creating_a_stay(): void
    {
        $this->get(route('checkins.create'))->assertOk()->assertSeeInOrder([
            'Nomor identitas', 'Nama tamu', 'Alamat', 'No. HP', 'Jumlah tamu', 'Simpan data tamu',
        ], false)->assertViewHas('guestSaved', false)->assertDontSee('Langkah 1 dari 3');

        $response = $this->post(route('checkins.guest'), $this->guestData());
        $guest = Guest::query()->firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('checkins.create', ['guest' => $guest->id, 'step' => 'rooms']));
        $this->assertDatabaseHas('guests', $this->guestData());
        $this->assertDatabaseCount('stays', 0);
        $this->assertSame(RoomStatus::Tersedia, $this->room('101')->status);
        $this->get(route('guests.index'))->assertSee('Tamu Baru');
        $this->get(route('guests.show', $guest))->assertSee('2 orang')->assertSee('Jalan Merdeka 10, Bandung');
        $this->get($response->headers->get('Location'))->assertOk()->assertSee('Pilih kamar tersedia')
            ->assertViewHas('guestSaved', true)->assertSee('Tambahan layanan')->assertDontSee('mulai 14:00')->assertDontSee('Denda telat');
    }

    public function test_all_guest_fields_are_validated_before_proceeding_and_missing_guest_cannot_skip_first_step(): void
    {
        $this->post(route('checkins.guest'), [])->assertSessionHasErrors([
            'id_type', 'id_number', 'name', 'address', 'phone', 'guest_count',
        ]);
        $this->assertDatabaseCount('guests', 0);
        $this->post(route('checkins.guest'), array_replace($this->guestData(), ['guest_count' => 0, 'phone' => 'abc']))
            ->assertSessionHasErrors(['guest_count', 'phone']);
        $this->get(route('checkins.create', ['step' => 'rooms', 'guest' => 99999]))
            ->assertOk()->assertSee('Data tamu')->assertDontSee('room_ids[]', false);
    }

    public function test_existing_guest_can_be_completed_and_saved_without_duplicate_and_preselected_room_is_kept(): void
    {
        $guest = $this->guest('Tamu Lama');
        $room = $this->room('201');
        $this->getJson(route('guests.search', ['q' => 'Tamu Lama']))->assertJsonFragment(['id' => $guest->id, 'guest_count' => 1]);
        $this->post(route('checkins.guest'), $this->guestData() + ['guest_id' => $guest->id, 'room' => $room->id])
            ->assertRedirect(route('checkins.create', ['guest' => $guest->id, 'step' => 'rooms', 'room' => $room->id]));
        $this->assertDatabaseCount('guests', 1);
        $this->assertSame(2, $guest->refresh()->guest_count);
        $this->getJson(route('guests.search', ['q' => '3273012345678901']))
            ->assertJsonFragment(['id_number' => '3273012345678901', 'address' => 'Jalan Merdeka 10, Bandung', 'guest_count' => 2]);
    }

    public function test_guest_can_be_saved_even_when_no_room_is_available(): void
    {
        Room::query()->update(['status' => RoomStatus::Terisi]);
        $response = $this->post(route('checkins.guest'), $this->guestData());
        $response->assertSessionHasNoErrors();
        $this->get($response->headers->get('Location'))->assertOk()->assertSee('Tidak ada kamar tersedia')->assertSee('tetap tersimpan di Buku Tamu');
        $this->assertDatabaseCount('guests', 1);
    }

    public function test_multiple_rooms_include_services_once_and_full_payment_and_checkout_keep_correct_totals(): void
    {
        $service = Service::query()->where('name', 'Sarapan')->firstOrFail();
        $this->post(route('checkins.store'), [
            'guest_id' => $this->guest()->id, 'room_ids' => [$this->room('201')->id, $this->room('101')->id],
            'nights' => 1, 'services' => [['service_id' => $service->id, 'qty' => 2]],
            'payment_method' => 'tunai', 'payment_amount' => 820000, 'received' => 1000000,
        ])->assertSessionHasNoErrors()->assertSessionHas('success', fn ($message) => str_contains($message, 'Kembalian: Rp 180.000'));

        $this->assertDatabaseCount('stays', 2);
        $this->assertDatabaseCount('stay_services', 1);
        $this->assertSame(820000, (int) Stay::query()->sum('total'));
        $this->assertSame(820000, (int) Stay::query()->sum('down_payment'));
        $this->assertSame(70000, (int) CashTransaction::query()->where('category', 'Layanan')->sum('amount'));

        foreach (Stay::query()->get() as $stay) {
            $this->get(route('stays.invoice', $stay))->assertOk()->assertSee('Sarapan × 2')->assertSee('Rp 820.000')->assertSee('LUNAS');
            $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
        }
        $this->assertSame(820000, (int) CashTransaction::query()->sum('amount'));
        $this->assertSame(70000, (int) CashTransaction::query()->where('category', 'Layanan')->sum('amount'));
    }

    public function test_partial_service_payment_is_not_counted_twice_when_more_services_are_added(): void
    {
        $service = Service::query()->where('name', 'Sarapan')->firstOrFail();
        $this->post(route('checkins.store'), [
            'guest_id' => $this->guest()->id, 'room_id' => $this->room('101')->id, 'nights' => 1,
            'services' => [['service_id' => $service->id, 'qty' => 2]],
            'payment_method' => 'qris', 'payment_amount' => 350000,
        ])->assertSessionHas('success');
        $stay = Stay::query()->firstOrFail();
        $this->assertSame(370000, $stay->total);
        $this->post(route('stay-services.store'), ['stay_id' => $stay->id, 'service_id' => $service->id, 'qty' => 1])->assertSessionHas('success');
        $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->assertSame(405000, (int) CashTransaction::query()->sum('amount'));
        $this->assertSame(105000, (int) CashTransaction::query()->where('category', 'Layanan')->sum('amount'));
    }

    public function test_invalid_service_orders_are_rejected_and_unavailable_room_rolls_back_entire_order(): void
    {
        $service = Service::query()->firstOrFail();
        $data = ['guest_id' => $this->guest()->id, 'room_ids' => [$this->room('101')->id, $this->room('201')->id], 'nights' => 1, 'payment_method' => 'qris'];
        $this->post(route('checkins.store'), $data + ['services' => [['service_id' => $service->id, 'qty' => 0]]])
            ->assertSessionHasErrors('services.0.qty');
        $this->post(route('checkins.store'), $data + ['services' => [
            ['service_id' => $service->id, 'qty' => 1], ['service_id' => $service->id, 'qty' => 2],
        ]])->assertSessionHasErrors('services.0.service_id');
        $service->update(['is_active' => false]);
        $this->post(route('checkins.store'), $data + ['services' => [['service_id' => $service->id, 'qty' => 1]]])
            ->assertSessionHasErrors('services.0.service_id');
        $service->update(['is_active' => true]);
        $this->room('201')->update(['status' => RoomStatus::Terisi]);
        $this->post(route('checkins.store'), $data + ['services' => [['service_id' => $service->id, 'qty' => 1]], 'payment_amount' => 100000])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('stays', 0);
        $this->assertDatabaseCount('stay_services', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('guests', 1);
        $this->assertSame(RoomStatus::Tersedia, $this->room('101')->status);
    }
}
