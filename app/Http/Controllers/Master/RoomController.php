<?php

namespace App\Http\Controllers\Master;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RoomRequest;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->enum('status', RoomStatus::class);

        $rooms = Room::query()
            ->with('roomType:id,name,price_per_night')
            ->when($request->query('q'), fn ($q, $term) => $q->where('number', 'like', "%{$term}%"))
            ->when($request->integer('floor') ?: null, fn ($q, $floor) => $q->where('floor', $floor))
            ->when($status, fn ($q) => $q->status($status))
            ->when($request->integer('type') ?: null, fn ($q, $type) => $q->where('room_type_id', $type))
            ->orderBy('floor')
            ->orderBy('number')
            ->paginate(20)
            ->withQueryString();

        return view('master.rooms.index', [
            'rooms' => $rooms,
            'floors' => Room::query()->distinct()->orderBy('floor')->pluck('floor'),
            'types' => RoomType::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(): View
    {
        return view('master.rooms.form', [
            'room' => new Room(['floor' => 1]),
            'types' => RoomType::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        Room::query()->create($request->validated() + ['status' => RoomStatus::Tersedia]);

        return redirect()->route('rooms.index')->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function edit(Room $room): View
    {
        return view('master.rooms.form', [
            'room' => $room,
            'types' => RoomType::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        $room->update($request->validated());

        return redirect()->route('rooms.index')->with('success', "Kamar {$room->number} berhasil diperbarui.");
    }

    /** Ubah status manual: tersedia/dibersihkan ⇄ perbaikan. */
    public function toggleMaintenance(Room $room, BookingService $bookings): RedirectResponse
    {
        if (in_array($room->status, [RoomStatus::Terisi, RoomStatus::Dipesan], true)) {
            return back()->with('error', "Kamar {$room->number} sedang {$room->status->label()}, tidak bisa diubah ke perbaikan.");
        }

        if ($room->status === RoomStatus::Perbaikan) {
            $room->update(['status' => RoomStatus::Tersedia]);
            $bookings->syncRoom($room);

            return back()->with('success', "Kamar {$room->number} selesai perbaikan dan kembali tersedia.");
        }

        $room->update(['status' => RoomStatus::Perbaikan]);

        return back()->with('success', "Kamar {$room->number} ditandai perbaikan.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        if (in_array($room->status, [RoomStatus::Terisi, RoomStatus::Dipesan], true)) {
            return back()->with('error', "Kamar {$room->number} sedang {$room->status->label()}, tidak bisa dihapus.");
        }

        if ($room->stays()->exists() || $room->bookings()->exists()) {
            return back()->with('error', "Kamar {$room->number} sudah memiliki riwayat transaksi. Tandai sebagai perbaikan bila tidak dipakai.");
        }

        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Kamar berhasil dihapus.');
    }
}
