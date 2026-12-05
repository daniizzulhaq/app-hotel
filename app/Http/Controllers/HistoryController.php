<?php

namespace App\Http\Controllers;

use App\Enums\StayStatus;
use App\Enums\StayType;
use App\Exports\ViewExport;
use App\Models\HotelSetting;
use App\Models\Stay;
use App\Support\Period;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);
        $query = $this->query($request, $period);

        $totals = (clone $query)->reorder()->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total), 0) as nilai')->first();

        return view('history.index', [
            'period' => $period,
            'stays' => $query->paginate(20)->withQueryString(),
            'totals' => $totals,
        ]);
    }

    public function show(Stay $stay): View
    {
        $stay->load(['guest', 'room.roomType', 'services.service', 'payments.receiver:id,name', 'transitPackage', 'creator:id,name', 'booking', 'cleanings.user:id,name']);

        return view('history.show', compact('stay'));
    }

    public function pdf(Request $request): Response
    {
        $period = Period::fromRequest($request);

        return Pdf::loadView('exports.history', $this->exportData($request, $period) + ['pdf' => true])
            ->setPaper('a4', 'landscape')
            ->download('riwayat-'.$period->fileSuffix().'.pdf');
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $period = Period::fromRequest($request);

        return Excel::download(new ViewExport('exports.history', $this->exportData($request, $period) + ['pdf' => false]), 'riwayat-'.$period->fileSuffix().'.xlsx');
    }

    private function exportData(Request $request, Period $period): array
    {
        $stays = $this->query($request, $period)->limit(5000)->get();

        return ['stays' => $stays, 'period' => $period, 'hotel' => HotelSetting::current(), 'total' => (int) $stays->sum('total')];
    }

    private function query(Request $request, Period $period): Builder
    {
        return Stay::query()
            ->with(['guest:id,name,phone', 'room:id,number'])
            ->whereBetween('checked_in_at', [$period->from, $period->to])
            ->when($request->enum('type', StayType::class), fn ($q, $type) => $q->ofType($type))
            ->when($request->enum('status', StayStatus::class), fn ($q, $status) => $q->where('status', $status->value))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('code', 'like', "%{$term}%")
                ->orWhereHas('guest', fn ($g) => $g->where('name', 'like', "%{$term}%"))
                ->orWhereHas('room', fn ($r) => $r->where('number', 'like', "%{$term}%"))))
            ->latest('checked_in_at');
    }
}
