<?php

namespace App\Enums;

enum IdType: string
{
    case Ktp = 'KTP';
    case Sim = 'SIM';
    case Paspor = 'Paspor';

    public function label(): string
    {
        return $this->value;
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $t) => ['v' => $t->value, 'l' => $t->label()], self::cases()), 'l', 'v');
    }
}
