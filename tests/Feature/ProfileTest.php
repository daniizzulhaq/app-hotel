<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed_for_every_role(): void
    {
        foreach (['admin', 'resepsionis', 'housekeeping'] as $role) {
            $user = User::factory()->{$role}()->create();

            $this->actingAs($user)->get('/profil')->assertOk()->assertSee('Informasi Profil');
        }
    }

    public function test_name_and_phone_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profil', ['name' => 'Nama Baru', 'phone' => '081299998888', 'email' => 'hack@x.com', 'role' => 'admin'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil')
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('081299998888', $user->phone);
        // Email & role tidak boleh diubah lewat profil.
        $this->assertNotSame('hack@x.com', $user->email);
        $this->assertSame('resepsionis', $user->role->value);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profil', ['name' => 'Nama', 'phone' => 'abc'])
            ->assertSessionHasErrors('phone');
    }
}
