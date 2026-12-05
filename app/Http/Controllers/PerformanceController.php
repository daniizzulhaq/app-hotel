<?php

namespace App\Http\Controllers;

use App\Enums\CleaningStatus;
use App\Enums\UserRole;
use App\Models\Cleaning;
use App\Models\User;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kinerja housekeeping: jumlah kamar & rata-rata durasi per karyawan.
 * Housekeeping hanya melihat datanya sendiri.
 */
class PerformanceController extends Controller
{
    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);
        $viewer = $request->user();

        $userId = $viewer->role === UserRole::Housekeeping
            ? $viewer->id
            : ($request->integer('user') ?: null);

        $finished = Cleaning::query()
            ->where('status', CleaningStatus::Selesai->value)
            ->whereBetween('finished_at', [$period->from, $period->to])
            ->when($viewer->role === UserRole::Housekeeping, fn ($q) => $q->where('user_id', $viewer->id))
            ->get(['id', 'user_id', 'started_at', 'finished_at']);

        $summary = $finished->groupBy('user_id')->map(fn ($rows) => [
            'count' => $rows->count(),
            'avg_minutes' => (int) round($rows->avg(fn ($c) => $c->started_at->diffInMinutes($c->finished_at))),
            'fastest' => (int) round($rows->min(fn ($c) => $c->started_at->diffInMinutes($c->finished_at))),
        ]);

        $staff = User::query()
            ->where('role', UserRole::Housekeeping->value)
            ->when($viewer->role === UserRole::Housekeeping, fn ($q) => $q->whereKey($viewer->id))
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        $details = $userId
            ? Cleaning::query()
                ->where('user_id', $userId)
                ->where('status', CleaningStatus::Selesai->value)
                ->whereBetween('finished_at', [$period->from, $period->to])
                ->with(['room:id,number', 'stay:id,type'])
                ->latest('finished_at')
                ->paginate(15)
                ->withQueryString()
            : null;

        return view('performance.index', [
            'period' => $period,
            'staff' => $staff,
            'summary' => $summary,
            'details' => $details,
            'detailUser' => $userId ? $staff->firstWhere('id', $userId) : null,
            'isAdmin' => $viewer->isAdmin(),
        ]);
    }
}
