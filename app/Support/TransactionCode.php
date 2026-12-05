<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Pembuat kode transaksi berurutan per hari, contoh: BK-20261204-0001.
 * WAJIB dipanggil di dalam DB::transaction agar lockForUpdate berlaku.
 */
class TransactionCode
{
    public const BOOKING = 'BK';

    public const STAY = 'ST';

    /**
     * @param  class-string<Model>  $model
     */
    public static function next(string $prefix, string $model, ?CarbonInterface $date = null): string
    {
        $base = $prefix.'-'.($date ?? now())->format('Ymd').'-';

        $last = $model::query()
            ->where('code', 'like', $base.'%')
            ->lockForUpdate()
            ->orderByDesc('code')
            ->value('code');

        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $base.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
