<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Tersedia = 'tersedia';
    case Dipesan = 'dipesan';
    case Terisi = 'terisi';
    case Dibersihkan = 'dibersihkan';
    case Perbaikan = 'perbaikan';

    public function label(): string
    {
        return match ($this) {
            self::Tersedia => 'Tersedia',
            self::Dipesan => 'Dipesan',
            self::Terisi => 'Terisi',
            self::Dibersihkan => 'Dibersihkan',
            self::Perbaikan => 'Perbaikan',
        };
    }

    /** Kelas kartu kamar pada grid status. */
    public function tileClasses(): string
    {
        return match ($this) {
            self::Tersedia => 'bg-emerald-50 border-emerald-300 text-emerald-800',
            self::Dipesan => 'bg-indigo-50 border-indigo-300 text-indigo-800',
            self::Terisi => 'bg-rose-50 border-rose-300 text-rose-800',
            self::Dibersihkan => 'bg-amber-50 border-amber-300 text-amber-800',
            self::Perbaikan => 'bg-slate-100 border-slate-300 text-slate-600',
        };
    }

    /** Kelas badge kecil (label status). */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Tersedia => 'bg-emerald-500 text-white',
            self::Dipesan => 'bg-indigo-500 text-white',
            self::Terisi => 'bg-rose-500 text-white',
            self::Dibersihkan => 'bg-amber-500 text-white',
            self::Perbaikan => 'bg-slate-500 text-white',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::Tersedia => 'bg-emerald-500',
            self::Dipesan => 'bg-indigo-500',
            self::Terisi => 'bg-rose-500',
            self::Dibersihkan => 'bg-amber-500',
            self::Perbaikan => 'bg-slate-500',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $s) => ['v' => $s->value, 'l' => $s->label()], self::cases()), 'l', 'v');
    }
}
