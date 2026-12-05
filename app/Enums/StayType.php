<?php

namespace App\Enums;

enum StayType: string
{
    case Menginap = 'menginap';
    case Transit = 'transit';

    public function label(): string
    {
        return match ($this) {
            self::Menginap => 'Menginap',
            self::Transit => 'Transit',
        };
    }

    /** Satuan durasi: malam untuk menginap, jam untuk transit. */
    public function unit(): string
    {
        return match ($this) {
            self::Menginap => 'malam',
            self::Transit => 'jam',
        };
    }
}
