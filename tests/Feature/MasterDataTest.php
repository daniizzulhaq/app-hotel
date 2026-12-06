<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\HotelSetting;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
    }

    public function test_master_pages_render_for_admin_only(): void
    {
        $pages = ['/master/hotel', '/master/karyawan', '/master/karyawan/create', '/master/tipe-kamar', '/master/tipe-kamar/create',
            '/master/tipe-kamar/1', '/master/kamar', '/master/kamar/create', '/master/layanan', '/master/layanan/create',
            '/pengaturan', '/status-aplikasi', '/keuangan/pemasukan', '/keuangan/pengeluaran', '/keuangan/uang-tunai', '/keuangan/laba-rugi'];

        foreach ($pages as $page) {
            $this->actingAs($this->admin)->get($page)->assertOk();
            $this->actingAs($this->resepsionis)->get($page)->assertForbidden();
            $this->actingAs($this->housekeeping)->get($page)->assertForbidden();
        }
    }

    public function test_hotel_profile_and_logo_can_be_updated(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->put('/master/hotel', [
            'name' => 'Hotel Baru',
            'address' => 'Jl. Baru',
            'phone' => '0221',
            'logo' => UploadedFile::fake()->image('logo.png', 100, 100),
        ])->assertRedirect('/master/hotel')->assertSessionHas('success');

        $this->assertDatabaseHas('hotel_settings', ['name' => 'Hotel Baru']);
        Storage::disk('public')->assertExists(HotelSetting::query()->first()->logo);
    }

    public function test_admin_manages_users(): void
    {
        $this->actingAs($this->admin)->post('/master/karyawan', [
            'name' => 'Karyawan Baru', 'email' => 'baru@hotel.test', 'phone' => '081211112222',
            'role' => 'housekeeping', 'is_active' => '1', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/master/karyawan');

        $user = User::query()->where('email', 'baru@hotel.test')->firstOrFail();
        $this->assertSame('housekeeping', $user->role->value);

        $this->actingAs($this->admin)->patch("/master/karyawan/{$user->id}/status")->assertSessionHas('success');
        $this->assertFalse($user->refresh()->is_active);

        $this->actingAs($this->admin)->put("/master/karyawan/{$user->id}/password", [
            'password' => 'passbaru123', 'password_confirmation' => 'passbaru123',
        ])->assertSessionHas('success');
        $this->assertTrue(Hash::check('passbaru123', $user->refresh()->password));

        // Admin tidak bisa menonaktifkan diri sendiri.
        $this->actingAs($this->admin)->patch("/master/karyawan/{$this->admin->id}/status")->assertSessionHas('error');
        $this->assertTrue($this->admin->refresh()->is_active);

        $this->actingAs($this->admin)->delete("/master/karyawan/{$user->id}")->assertSessionHas('success');
        $this->assertModelMissing($user);
    }

    public function test_room_type_and_packages_crud_and_delete_protection(): void
    {
        $this->actingAs($this->admin)->post('/master/tipe-kamar', [
            'name' => 'Family', 'price_per_night' => 600000, 'transit_price_per_hour' => 90000,
            'extra_hour_price' => 80000, 'capacity' => 4,
        ])->assertSessionHasNoErrors();

        $type = RoomType::query()->where('name', 'Family')->firstOrFail();

        $this->actingAs($this->admin)->post("/master/tipe-kamar/{$type->id}/paket", [
            'name' => '4 Jam', 'hours' => 4, 'price' => 300000, 'is_active' => '1',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('transit_packages', ['room_type_id' => $type->id, 'hours' => 4]);

        // Tipe yang masih dipakai kamar tidak boleh dihapus.
        $standard = RoomType::query()->where('name', 'Standard')->firstOrFail();
        $this->actingAs($this->admin)->delete("/master/tipe-kamar/{$standard->id}")->assertSessionHas('error');
        $this->assertModelExists($standard);

        $this->actingAs($this->admin)->delete("/master/tipe-kamar/{$type->id}")->assertSessionHas('success');
        $this->assertModelMissing($type);
    }

    public function test_room_crud_filter_maintenance_and_delete_protection(): void
    {
        $type = RoomType::query()->first();

        $this->actingAs($this->admin)->post('/master/kamar', ['number' => '401', 'room_type_id' => $type->id, 'floor' => 4])
            ->assertRedirect('/master/kamar');
        $this->actingAs($this->admin)->post('/master/kamar', ['number' => '401', 'room_type_id' => $type->id, 'floor' => 4])
            ->assertSessionHasErrors('number');

        $this->actingAs($this->admin)->get('/master/kamar?floor=4')->assertSee('401')->assertDontSee('>101<', false);

        $room = Room::query()->where('number', '401')->firstOrFail();
        $this->actingAs($this->admin)->patch("/master/kamar/{$room->id}/perbaikan")->assertSessionHas('success');
        $this->assertSame(RoomStatus::Perbaikan, $room->refresh()->status);
        $this->actingAs($this->admin)->patch("/master/kamar/{$room->id}/perbaikan");
        $this->assertSame(RoomStatus::Tersedia, $room->refresh()->status);

        $occupied = $this->room('101');
        $occupied->update(['status' => RoomStatus::Terisi]);
        $this->actingAs($this->admin)->delete("/master/kamar/{$occupied->id}")->assertSessionHas('error');
        $this->assertModelExists($occupied);

        $this->actingAs($this->admin)->delete("/master/kamar/{$room->id}")->assertSessionHas('success');
        $this->assertModelMissing($room);
    }

    public function test_service_crud_and_toggle(): void
    {
        $this->actingAs($this->admin)->post('/master/layanan', ['name' => 'Pijat', 'price' => 120000, 'is_active' => '1'])
            ->assertRedirect('/master/layanan');

        $service = Service::query()->where('name', 'Pijat')->firstOrFail();
        $this->actingAs($this->admin)->patch("/master/layanan/{$service->id}/status");
        $this->assertFalse($service->refresh()->is_active);

        $this->actingAs($this->admin)->get('/master/layanan?q=Pijat')->assertSee('Pijat')->assertDontSee('Sarapan');
    }

    public function test_settings_can_be_updated(): void
    {
        $this->actingAs($this->admin)->put('/pengaturan', [
            'checkin_time' => '13:00', 'checkout_time' => '12:00', 'late_fee_per_hour' => 50000,
            'tax_percent' => 11, 'service_percent' => 0, 'transit_warning_minutes' => 20, 'receipt_footer' => 'Terima kasih',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('hotel_settings', ['late_fee_per_hour' => 50000, 'transit_warning_minutes' => 20]);
    }
}
