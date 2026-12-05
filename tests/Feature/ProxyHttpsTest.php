<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProxyHttpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_assets_use_https_behind_tunnel_like_ngrok(): void
    {
        $this->get('http://contoh.ngrok-free.app/login', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'contoh.ngrok-free.app',
            'X-Forwarded-Port' => '443',
        ])->assertOk()
            ->assertSee('https://contoh.ngrok-free.app/build/assets/', false)
            ->assertDontSee('http://contoh.ngrok-free.app/build/', false);
    }

    public function test_force_https_option(): void
    {
        config(['app.force_https' => true]);
        (new \App\Providers\AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', url('/login'));
    }
}
