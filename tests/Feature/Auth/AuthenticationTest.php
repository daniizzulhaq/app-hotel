<?php

namespace Tests\Feature\Auth;

use App\Models\HotelSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke akun Anda');
    }

    public function test_root_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_legacy_hotel_identity_is_updated_on_login_without_changing_rates(): void
    {
        $hotel = HotelSetting::query()->create([
            'name' => 'Hotel Nusantara',
            'address' => 'Jl. Merdeka No. 10, Bandung',
            'phone' => '022-1234567',
            'late_fee_per_hour' => 35000,
        ]);

        $migration = require database_path('migrations/2026_12_07_000002_update_borneo_hotel_identity.php');
        $migration->up();

        $this->get('/login')->assertOk()->assertSee('Borneo Hotel')->assertDontSee('Hotel Nusantara');
        $hotel->refresh();
        $this->assertSame('Jl. Syehk rukunuddin kp.mudik, Barus', $hotel->address);
        $this->assertSame('082172604288', $hotel->phone);
        $this->assertSame(35000, $hotel->late_fee_per_hour);
    }

    public function test_admin_is_redirected_to_dashboard_after_login(): void
    {
        $user = User::factory()->admin()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_resepsionis_is_redirected_to_dashboard_after_login(): void
    {
        $user = User::factory()->resepsionis()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_housekeeping_is_redirected_to_housekeeping_page_after_login(): void
    {
        $user = User::factory()->housekeeping()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('housekeeping.index', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
    }

    public function test_inactive_user_can_not_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun Anda tidak aktif. Hubungi admin.']);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
