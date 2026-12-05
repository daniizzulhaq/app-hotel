<?php

namespace App\Http\Controllers\Finance;

use App\Enums\CashType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashEntryRequest;
use App\Models\CashTransaction;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dasar halaman Pemasukan & Pengeluaran (daftar + input manual).
 * Transaksi otomatis (dari pembayaran) tidak bisa diubah/dihapus di sini.
 */
abstract class CashEntryController extends Controller
{
    abstract protected function type(): CashType;

    abstract protected function routePrefix(): string;

    protected function categories(): array
    {
        return config($this->type() === CashType::Masuk ? 'hotel.income_categories' : 'hotel.expense_categories');
    }

    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);

        $base = CashTransaction::query()
            ->where('type', $this->type()->value)
            ->whereBetween('date', [$period->from->toDateString(), $period->to->toDateString()])
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->when(PaymentMethod::tryFrom((string) $request->query('method')), fn ($q, $m) => $q->where('method', $m->value))
            ->when($request->query('q'), fn ($q, $term) => $q->where('description', 'like', "%{$term}%"));

        $total = (clone $base)->sum('amount');
        $byCategory = (clone $base)->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderByDesc('total')->pluck('total', 'category');

        $entries = $base->with('user:id,name')->latest('date')->latest('id')->paginate(20)->withQueryString();

        $categoryOptions = CashTransaction::query()->where('type', $this->type()->value)->distinct()->orderBy('category')->pluck('category');

        return view('finance.entries.index', [
            'type' => $this->type(),
            'prefix' => $this->routePrefix(),
            'period' => $period,
            'entries' => $entries,
            'total' => (int) $total,
            'byCategory' => $byCategory,
            'categoryOptions' => $categoryOptions,
        ]);
    }

    public function create(): View
    {
        return view('finance.entries.form', [
            'type' => $this->type(),
            'prefix' => $this->routePrefix(),
            'entry' => new CashTransaction(['date' => today(), 'method' => PaymentMethod::Tunai]),
            'categories' => $this->categories(),
        ]);
    }

    public function store(CashEntryRequest $request): RedirectResponse
    {
        CashTransaction::query()->create($request->validated() + [
            'type' => $this->type(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route($this->routePrefix().'.index')->with('success', $this->type()->label().' berhasil dicatat.');
    }

    public function edit(CashTransaction $entry): View
    {
        $this->ensureManual($entry);

        return view('finance.entries.form', [
            'type' => $this->type(),
            'prefix' => $this->routePrefix(),
            'entry' => $entry,
            'categories' => $this->categories(),
        ]);
    }

    public function update(CashEntryRequest $request, CashTransaction $entry): RedirectResponse
    {
        $this->ensureManual($entry);
        $entry->update($request->validated());

        return redirect()->route($this->routePrefix().'.index')->with('success', $this->type()->label().' berhasil diperbarui.');
    }

    public function destroy(CashTransaction $entry): RedirectResponse
    {
        $this->ensureManual($entry);
        $entry->delete();

        return back()->with('success', $this->type()->label().' berhasil dihapus.');
    }

    private function ensureManual(CashTransaction $entry): void
    {
        abort_unless($entry->type === $this->type(), 404);
        abort_if($entry->source_type !== null, 403, 'Transaksi otomatis dari pembayaran tidak bisa diubah atau dihapus.');
    }
}
