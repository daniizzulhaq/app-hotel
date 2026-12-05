<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Resepsionis = 'resepsionis';
    case Housekeeping = 'housekeeping';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Resepsionis => 'Resepsionis',
            self::Housekeeping => 'Housekeeping',
        };
    }

    /** Nama route halaman awal setelah login. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin, self::Resepsionis => 'dashboard',
            self::Housekeeping => 'housekeeping.index',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $r) => ['v' => $r->value, 'l' => $r->label()], self::cases()), 'l', 'v');
    }
}
