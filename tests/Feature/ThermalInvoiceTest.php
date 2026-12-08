<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Stay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class ThermalInvoiceTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
        $this->actingAs($this->resepsionis);
    }

    private function thermalPdfHeight(Stay $stay, string $route = 'stays.invoice.pdf'): float
    {
        $response = $this->get(route($route, $stay))->assertOk()->assertHeader('content-type', 'application/pdf');
        preg_match_all('/\/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)\s*\]/', $response->getContent(), $pages, PREG_SET_ORDER);
        $this->assertNotEmpty($pages);
        foreach ($pages as $page) {
            $this->assertEqualsWithDelta(58 / 25.4 * 72, (float) $page[1], 0.01);
        }
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $response->getContent()), 'Invoice biasa harus berupa satu lembar struk yang panjangnya mengikuti isi.');
        $this->assertLessThan(14400, (float) $pages[0][2], 'PDF harus dipotong sesuai isi, bukan menyisakan kertas kosong yang panjang.');

        return (float) $pages[0][2];
    }

    public function test_single_room_invoice_and_receipt_use_58_mm_and_pdf_is_trimmed_to_content(): void
    {
        $this->post(route('checkins.store'), [
            'guest_id' => $this->guest()->id, 'room_id' => $this->room('101')->id, 'nights' => 1,
            'paid_in_full' => true, 'payment_method' => 'qris', 'discount_value' => 5000,
        ])->assertSessionHas('success');
        $stay = Stay::query()->firstOrFail();

        foreach (['stays.invoice', 'stays.receipt'] as $route) {
            $this->get(route($route, $stay))->assertOk()->assertSee('Cetak 58 mm')->assertSee('width: 58mm', false)
                ->assertSee(asset('js/thermal-print.js'))->assertSee('PDF 58 mm (aplikasi cetak)')
                ->assertDontSee('RawBT')->assertDontSee('dialog cetak')->assertDontSee('id="print-method"', false)
                ->assertSee('data-pdf-url="'.route($route.'.pdf', $stay).'"', false)->assertSee('Pilih aplikasi cetak')
                ->assertSee('margin: 0;', false)->assertSee('LUNAS')->assertSee('Diskon');
        }
        $this->assertGreaterThan(100, $this->thermalPdfHeight($stay));
        $this->assertGreaterThan(100, $this->thermalPdfHeight($stay, 'stays.receipt.pdf'));
    }

    public function test_group_invoice_keeps_all_room_charges_and_long_labels_on_58_mm_paper(): void
    {
        $service = Service::query()->create(['name' => str_repeat('Extra Bed ', 10), 'price' => 123456789, 'is_active' => true]);
        $this->post(route('checkins.store'), [
            'guest_id' => $this->guest(str_repeat('Nama Tamu ', 10))->id,
            'room_ids' => [$this->room('101')->id, $this->room('201')->id], 'nights' => 2,
            'services' => [['service_id' => $service->id, 'qty' => 1]], 'checkout_time' => '13:30',
            'discount_type' => 'persen', 'discount_value' => 10, 'paid_in_full' => true, 'payment_method' => 'transfer',
        ])->assertSessionHas('success');
        $stay = Stay::query()->firstOrFail();
        $this->get(route('stays.invoice', $stay))->assertOk()->assertSee('Cetak 58 mm')->assertSee('2 KAMAR')
            ->assertSee('Kamar 101')->assertSee('Kamar 201')->assertSee('Perpanjangan cekout 2 jam')->assertSee('Diskon')
            ->assertSee(rupiah(Stay::query()->sum('total')));
        $this->assertGreaterThan(500, $this->thermalPdfHeight($stay));
        $this->get(route('stays.receipt', $stay))->assertOk()
            ->assertSee('data-pdf-url="'.route('stays.receipt.pdf', $stay).'"', false);
        $this->assertGreaterThan(500, $this->thermalPdfHeight($stay, 'stays.receipt.pdf'));
    }

    public function test_transit_invoice_uses_the_same_58_mm_paper(): void
    {
        $this->post(route('transits.store'), [
            'guest_id' => $this->guest()->id, 'room_id' => $this->room('102')->id,
            'mode' => 'manual', 'hours' => 3, 'payment_method' => 'tunai',
        ])->assertSessionHas('success');
        $stay = Stay::query()->firstOrFail();
        $this->get(route('stays.invoice', $stay))->assertOk()->assertSee('STRUK TRANSIT')->assertSee('Cetak 58 mm');
        $this->assertGreaterThan(100, $this->thermalPdfHeight($stay));
        $this->assertGreaterThan(100, $this->thermalPdfHeight($stay, 'stays.receipt.pdf'));
    }

    public function test_receipt_pdf_requires_receptionist_or_admin_and_does_not_record_another_payment(): void
    {
        $this->post(route('checkins.store'), [
            'guest_id' => $this->guest()->id, 'room_id' => $this->room('101')->id, 'nights' => 1,
            'paid_in_full' => true, 'payment_method' => 'tunai',
        ])->assertSessionHas('success');
        $stay = Stay::query()->firstOrFail();

        auth()->logout();
        $this->get(route('stays.receipt.pdf', $stay))->assertRedirect('/login');
        $this->actingAs($this->housekeeping)->get(route('stays.receipt.pdf', $stay))->assertForbidden();
        $this->actingAs($this->admin)->get(route('stays.receipt.pdf', 999999))->assertNotFound();
        $this->get(route('stays.receipt.pdf', $stay))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertDatabaseCount('payments', 1);
    }
}
