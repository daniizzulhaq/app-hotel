<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case CheckedIn = 'checked_in';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::CheckedIn => 'Sudah Cekin',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-indigo-100 text-indigo-700',
            self::CheckedIn => 'bg-emerald-100 text-emerald-700',
            self::Cancelled => 'bg-slate-200 text-slate-600',
        };
    }
}
