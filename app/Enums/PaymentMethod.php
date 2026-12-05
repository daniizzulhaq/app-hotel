<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';
    case Qris = 'qris';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Transfer => 'Transfer',
            self::Qris => 'QRIS',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $m) => ['v' => $m->value, 'l' => $m->label()], self::cases()), 'l', 'v');
    }
}
