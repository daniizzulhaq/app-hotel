<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /** Format angka ke Rupiah: 150000 → "Rp 150.000". */
    function rupiah(int|float|string|null $amount, bool $withPrefix = true): string
    {
        $formatted = number_format((float) ($amount ?? 0), 0, ',', '.');

        return $withPrefix ? 'Rp '.$formatted : $formatted;
    }
}

if (! function_exists('tanggal')) {
    /** Format tanggal Indonesia: "4 Desember 2026". */
    function tanggal(CarbonInterface|string|null $date, string $format = 'j F Y'): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $date->locale('id')->translatedFormat($format);
    }
}

if (! function_exists('tanggal_jam')) {
    /** Format tanggal + jam Indonesia: "4 Des 2026, 14:30". */
    function tanggal_jam(CarbonInterface|string|null $date): string
    {
        return tanggal($date, 'j M Y, H:i');
    }
}
