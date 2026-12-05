<?php

namespace App\Http\Controllers;

use App\Http\Requests\StayServiceRequest;
use App\Models\Service;
use App\Models\Stay;
use App\Models\StayService;
use App\Services\GuestServiceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StayServiceController extends Controller
{
    public function index(Request $request): View
    {
        $activeStays = Stay::query()
            ->active()
            ->with(['guest:id,name', 'room:id,number'])
            ->join('rooms', 'rooms.id', '=', 'stays.room_id')
            ->orderBy('rooms.number')
            ->select('stays.*')
            ->get();

        $selected = $request->integer('stay')
            ? $activeStays->firstWhere('id', $request->integer('stay'))
            : null;

        $selected?->load('services.service');

        return view('stay-services.index', [
            'activeStays' => $activeStays,
            'selected' => $selected,
            'services' => Service::query()->active()->orderBy('name')->get(['id', 'name', 'price']),
        ]);
    }

    public function store(StayServiceRequest $request, GuestServiceOrder $orders): RedirectResponse
    {
        $stay = Stay::query()->findOrFail($request->integer('stay_id'));
        $service = Service::query()->findOrFail($request->integer('service_id'));

        $item = $orders->add($stay, $service, $request->integer('qty'));

        return redirect()->route('stay-services.index', ['stay' => $stay->id])
            ->with('success', "{$service->name} × {$item->qty} ditambahkan (".rupiah($item->subtotal).').');
    }

    public function destroy(StayService $stayService, GuestServiceOrder $orders): RedirectResponse
    {
        $orders->remove($stayService);

        return redirect()->route('stay-services.index', ['stay' => $stayService->stay_id])->with('success', 'Layanan dihapus.');
    }
}
