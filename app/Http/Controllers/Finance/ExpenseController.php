<?php

namespace App\Http\Controllers\Finance;

use App\Enums\CashType;

class ExpenseController extends CashEntryController
{
    protected function type(): CashType
    {
        return CashType::Keluar;
    }

    protected function routePrefix(): string
    {
        return 'expenses';
    }
}
