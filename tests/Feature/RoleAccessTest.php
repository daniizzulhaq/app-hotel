<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/housekeeping')->assertRedirect('/login');
    }

    public function test_housekeeping_can_not_open_dashboard_or_room_board(): void
    {
        $user = User::factory()->housekeeping()->create();

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/status-kamar')->assertForbidden();
        $this->actingAs($user)->get('/housekeeping')->assertOk();
    }

    public function test_resepsionis_can_not_open_housekeeping_page(): void
    {
        $user = User::factory()->resepsionis()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/housekeeping')->assertForbidden();
    }

    public function test_admin_can_open_everything(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/status-kamar')->assertOk();
        $this->actingAs($user)->get('/housekeeping')->assertOk();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_logged_in_user_visiting_login_goes_to_home(): void
    {
        $user = User::factory()->housekeeping()->create();

        $this->actingAs($user)->get('/login')->assertRedirect(route('housekeeping.index'));
    }
}
