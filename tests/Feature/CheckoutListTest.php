<?php

namespace Tests\Feature;

use App\Models\Stay;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class CheckoutListTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(15, 0));
        $this->seedHotel();
        $this->seed(DemoSeeder::class);
        $this->actingAs($this->resepsionis);
    }

    public function test_list_and_checkout_details_show_due_overnight_and_transit_guests(): void
    {
        $response = $this->get(route('checkouts.index'))->assertOk()->assertSee('2 tamu menunggu cekout');
        $this->assertSame(2, $response->viewData('stays')->total());
        foreach (Stay::query()->awaitingCheckout()->with('guest')->get() as $stay) {
            $response->assertSee($stay->guest->name)->assertSee(route('checkouts.show', $stay));
            $this->get(route('checkouts.show', $stay))->assertOk()
                ->assertSee($stay->guest->name)->assertSee('Proses Cekout');
        }
    }

    public function test_out_of_range_page_returns_to_the_existing_guests_and_preserves_filters(): void
    {
        $this->get(route('checkouts.index', ['page' => 99]))
            ->assertRedirect(route('checkouts.index', ['page' => 1]));

        $this->followingRedirects()->get(route('checkouts.index', ['page' => 2, 'type' => 'menginap', 'q' => 'Andi']))
            ->assertOk()->assertSee('Andi Pratama')->assertSee('1 tamu menunggu cekout sesuai filter');
    }

    public function test_empty_search_explains_filters_and_provides_a_link_to_all_active_guests(): void
    {
        $this->get(route('checkouts.index', ['q' => 'tidak-cocok']))->assertOk()
            ->assertSee('Tamu tidak ditemukan')->assertSee('Tampilkan semua tamu menunggu cekout')
            ->assertDontSee('Belum ada tamu menunggu cekout');

        $this->get(route('checkouts.index'))->assertOk()->assertSee('2 tamu menunggu cekout');
    }

    public function test_completed_stays_are_removed_from_the_list_and_can_still_open_their_invoice(): void
    {
        $stay = Stay::query()->awaitingCheckout()->firstOrFail();
        $this->post(route('checkouts.store', $stay), ['payment_method' => 'qris'])->assertSessionHas('success');
        $this->get(route('checkouts.index'))->assertOk()->assertSee('1 tamu menunggu cekout')
            ->assertDontSee(route('checkouts.show', $stay));
        $this->get(route('checkouts.show', $stay))->assertRedirect(route('stays.invoice', $stay));
    }
}
