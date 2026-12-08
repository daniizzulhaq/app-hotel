<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    public function test_login_and_authenticated_layout_include_installable_app_metadata(): void
    {
        $this->seedHotel();
        $this->get(route('login'))->assertOk()
            ->assertSee(asset('manifest.webmanifest'))->assertSee(asset('js/pwa.js'))
            ->assertSee('data-pwa-install', false)->assertSee('Pasang aplikasi');
        $this->actingAs($this->resepsionis)->get(route('dashboard'))->assertOk()
            ->assertSee(asset('manifest.webmanifest'))->assertSee(asset('js/pwa.js'))
            ->assertSee('data-pwa-install', false);
    }

    public function test_manifest_and_icons_support_standalone_installation_without_a_database_request(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('./', $manifest['start_url']);
        $this->assertSame('./', $manifest['scope']);
        $this->assertFalse($manifest['prefer_related_applications']);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height, $type] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], $width.'x'.$height);
            $this->assertSame(IMAGETYPE_PNG, $type);
        }
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('pwa/offline.html'));
        $this->assertFileExists(public_path('pwa/apple-touch-icon.png'));
    }
}
