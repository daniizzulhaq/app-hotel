<?php

namespace App\Http\Controllers\Finance;

use App\Enums\CashType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\CashTransaction;
use App\Support\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Uang tunai: saldo kas = total masuk tunai − total keluar tunai, dengan mutasi & saldo berjalan.
 */
class CashController extends Controller
{
    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);
        $cash = fn (): Builder => CashTransaction::query()->where('method', PaymentMethod::Tunai->value);

        $balance = (int) $cash()->selectRaw("COALESCE(SUM(CASE WHEN type = 'masuk' THEN amount ELSE -amount END), 0) as saldo")->value('saldo');
        $opening = (int) $cash()->whereDate('date', '<', $period->from->toDateString())
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'masuk' THEN amount ELSE -amount END), 0) as saldo")->value('saldo');

        $inRange = fn (): Builder => $cash()->whereBetween('date', [$period->from->toDateString(), $period->to->toDateString()]);
        $totals = $inRange()->selectRaw('type, SUM(amount) as total')->groupBy('type')->pluck('total', 'type');

        $mutations = $inRange()->with('user:id,name')->orderBy('date')->orderBy('id')->paginate(25)->withQueryString();

        // Saldo berjalan: saldo awal + semua mutasi sebelum baris pertama di halaman ini.
        $running = $opening;
        if ($first = $mutations->first()) {
            $running += (int) $inRange()
                ->where(fn ($q) => $q->whereDate('date', '<', $first->date->toDateString())
                    ->orWhere(fn ($q) => $q->whereDate('date', $first->date->toDateString())->where('id', '<', $first->id)))
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'masuk' THEN amount ELSE -amount END), 0) as saldo")->value('saldo');
        }

        $rows = $mutations->getCollection()->map(function (CashTransaction $t) use (&$running) {
            $running += $t->type === CashType::Masuk ? $t->amount : -$t->amount;

            return ['tx' => $t, 'balance' => $running];
        });

        return view('finance.cash', [
            'period' => $period,
            'balance' => $balance,
            'opening' => $opening,
            'cashIn' => (int) ($totals[CashType::Masuk->value] ?? 0),
            'cashOut' => (int) ($totals[CashType::Keluar->value] ?? 0),
            'mutations' => $mutations,
            'rows' => $rows,
        ]);
    }
}
