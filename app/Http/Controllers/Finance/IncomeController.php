<?php

namespace App\Http\Controllers\Finance;

use App\Enums\CashType;

class IncomeController extends CashEntryController
{
    protected function type(): CashType
    {
        return CashType::Masuk;
    }

    protected function routePrefix(): string
    {
        return 'incomes';
    }
}
