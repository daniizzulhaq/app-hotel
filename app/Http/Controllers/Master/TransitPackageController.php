<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransitPackageRequest;
use App\Models\Stay;
use App\Models\RoomType;
use App\Models\TransitPackage;
use Illuminate\Http\RedirectResponse;

class TransitPackageController extends Controller
{
    public function store(TransitPackageRequest $request, RoomType $roomType): RedirectResponse
    {
        $roomType->transitPackages()->create($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Paket transit ditambahkan.');
    }

    public function update(TransitPackageRequest $request, RoomType $roomType, TransitPackage $package): RedirectResponse
    {
        abort_unless($package->room_type_id === $roomType->id, 404);

        $package->update($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', "Paket {$package->name} diperbarui.");
    }

    public function destroy(RoomType $roomType, TransitPackage $package): RedirectResponse
    {
        abort_unless($package->room_type_id === $roomType->id, 404);

        if (Stay::query()->where('transit_package_id', $package->id)->exists()) {
            $package->update(['is_active' => false]);

            return back()->with('success', "Paket {$package->name} sudah pernah dipakai, jadi dinonaktifkan (bukan dihapus).");
        }

        $package->delete();

        return back()->with('success', 'Paket transit dihapus.');
    }
}
