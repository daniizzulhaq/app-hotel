<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HotelSetting extends Model
{
    protected $fillable = [
        'name',
        'address',
        'phone',
        'logo',
        'checkin_time',
        'checkout_time',
        'late_fee_per_hour',
        'tax_percent',
        'service_percent',
        'transit_warning_minutes',
        'receipt_footer',
    ];

    protected function casts(): array
    {
        return [
            'late_fee_per_hour' => 'integer',
            'tax_percent' => 'float',
            'service_percent' => 'float',
            'transit_warning_minutes' => 'integer',
        ];
    }

    /**
     * Pengaturan hotel (selalu 1 baris). Di-cache per request.
     */
    public static function current(): self
    {
        return once(fn () => static::query()->first() ?? static::query()->create([
            'name' => config('app.name'),
        ]));
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    /** Jam cekin standar, format "14:00". */
    public function checkinHour(): string
    {
        return substr((string) $this->checkin_time, 0, 5);
    }

    /** Jam cekout standar (batas paling lambat), format "12:00". */
    public function checkoutHour(): string
    {
        return substr((string) $this->checkout_time, 0, 5);
    }
}
