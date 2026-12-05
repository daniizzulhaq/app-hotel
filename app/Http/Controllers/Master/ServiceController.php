<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $services = Service::query()
            ->withCount('stayServices')
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('master.services.index', compact('services'));
    }

    public function create(): View
    {
        return view('master.services.form', ['service' => new Service(['is_active' => true])]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        Service::query()->create($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('services.index')->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function edit(Service $service): View
    {
        return view('master.services.form', compact('service'));
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('services.index')->with('success', 'Layanan berhasil diperbarui.');
    }

    public function toggle(Service $service): RedirectResponse
    {
        $service->update(['is_active' => ! $service->is_active]);

        return back()->with('success', "{$service->name} sekarang ".($service->is_active ? 'aktif' : 'nonaktif').'.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        if ($service->stayServices()->exists()) {
            $service->update(['is_active' => false]);

            return back()->with('success', "{$service->name} sudah pernah dipakai, jadi dinonaktifkan (bukan dihapus).");
        }

        $service->delete();

        return redirect()->route('services.index')->with('success', 'Layanan berhasil dihapus.');
    }
}
