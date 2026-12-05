<?php

namespace Tests\Feature;

use App\Enums\CleaningStatus;
use App\Enums\RoomStatus;
use App\Models\CashTransaction;
use App\Models\Cleaning;
use App\Models\Stay;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class HousekeepingFinanceTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
    }

    public function test_cleaning_flow_and_ownership(): void
    {
        $this->seed(DemoSeeder::class);
        $cleaning = Cleaning::query()->firstOrFail(); // kamar 104
        $other = User::factory()->housekeeping()->create();

        $this->actingAs($this->housekeeping)->get('/housekeeping')->assertOk()->assertSee('104')->assertSee('Mulai Bersihkan');

        $this->travelTo(now()->setTime(9, 0));
        $this->actingAs($this->housekeeping)->patch("/housekeeping/{$cleaning->id}/mulai")->assertSessionHas('success');
        $this->assertSame(CleaningStatus::Proses, $cleaning->refresh()->status);

        // Petugas lain tidak bisa mulai/menyelesaikan.
        $this->actingAs($other)->patch("/housekeeping/{$cleaning->id}/mulai")->assertSessionHas('error');
        $this->actingAs($other)->patch("/housekeeping/{$cleaning->id}/selesai")->assertSessionHas('error');

        $this->travelTo(now()->setTime(9, 25));
        $this->actingAs($this->housekeeping)->patch("/housekeeping/{$cleaning->id}/selesai")->assertSessionHas('success');
        $this->assertSame(CleaningStatus::Selesai, $cleaning->refresh()->status);
        $this->assertSame(RoomStatus::Tersedia, $this->room('104')->status);

        // Kinerja: housekeeping hanya melihat dirinya sendiri.
        $page = $this->actingAs($this->housekeeping)->get('/kinerja?mode=harian&date='.today()->toDateString())->assertOk();
        $this->assertSame([$this->housekeeping->id], $page->viewData('staff')->pluck('id')->all());
        $this->assertSame(['count' => 1, 'avg_minutes' => 25, 'fastest' => 25], $page->viewData('summary')[$this->housekeeping->id]);
        $this->actingAs($this->housekeeping)->get("/kinerja?user={$other->id}")->viewData('detailUser')->is($this->housekeeping);

        // Admin melihat semua petugas.
        $admin = $this->actingAs($this->admin)->get('/kinerja?mode=harian&date='.today()->toDateString());
        $this->assertCount(2, $admin->viewData('staff'));
    }

    public function test_manual_income_expense_cash_balance_and_profit_loss(): void
    {
        $this->seed(DemoSeeder::class);
        $today = today()->toDateString();

        $this->actingAs($this->admin)->post('/keuangan/pengeluaran', [
            'category' => 'Listrik', 'amount' => 300000, 'method' => 'tunai', 'date' => $today, 'description' => 'Token listrik',
        ])->assertRedirect('/keuangan/pengeluaran');
        $this->actingAs($this->admin)->post('/keuangan/pemasukan', [
            'category' => 'Parkir', 'amount' => 20000, 'method' => 'tunai', 'date' => $today,
        ])->assertRedirect('/keuangan/pemasukan');
        $this->actingAs($this->admin)->post('/keuangan/pengeluaran', [
            'category' => 'Gaji', 'amount' => 100, 'method' => 'tunai', 'date' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('date');

        // Transaksi otomatis tidak bisa dihapus.
        $auto = CashTransaction::query()->whereNotNull('source_type')->firstOrFail();
        $this->actingAs($this->admin)->delete("/keuangan/pemasukan/{$auto->id}")->assertForbidden();

        // Saldo tunai = masuk tunai − keluar tunai.
        $expected = (int) CashTransaction::query()->where('method', 'tunai')->where('type', 'masuk')->sum('amount')
            - (int) CashTransaction::query()->where('method', 'tunai')->where('type', 'keluar')->sum('amount');
        $this->assertSame($expected, $this->actingAs($this->admin)->get('/keuangan/uang-tunai')->assertOk()->viewData('balance'));

        // Laba rugi bulan ini.
        $report = $this->actingAs($this->admin)->get('/keuangan/laba-rugi')->assertOk();
        $income = $report->viewData('income');
        $this->assertSame(630000, $income['Transit']);
        $this->assertSame(200000, $income['DP Booking']);
        $this->assertSame(20000, $income['Lain-lain']); // "Parkir" digabung ke Lain-lain
        $this->assertSame(['Listrik' => 300000], $report->viewData('expense'));
        $this->assertSame($report->viewData('totalIncome') - 300000, $report->viewData('profit'));

        $this->actingAs($this->admin)->get('/keuangan/laba-rugi/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get('/keuangan/laba-rugi/excel')->assertOk()->assertDownload();
        $this->actingAs($this->admin)->get('/keuangan/laba-rugi?mode=rentang&from='.$today.'&to='.$today)->assertOk();
    }

    public function test_history_filters_and_exports(): void
    {
        $this->seed(DemoSeeder::class);

        $transit = $this->actingAs($this->resepsionis)->get('/riwayat?type=transit')->assertOk()->viewData('stays');
        $this->assertSame(3, $transit->total());

        $this->actingAs($this->resepsionis)->get('/riwayat?q=Kevin')->assertSee('Kevin Tan')->assertDontSee('Siti Rahma');
        $this->actingAs($this->resepsionis)->get('/riwayat/'.Stay::query()->first()->id)->assertOk();
        $this->actingAs($this->resepsionis)->get('/riwayat/export/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->resepsionis)->get('/riwayat/export/excel')->assertOk()->assertDownload();
    }

    public function test_notifications_respect_warning_setting(): void
    {
        $this->seed(DemoSeeder::class);
        // Transit kamar 102 tersisa ±20 menit: belum masuk batas 15 menit, masuk batas 30 menit.
        $this->actingAs($this->admin)->get('/dashboard')->assertDontSee('Transit Kamar 102');

        \App\Models\HotelSetting::query()->update(['transit_warning_minutes' => 30]);
        \Illuminate\Support\Once::flush(); // HotelSetting::current() di-cache per proses
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('Transit Kamar 102');
    }
}
