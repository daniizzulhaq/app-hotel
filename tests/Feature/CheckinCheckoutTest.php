<?php

namespace Tests\Feature;

use App\Enums\CleaningStatus;
use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Cleaning;
use App\Models\HotelSetting;
use App\Models\Service;
use App\Models\Stay;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class CheckinCheckoutTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->travelTo(now()->setTime(15, 0));
    }

    public function test_guest_book_crud_search_and_json_endpoints(): void
    {
        $this->actingAs($this->resepsionis)->post('/tamu', ['name' => 'Rudi', 'phone' => '081377778888', 'id_type' => 'KTP', 'id_number' => '123'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->resepsionis)->get('/tamu?q=7777')->assertSee('Rudi');
        $this->actingAs($this->resepsionis)->getJson('/tamu/cari?q=Rud')->assertJsonFragment(['name' => 'Rudi']);
        $this->actingAs($this->resepsionis)->postJson('/tamu/cepat', ['name' => ''])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->actingAs($this->resepsionis)->postJson('/tamu/cepat', ['name' => 'Cepat', 'phone' => '0811111111'])->assertCreated();
        $this->actingAs($this->resepsionis)->post('/tamu', ['name' => 'X', 'id_type' => 'KTP'])->assertSessionHasErrors('id_number');
    }

    public function test_walk_in_checkin_service_and_checkout_with_late_fee(): void
    {
        $room = $this->room('201'); // Deluxe 450.000/malam
        $guest = $this->guest();

        $this->actingAs($this->resepsionis)->get('/cekin/baru')->assertOk()->assertSee('Data tamu')->assertDontSee('room_ids[]', false);

        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $room->id, 'guest_id' => $guest->id, 'nights' => 2,
            'payment_amount' => 500000, 'payment_method' => 'tunai', 'received' => 600000,
        ])->assertRedirect()->assertSessionHas('success', fn ($m) => str_contains($m, 'Kembalian: Rp 100.000'));

        $stay = Stay::query()->firstOrFail();
        $this->assertSame(900000, $stay->room_price);
        $this->assertSame(90000, $stay->tax);           // 10%
        $this->assertSame(45000, $stay->service_charge); // 5%
        $this->assertSame(1035000, $stay->total);
        $this->assertSame(RoomStatus::Terisi, $room->refresh()->status);
        $this->assertSame('12:00', $stay->planned_checkout_at->format('H:i'));
        $this->assertDatabaseHas('cash_transactions', ['category' => 'Menginap', 'amount' => 500000, 'type' => 'masuk']);

        // Kamar yang sama tidak bisa dicekin dua kali.
        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $room->id, 'guest_id' => $guest->id, 'nights' => 1, 'payment_method' => 'tunai',
        ])->assertSessionHas('error');
        $this->assertSame(1, Stay::query()->count());

        // Layanan tamu.
        $sarapan = Service::query()->where('name', 'Sarapan')->firstOrFail(); // 35.000
        $this->actingAs($this->resepsionis)->post('/layanan-tamu', ['stay_id' => $stay->id, 'service_id' => $sarapan->id, 'qty' => 2])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('stay_services', ['stay_id' => $stay->id, 'subtotal' => 70000]);

        // Cekout terlambat 1 jam 10 menit → denda 2 jam × 25.000.
        $this->travelTo($stay->planned_checkout_at->copy()->addMinutes(70));
        $this->actingAs($this->resepsionis)->get("/cekout/{$stay->id}")->assertOk()->assertSee('Denda telat 2 jam');

        // base = 900.000 + 70.000 + 50.000 = 1.020.000; pajak 102.000; service 51.000; total 1.173.000; sisa 673.000
        $this->actingAs($this->resepsionis)->post("/cekout/{$stay->id}", ['payment_method' => 'tunai', 'received' => 600000])
            ->assertSessionHas('error');

        $this->actingAs($this->resepsionis)->post("/cekout/{$stay->id}", ['payment_method' => 'qris'])
            ->assertRedirect(route('stays.invoice', $stay));

        $stay->refresh();
        $this->assertSame(StayStatus::Selesai, $stay->status);
        $this->assertSame(50000, $stay->late_fee);
        $this->assertSame(1173000, $stay->total);
        $this->assertSame(RoomStatus::Dibersihkan, $room->refresh()->status);
        $this->assertSame(CleaningStatus::Menunggu, Cleaning::query()->where('stay_id', $stay->id)->firstOrFail()->status);

        // Pelunasan dipecah: Layanan 70.000 + Menginap 603.000.
        $this->assertSame(70000, (int) CashTransaction::query()->where('category', 'Layanan')->sum('amount'));
        $this->assertSame(1103000, (int) CashTransaction::query()->where('category', 'Menginap')->sum('amount'));
        $this->assertSame(1173000, (int) $stay->payments()->sum('amount'));

        // Invoice, PDF, struk cekin.
        $this->actingAs($this->resepsionis)->get("/stay/{$stay->id}/invoice")->assertOk()->assertSee('LUNAS')->assertSee('Rp 1.173.000');
        $this->actingAs($this->resepsionis)->get("/stay/{$stay->id}/invoice/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->resepsionis)->get("/stay/{$stay->id}/bukti-cekin")->assertOk()->assertSee('BUKTI CEKIN');

        // Tidak bisa cekout dua kali.
        $this->actingAs($this->resepsionis)->post("/cekout/{$stay->id}", ['payment_method' => 'tunai'])->assertSessionHas('error');
    }

    public function test_checkin_hides_hotel_hours_and_schedule_follows_checkout_time(): void
    {
        $this->actingAs($this->resepsionis)->get('/cekin/baru')
            ->assertSee('Data tamu')->assertDontSee('mulai 14:00')->assertDontSee('maks. 12:00')->assertDontSee('Cekout paling lambat');

        // Datang pagi jam 09:00 (sebelum jam cekin), 3 malam → cekout 3 hari lagi jam 12:00.
        $this->travelTo(today()->setTime(9, 0));
        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $this->room('101')->id, 'guest_id' => $this->guest()->id, 'nights' => 3, 'payment_method' => 'tunai',
        ]);
        $stay = Stay::query()->firstOrFail();
        $this->assertSame(today()->addDays(3)->setTime(12, 0)->toDateTimeString(), $stay->planned_checkout_at->toDateTimeString());

        $this->actingAs($this->resepsionis)->get("/stay/{$stay->id}/bukti-cekin")
            ->assertSee('Cekout paling lambat')->assertSee('jam 12:00')->assertSee('Rp 25.000/jam');

        // Cekout tetap pukul 12.00 meskipun data pengaturan lama berisi jam lain.
        HotelSetting::query()->update(['checkout_time' => '11:00:00']);
        Once::flush();
        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $this->room('102')->id, 'guest_id' => $this->guest()->id, 'nights' => 1, 'payment_method' => 'tunai',
        ]);
        $this->assertSame('12:00', Stay::query()->latest('id')->first()->planned_checkout_at->format('H:i'));
    }

    public function test_receptionist_can_set_custom_checkin_and_checkout_time(): void
    {
        // Sekarang 15:00. Tamu sebenarnya datang 13:30, sepakat cekout jam 14:00.
        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $this->room('101')->id, 'guest_id' => $this->guest()->id, 'nights' => 2,
            'checkin_time' => '13:30', 'checkout_time' => '14:00', 'payment_method' => 'tunai',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $stay = Stay::query()->firstOrFail();
        $this->assertSame(today()->setTime(13, 30)->toDateTimeString(), $stay->checked_in_at->toDateTimeString());
        $this->assertSame(today()->addDays(2)->setTime(14, 0)->toDateTimeString(), $stay->planned_checkout_at->toDateTimeString());

        // Denda telat dihitung dari jam cekout khusus (14:00), bukan 12:00.
        $this->travelTo($stay->planned_checkout_at->copy()->subMinutes(30));
        $this->actingAs($this->resepsionis)->get("/cekout/{$stay->id}")->assertOk()->assertDontSee('Denda telat');

        // Jam masuk di masa depan ditolak.
        $this->travelTo(today()->setTime(15, 0));
        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $this->room('102')->id, 'guest_id' => $this->guest()->id, 'nights' => 1,
            'checkin_time' => '16:00', 'payment_method' => 'tunai',
        ])->assertSessionHas('error', fn ($m) => str_contains($m, 'Jam masuk'));

        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $this->room('102')->id, 'guest_id' => $this->guest()->id, 'nights' => 1,
            'checkout_time' => '25:00', 'payment_method' => 'tunai',
        ])->assertSessionHasErrors('checkout_time');
    }

    public function test_active_stay_schedule_can_be_changed_and_price_recalculated(): void
    {
        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $this->room('201')->id, 'guest_id' => $this->guest()->id, 'nights' => 1, 'payment_method' => 'tunai',
        ]);
        $stay = Stay::query()->firstOrFail();

        // Late checkout jam 15:00 di hari yang sama: tetap 1 malam.
        $this->actingAs($this->resepsionis)->patch("/stay/{$stay->id}/jadwal", [
            'checkout_date' => today()->addDay()->toDateString(), 'checkout_time' => '15:00',
        ])->assertSessionHas('success');
        $stay->refresh();
        $this->assertSame('15:00', $stay->planned_checkout_at->format('H:i'));
        $this->assertSame(1, $stay->duration);

        // Tambah jadi 3 malam → harga kamar 3 × 450.000.
        $this->actingAs($this->resepsionis)->patch("/stay/{$stay->id}/jadwal", [
            'checkout_date' => today()->addDays(3)->toDateString(), 'checkout_time' => '12:00',
        ]);
        $stay->refresh();
        $this->assertSame(3, $stay->duration);
        $this->assertSame(1350000, $stay->room_price);
        $this->assertSame(1552500, $stay->total);

        // Booking tamu lain datang tgl cekout → late checkout lewat jam cekin (14:00) ditolak.
        Booking::query()->create([
            'code' => 'BK-TEST-0001', 'guest_id' => $this->guest('Tamu Lain')->id, 'room_id' => $stay->room_id,
            'check_in_date' => today()->addDays(3), 'check_out_date' => today()->addDays(4),
            'down_payment' => 0, 'status' => 'pending', 'created_by' => $this->resepsionis->id,
        ]);
        $this->actingAs($this->resepsionis)->patch("/stay/{$stay->id}/jadwal", [
            'checkout_date' => today()->addDays(3)->toDateString(), 'checkout_time' => '16:00',
        ])->assertSessionHas('error', fn ($m) => str_contains($m, 'Tamu Lain'));
        $this->assertSame('12:00', $stay->refresh()->planned_checkout_at->format('H:i'));

        // Jadwal di masa lalu ditolak.
        $this->actingAs($this->resepsionis)->patch("/stay/{$stay->id}/jadwal", [
            'checkout_date' => today()->toDateString(), 'checkout_time' => '10:00',
        ])->assertSessionHasErrors('checkout_time');
    }

    public function test_down_payment_cannot_exceed_total(): void
    {
        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $this->room('101')->id, 'guest_id' => $this->guest()->id, 'nights' => 1,
            'payment_amount' => 9000000, 'payment_method' => 'transfer',
        ])->assertSessionHas('error');

        $this->assertSame(0, Stay::query()->count());
    }

    public function test_service_cannot_be_added_to_finished_stay(): void
    {
        $this->actingAs($this->resepsionis)->post('/cekin', [
            'room_id' => $this->room('101')->id, 'guest_id' => $this->guest()->id, 'nights' => 1, 'payment_method' => 'tunai',
        ]);
        $stay = Stay::query()->firstOrFail();
        $this->actingAs($this->resepsionis)->post("/cekout/{$stay->id}", ['payment_method' => 'tunai']);

        $this->actingAs($this->resepsionis)->post('/layanan-tamu', [
            'stay_id' => $stay->id, 'service_id' => Service::query()->first()->id, 'qty' => 1,
        ])->assertSessionHas('error');
    }

    public function test_operational_pages_render(): void
    {
        $this->seed(DemoSeeder::class);

        foreach (['/cekin', '/cekout', '/layanan-tamu', '/layanan-tamu?stay=1', '/tamu', '/tamu/create', '/tamu/1', '/booking',
            '/booking/create', '/booking/kalender', '/transit', '/transit/baru', '/riwayat', '/riwayat/1', '/cekout/1', '/info'] as $page) {
            $this->actingAs($this->resepsionis)->get($page)->assertOk();
        }
    }
}
