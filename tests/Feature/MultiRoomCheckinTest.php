<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Models\Stay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class MultiRoomCheckinTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(15, 0));
        $this->actingAs($this->resepsionis);
    }

    public function test_full_day_groups_rooms_payment_receipt_and_pdf_and_allows_separate_checkout(): void
    {
        $guest = $this->guest();
        $this->post('/cekin', [
            'room_ids' => [$this->room('101')->id, $this->room('201')->id],
            'guest_id' => $guest->id, 'nights' => 2,
            'payment_amount' => 700000, 'payment_method' => 'tunai', 'received' => 800000,
        ])->assertSessionHasNoErrors()->assertSessionHas('success', fn ($message) => str_contains($message, 'Kembalian: Rp 100.000'));

        $stays = Stay::query()->with('room')->orderBy('id')->get();
        $this->assertCount(2, $stays);
        $this->assertNotNull($stays[0]->invoice_group);
        $this->assertSame($stays[0]->invoice_group, $stays[1]->invoice_group);
        $this->assertSame(700000, (int) Payment::query()->sum('amount'));
        $this->assertSame(700000, (int) CashTransaction::query()->sum('amount'));
        $this->assertSame((int) $stays->sum('down_payment'), 700000);
        foreach ($stays as $stay) {
            $this->assertSame(RoomStatus::Terisi, $stay->room->status);
            $this->get(route('stays.invoice', $stay))->assertOk()->assertSee('2 KAMAR')->assertSee('Kamar 101')->assertSee('Kamar 201')->assertSee(rupiah($stays->sum('total')));
        }
        $this->get(route('stays.receipt', $stays[0]))->assertOk()->assertSee('BUKTI CEKIN')->assertSee('2 KAMAR');
        $this->get(route('stays.invoice.pdf', $stays[1]))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/tamu/'.$guest->id)->assertOk()->assertSee('Invoice gabungan');

        $this->post(route('checkouts.store', $stays[0]), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->assertSame(StayStatus::Selesai, $stays[0]->refresh()->status);
        $this->assertSame(StayStatus::Aktif, $stays[1]->refresh()->status);
        $this->get(route('stays.invoice', $stays[1]))->assertOk()->assertSee(rupiah(Payment::query()->sum('amount')));
        $this->post(route('checkouts.store', $stays[1]), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->get(route('stays.invoice', $stays[1]))->assertOk()->assertSee('LUNAS');
    }

    public function test_unavailable_room_rolls_back_all_rooms_and_payments(): void
    {
        $free = $this->room('101');
        $occupied = $this->room('201');
        $occupied->update(['status' => RoomStatus::Terisi]);
        $this->post('/cekin', [
            'room_ids' => [$free->id, $occupied->id], 'guest_id' => $this->guest()->id,
            'nights' => 1, 'payment_amount' => 100000, 'payment_method' => 'qris',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('stays', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('cash_transactions', 0);
        $this->assertSame(RoomStatus::Tersedia, $free->refresh()->status);
    }

    public function test_duplicate_rooms_and_excess_payment_are_rejected(): void
    {
        $id = $this->room('101')->id;
        $data = ['guest_id' => $this->guest()->id, 'nights' => 1, 'payment_method' => 'qris'];
        $this->post('/cekin', $data + ['room_ids' => [$id, $id]])->assertSessionHasErrors('room_ids.0');
        $this->post('/cekin', $data + ['room_ids' => [$id, $this->room('201')->id], 'payment_amount' => 99999999])->assertSessionHas('error');
        $this->assertDatabaseCount('stays', 0);
    }

    public function test_transit_accepts_different_packages_per_room_and_one_cash_total(): void
    {
        $a = $this->room('101');
        $b = $this->room('201');
        $pa = $a->roomType->transitPackages->firstWhere('hours', 3);
        $pb = $b->roomType->transitPackages->firstWhere('hours', 3);
        $total = $pa->price + $pb->price;
        $this->post('/transit', [
            'room_ids' => [$a->id, $b->id], 'guest_id' => $this->guest()->id,
            'mode' => 'paket', 'packages' => [$a->id => $pa->id, $b->id => $pb->id],
            'payment_method' => 'tunai', 'received' => $total + 50000,
        ])->assertSessionHasNoErrors()->assertSessionHas('success', fn ($message) => str_contains($message, 'Kembalian: Rp 50.000'));
        $stays = Stay::query()->get();
        $this->assertCount(2, $stays);
        $this->assertSame($stays[0]->invoice_group, $stays[1]->invoice_group);
        $this->assertSame($total, (int) Payment::query()->sum('amount'));
        $this->assertSame($total, (int) CashTransaction::query()->where('category', 'Transit')->sum('amount'));
        $this->get(route('stays.invoice', $stays[1]))->assertOk()->assertSee('LUNAS')->assertSee(rupiah($total));
    }

    public function test_wrong_transit_package_and_missing_package_leave_all_rooms_free(): void
    {
        $a = $this->room('101');
        $b = $this->room('201');
        $wrong = $a->roomType->transitPackages->first()->id;
        $data = ['room_ids' => [$a->id, $b->id], 'guest_id' => $this->guest()->id, 'mode' => 'paket', 'payment_method' => 'qris'];
        $this->post('/transit', $data + ['packages' => [$a->id => $wrong, $b->id => $wrong]])->assertSessionHas('error');
        $this->post('/transit', $data + ['packages' => [$a->id => $wrong]])->assertSessionHas('error');
        $this->assertDatabaseCount('stays', 0);
        $this->assertSame(RoomStatus::Tersedia, $a->refresh()->status);
        $this->assertSame(RoomStatus::Tersedia, $b->refresh()->status);
    }

    public function test_manual_transit_total_uses_each_room_rate(): void
    {
        $a = $this->room('101');
        $b = $this->room('201');
        $this->post('/transit', [
            'room_ids' => [$a->id, $b->id], 'guest_id' => $this->guest()->id,
            'mode' => 'manual', 'hours' => 4, 'payment_method' => 'qris',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(4 * ($a->roomType->transit_price_per_hour + $b->roomType->transit_price_per_hour), (int) Payment::query()->sum('amount'));
    }

    public function test_checkin_list_links_and_filters_show_only_active_matching_stays(): void
    {
        $guest = $this->guest('Pak Amir');
        $this->post('/cekin', ['room_id' => $this->room('101')->id, 'guest_id' => $guest->id, 'nights' => 1, 'payment_method' => 'qris']);
        $this->get('/cekin')->assertOk()->assertSee('Pak Amir')->assertSee('Full Day')->assertSee('Transit')->assertSee(route('checkins.create'));
        $this->get('/cekin?q=Amir')->assertOk()->assertSee('Pak Amir');
        $this->get('/cekin?date='.today()->subDay()->toDateString())->assertOk()->assertDontSee('Pak Amir');
        $this->get('/cekin?q=NoMatch')->assertOk()->assertDontSee('Pak Amir');
        $this->get('/cekin/baru?guest='.$guest->id)->assertOk()->assertSee('Pak Amir')->assertDontSee('room_ids[]', false);
        $this->get('/cekin/baru?guest='.$guest->id.'&step=rooms')->assertOk()->assertViewHas('guestSaved', true)->assertSee('Pilih kamar tersedia');
        $this->get('/transit/baru')->assertOk()->assertSee('room_ids[]', false);
        $this->post('/cekout/'.Stay::query()->first()->id, ['payment_method' => 'qris']);
        $this->get('/cekin')->assertOk()->assertDontSee('Pak Amir');
    }

    public function test_separate_visits_for_the_same_guest_keep_separate_invoices(): void
    {
        $guest = $this->guest();
        foreach ([['101', '102'], ['201', '202']] as $numbers) {
            $this->post('/cekin', [
                'room_ids' => array_map(fn ($number) => $this->room($number)->id, $numbers),
                'guest_id' => $guest->id, 'nights' => 1, 'payment_method' => 'qris',
            ])->assertSessionHas('success');
        }
        $stays = Stay::query()->orderBy('id')->get();
        $this->assertCount(4, $stays);
        $this->assertNotSame($stays[0]->invoice_group, $stays[2]->invoice_group);
        $response = $this->get(route('stays.invoice', $stays[0]))->assertOk();
        $this->assertEqualsCanonicalizing([$stays[0]->id, $stays[1]->id], $response->viewData('entries')->pluck('stay.id')->all());
    }
}
