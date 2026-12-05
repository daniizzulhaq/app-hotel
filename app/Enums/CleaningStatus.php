<?php

namespace App\Enums;

enum CleaningStatus: string
{
    case Menunggu = 'menunggu';
    case Proses = 'proses';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Proses => 'Sedang Dibersihkan',
            self::Selesai => 'Selesai',
        };
    }
}
