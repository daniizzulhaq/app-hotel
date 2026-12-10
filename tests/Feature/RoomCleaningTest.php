<?php

namespace Tests\Feature;

use App\Enums\CleaningStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Services\CleaningService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsHotel;
use Tests\TestCase;

class RoomCleaningTest extends TestCase
{
    use RefreshDatabase, SeedsHotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedHotel();
    }

    public function test_admin_and_receptionist_can_return_clean_rooms_to_available(): void
    {
        foreach (['101' => $this->admin, '102' => $this->resepsionis] as $number => $user) {
            $room = $this->room((string) $number);
            $room->update(['status' => RoomStatus::Dibersihkan]);
            $cleaning = $room->cleanings()->create(['status' => CleaningStatus::Menunggu]);

            $this->actingAs($user)->get(route('board.index', ['status' => 'dibersihkan']))
                ->assertOk()->assertSee('Sudah dibersihkan');
            $this->get(route('board.show', $room))->assertOk()->assertSee('Sudah dibersihkan');
            $this->patch(route('board.clean', $room))
                ->assertRedirect(route('board.index', ['status' => 'dibersihkan']))
                ->assertSessionHas('success');

            $this->assertSame(RoomStatus::Tersedia, $room->refresh()->status);
            $this->assertSame(CleaningStatus::Selesai, $cleaning->refresh()->status);
            $this->assertSame($user->id, $cleaning->user_id);
            $this->assertNotNull($cleaning->finished_at);
            $this->assertSame(0, $room->cleanings()->whereNull('finished_at')->count());
            $this->get(route('board.show', $room))->assertDontSee('Sudah dibersihkan');
        }
    }

    public function test_finishing_from_board_preserves_housekeeping_assignment_and_start_time(): void
    {
        $room = $this->room('101');
        $room->update(['status' => RoomStatus::Dibersihkan]);
        $cleaning = $room->cleanings()->create(['status' => CleaningStatus::Menunggu]);
        app(CleaningService::class)->start($cleaning, $this->housekeeping);
        $startedAt = $cleaning->refresh()->started_at->toDateTimeString();
        $this->travel(25)->minutes();

        $this->actingAs($this->resepsionis)->patch(route('board.clean', $room))->assertSessionHas('success');

        $this->assertSame($this->housekeeping->id, $cleaning->refresh()->user_id);
        $this->assertSame($startedAt, $cleaning->started_at->toDateTimeString());
        $this->assertSame(CleaningStatus::Selesai, $cleaning->status);
        $this->assertSame(RoomStatus::Tersedia, $room->refresh()->status);
        $this->actingAs($this->housekeeping)->get('/housekeeping')->assertSee('Semua kamar sudah bersih');
    }

    public function test_cleaning_multiple_rooms_keeps_the_remaining_rooms_in_the_cleaning_list(): void
    {
        $firstRoom = $this->room('101');
        $secondRoom = $this->room('102');
        $firstRoom->update(['status' => RoomStatus::Dibersihkan]);
        $secondRoom->update(['status' => RoomStatus::Dibersihkan]);
        $cleaningList = route('board.index', ['status' => 'dibersihkan']);

        $this->actingAs($this->resepsionis)->from($cleaningList)
            ->patch(route('board.clean', $firstRoom))
            ->assertRedirect($cleaningList);

        $this->get($cleaningList)
            ->assertOk()
            ->assertDontSee(route('board.clean', $firstRoom), false)
            ->assertSee(route('board.clean', $secondRoom), false);

        $this->from($cleaningList)->patch(route('board.clean', $secondRoom))
            ->assertRedirect($cleaningList);

        $this->get($cleaningList)->assertOk()->assertDontSee('Sudah dibersihkan');
        $this->assertSame(RoomStatus::Tersedia, $firstRoom->refresh()->status);
        $this->assertSame(RoomStatus::Tersedia, $secondRoom->refresh()->status);
    }

    public function test_dirty_room_without_queue_gets_a_completed_cleaning_record_and_cannot_be_finished_twice(): void
    {
        $room = $this->room('101');
        $room->update(['status' => RoomStatus::Dibersihkan]);

        $this->actingAs($this->admin)->patch(route('board.clean', $room))->assertSessionHas('success');
        $this->assertDatabaseHas('cleanings', [
            'room_id' => $room->id, 'user_id' => $this->admin->id, 'status' => 'selesai',
        ]);
        $this->patch(route('board.clean', $room))->assertSessionHas('error');
        $this->assertSame(1, $room->cleanings()->count());
    }

    public function test_room_with_booking_today_returns_to_reserved_after_cleaning(): void
    {
        $room = $this->room('101');
        $room->update(['status' => RoomStatus::Dibersihkan]);
        Booking::query()->create([
            'code' => 'BK-CLEAN-0001', 'guest_id' => $this->guest()->id, 'room_id' => $room->id,
            'check_in_date' => today(), 'check_out_date' => today()->addDay(),
            'down_payment' => 0, 'status' => 'pending', 'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->patch(route('board.clean', $room))
            ->assertRedirect(route('board.index', ['status' => 'dibersihkan']))->assertSessionHas('success');
        $this->assertSame(RoomStatus::Dipesan, $room->refresh()->status);
    }

    public function test_other_statuses_and_dirty_room_with_active_guest_cannot_be_made_available(): void
    {
        $room = $this->room('101');
        $this->actingAs($this->admin);
        foreach ([RoomStatus::Tersedia, RoomStatus::Dipesan, RoomStatus::Perbaikan, RoomStatus::Terisi] as $status) {
            $room->update(['status' => $status]);
            $this->patch(route('board.clean', $room))->assertSessionHas('error');
            $this->assertSame($status, $room->refresh()->status);
        }
        $this->assertDatabaseCount('cleanings', 0);

        $this->seed(DemoSeeder::class);
        $occupied = $this->room('201');
        $occupied->update(['status' => RoomStatus::Dibersihkan]);
        $this->patch(route('board.clean', $occupied))->assertSessionHas('error');
        $this->assertSame(RoomStatus::Dibersihkan, $occupied->refresh()->status);
        $this->assertSame(0, $occupied->cleanings()->count());
    }

    public function test_board_cleaning_action_requires_front_desk_access(): void
    {
        $room = $this->room('101');
        $room->update(['status' => RoomStatus::Dibersihkan]);
        $this->patch(route('board.clean', $room))->assertRedirect('/login');
        $this->actingAs($this->housekeeping)->patch(route('board.clean', $room))->assertForbidden();
        $this->assertSame(RoomStatus::Dibersihkan, $room->refresh()->status);
        $this->assertDatabaseCount('cleanings', 0);
    }
}
