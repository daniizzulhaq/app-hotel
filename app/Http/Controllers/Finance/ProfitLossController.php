<?php

namespace App\Http\Controllers\Finance;

use App\Enums\CashCategory;
use App\Enums\CashType;
use App\Exports\ViewExport;
use App\Http\Controllers\Controller;
use App\Models\CashTransaction;
use App\Models\HotelSetting;
use App\Support\Period;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfitLossController extends Controller
{
    public function index(Request $request): View
    {
        return view('finance.profit-loss', $this->report(Period::fromRequest($request)));
    }

    public function pdf(Request $request): Response
    {
        $data = $this->report($period = Period::fromRequest($request));

        return Pdf::loadView('exports.profit-loss', $data + ['pdf' => true])
            ->setPaper('a4')
            ->download('laba-rugi-'.$period->fileSuffix().'.pdf');
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $data = $this->report($period = Period::fromRequest($request));

        return Excel::download(new ViewExport('exports.profit-loss', $data + ['pdf' => false]), 'laba-rugi-'.$period->fileSuffix().'.xlsx');
    }

    private function report(Period $period): array
    {
        $rows = CashTransaction::query()
            ->whereBetween('date', [$period->from->toDateString(), $period->to->toDateString()])
            ->selectRaw('type, category, SUM(amount) as total, COUNT(*) as jumlah')
            ->groupBy('type', 'category')
            ->get();

        // Pemasukan: kategori tetap + kategori manual lain digabung ke "Lain-lain".
        $fixed = [CashCategory::Menginap, CashCategory::Transit, CashCategory::Layanan, CashCategory::DpBooking, CashCategory::LainLain];
        $income = collect($fixed)->mapWithKeys(fn (CashCategory $c) => [$c->value => 0])->all();

        foreach ($rows->where('type', CashType::Masuk) as $row) {
            $key = array_key_exists($row->category, $income) ? $row->category : CashCategory::LainLain->value;
            $income[$key] += (int) $row->total;
        }

        $expense = $rows->where('type', CashType::Keluar)
            ->sortByDesc('total')
            ->mapWithKeys(fn ($row) => [$row->category => (int) $row->total])
            ->all();

        $totalIncome = array_sum($income);
        $totalExpense = array_sum($expense);

        return [
            'period' => $period,
            'income' => $income,
            'expense' => $expense,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'profit' => $totalIncome - $totalExpense,
            'hotel' => HotelSetting::current(),
        ];
    }
}
