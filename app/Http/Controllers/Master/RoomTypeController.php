<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoomTypeRequest;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomTypeController extends Controller
{
    public function index(Request $request): View
    {
        $roomTypes = RoomType::query()
            ->withCount(['rooms', 'transitPackages'])
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('price_per_night')
            ->paginate(15)
            ->withQueryString();

        return view('master.room-types.index', compact('roomTypes'));
    }

    public function create(): View
    {
        return view('master.room-types.form', ['roomType' => new RoomType(['capacity' => 2])]);
    }

    public function store(RoomTypeRequest $request): RedirectResponse
    {
        $roomType = RoomType::query()->create($request->validated());

        return redirect()->route('room-types.show', $roomType)->with('success', 'Tipe kamar dibuat. Silakan tambahkan paket transit.');
    }

    public function show(RoomType $roomType): View
    {
        $roomType->load('transitPackages')->loadCount('rooms');

        return view('master.room-types.show', compact('roomType'));
    }

    public function edit(RoomType $roomType): View
    {
        return view('master.room-types.form', compact('roomType'));
    }

    public function update(RoomTypeRequest $request, RoomType $roomType): RedirectResponse
    {
        $roomType->update($request->validated());

        return redirect()->route('room-types.show', $roomType)->with('success', 'Tipe kamar berhasil diperbarui.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        if ($roomType->rooms()->exists()) {
            return back()->with('error', "Tipe {$roomType->name} masih dipakai {$roomType->rooms()->count()} kamar, tidak bisa dihapus.");
        }

        $roomType->delete();

        return redirect()->route('room-types.index')->with('success', 'Tipe kamar berhasil dihapus.');
    }
}
