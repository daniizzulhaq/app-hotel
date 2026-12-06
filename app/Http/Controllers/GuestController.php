<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuestRequest;
use App\Models\Guest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function index(Request $request): View
    {
        $guests = Guest::query()
            ->search($request->query('q'))
            ->withCount('stays')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('guests.index', compact('guests'));
    }

    public function create(): View
    {
        return view('guests.form', ['guest' => new Guest]);
    }

    public function store(GuestRequest $request): RedirectResponse
    {
        $guest = Guest::query()->create($request->validated());

        return redirect()->route('guests.show', $guest)->with('success', 'Tamu berhasil ditambahkan.');
    }

    public function show(Guest $guest): View
    {
        $stays = $guest->stays()
            ->with(['room:id,number,room_type_id', 'room.roomType:id,name'])
            ->latest('checked_in_at')
            ->paginate(10, ['*'], 'stays_page');

        $bookings = $guest->bookings()->with('room:id,number')->latest('check_in_date')->limit(10)->get();

        $summary = $guest->stays()
            ->selectRaw('type, COUNT(*) as jumlah, SUM(total) as nilai')
            ->groupBy('type')
            ->get()
            ->keyBy(fn ($row) => $row->type->value);

        return view('guests.show', compact('guest', 'stays', 'bookings', 'summary'));
    }

    public function edit(Guest $guest): View
    {
        return view('guests.form', compact('guest'));
    }

    public function update(GuestRequest $request, Guest $guest): RedirectResponse
    {
        $guest->update($request->validated());

        return redirect()->route('guests.show', $guest)->with('success', 'Data tamu berhasil diperbarui.');
    }

    public function destroy(Guest $guest): RedirectResponse
    {
        if ($guest->stays()->exists() || $guest->bookings()->exists()) {
            return back()->with('error', "{$guest->name} sudah memiliki riwayat menginap/booking, tidak bisa dihapus.");
        }

        $guest->delete();

        return redirect()->route('guests.index')->with('success', 'Tamu berhasil dihapus.');
    }

    /** Pencarian cepat untuk modal pilih tamu (JSON). */
    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));

        $guests = Guest::query()
            ->search($term ?: null)
            ->latest('updated_at')
            ->limit(8)
            ->get(['id', 'name', 'phone', 'id_type', 'id_number', 'address', 'guest_count']);

        return response()->json($guests->map(fn (Guest $g) => [
            'id' => $g->id,
            'name' => $g->name,
            'phone' => $g->phone,
            'id_type' => $g->id_type?->value,
            'id_number' => $g->id_number,
            'address' => $g->address,
            'guest_count' => $g->guest_count,
            'identity' => $g->id_type ? $g->id_type->value.' '.$g->id_number : null,
        ]));
    }

    /** Tambah tamu dari modal (JSON). */
    public function quickStore(GuestRequest $request): JsonResponse
    {
        $guest = Guest::query()->create($request->validated());

        return response()->json([
            'id' => $guest->id,
            'name' => $guest->name,
            'phone' => $guest->phone,
            'identity' => $guest->id_type ? $guest->id_type->value.' '.$guest->id_number : null,
        ], 201);
    }
}
