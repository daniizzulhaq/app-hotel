<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use App\Support\TransactionCode;
use App\Models\Stay;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_required_master_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('room_types', 3);
        $this->assertDatabaseCount('rooms', 10);
        $this->assertDatabaseCount('services', 5);
        $this->assertDatabaseCount('transit_packages', 9);
        $this->assertDatabaseCount('hotel_settings', 1);
    }

    public function test_home_menu_grid_matches_mobile_design(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@hotel.test')->first();

        $grid = $this->actingAs($admin)->get('/dashboard')->assertOk()->viewData('mobileMenu');

        $this->assertSame([
            'Kelola' => ['Hotel', 'Karyawan', 'Tipe', 'Kamar', 'Layanan', 'Transit', 'Buku Tamu', 'Booking', 'Cekin', 'Cekout', 'Riwayat', 'Kinerja'],
            'Keuangan' => ['Uang Tunai', 'Pemasukan', 'Pengeluaran', 'Laba Rugi'],
            'Lanjutan' => ['Pengaturan', 'Info', 'Status'],
        ], collect($grid)->mapWithKeys(fn ($g) => [$g['label'] => array_column($g['items'], 'label')])->all());

        // Semua menu sudah punya halaman (tidak ada yang "Segera") dan bisa dibuka admin.
        foreach (collect($grid)->pluck('items')->flatten(1) as $item) {
            $this->assertTrue($item['available'], $item['label']);
            $this->actingAs($admin)->get($item['url'])->assertOk();
        }

        // Resepsionis hanya melihat menu operasional.
        $resepsionis = User::query()->where('email', 'resepsionis@hotel.test')->first();
        $grid = $this->actingAs($resepsionis)->get('/dashboard')->viewData('mobileMenu');
        $this->assertSame(
            ['Layanan', 'Transit', 'Buku Tamu', 'Booking', 'Cekin', 'Cekout', 'Riwayat', 'Info'],
            collect($grid)->pluck('items')->flatten(1)->pluck('label')->all(),
        );
    }

    public function test_dashboard_shows_greeting_stats_and_room_grid(): void
    {
        $this->seed([DatabaseSeeder::class, DemoSeeder::class]);
        $user = User::query()->where('email', 'resepsionis@hotel.test')->first();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Halo..')
            ->assertSee('Rina Resepsionis')
            ->assertSeeInOrder(['Cekin', 'Cekout', 'Terisi', 'Tersedia', 'Dibersihkan'])
            ->assertSee('Pendapatan Hari Ini')
            ->assertSee('Hotel Nusantara')
            ->assertSee('101')
            ->assertSee('302');

        $stats = $response->viewData('stats');
        $this->assertSame(3, $stats['transit_active']);
        $this->assertSame(5, $stats['rooms']['terisi']);
        $this->assertSame(1, $stats['rooms']['dibersihkan']);
        $this->assertSame(1, $stats['rooms']['dipesan']);
        $this->assertSame(1, $stats['rooms']['perbaikan']);
        $this->assertSame(2, $stats['rooms']['tersedia']);
        $this->assertSame(1, $stats['checkout_due']);
        $this->assertSame(1, $stats['bookings_arriving']);
    }

    public function test_notifications_list_checkout_arrival_and_transit(): void
    {
        $this->seed([DatabaseSeeder::class, DemoSeeder::class]);
        $user = User::query()->where('email', 'admin@hotel.test')->first();

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Cekout Kamar 201')
            ->assertSee('Booking datang — Kamar 203')
            ->assertSee('Transit Kamar 202')
            ->assertSee('lewat');
    }

    public function test_room_detail_page_shows_active_stay(): void
    {
        $this->seed([DatabaseSeeder::class, DemoSeeder::class]);
        $user = User::query()->where('email', 'admin@hotel.test')->first();
        $room = Room::query()->where('number', '102')->first();

        $this->actingAs($user)->get(route('board.show', $room))
            ->assertOk()
            ->assertSee('Siti Rahma')
            ->assertSee('Transit')
            ->assertSee('Rp 120.000');
    }

    public function test_room_board_can_filter_by_status(): void
    {
        $this->seed([DatabaseSeeder::class, DemoSeeder::class]);
        $user = User::query()->where('email', 'admin@hotel.test')->first();

        $floors = $this->actingAs($user)->get('/status-kamar?status=perbaikan')->assertOk()->viewData('floors');

        $this->assertSame(['302'], $floors->flatten()->pluck('number')->all());
    }

    public function test_transaction_code_is_sequential_per_day(): void
    {
        $this->seed([DatabaseSeeder::class, DemoSeeder::class]);

        $code = DB::transaction(fn () => TransactionCode::next(TransactionCode::STAY, Stay::class));

        $this->assertSame('ST-'.now()->format('Ymd').'-0006', $code);
    }

    public function test_rupiah_and_date_helpers(): void
    {
        $this->assertSame('Rp 150.000', rupiah(150000));
        $this->assertSame('Rp 0', rupiah(null));
        $this->assertSame('17 Agustus 2026', tanggal('2026-08-17'));
    }
}
