<?php

namespace App\Models;

use App\Enums\StayStatus;
use App\Enums\StayType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stay extends Model
{
    protected $fillable = [
        'code',
        'invoice_group',
        'booking_id',
        'guest_id',
        'room_id',
        'type',
        'transit_package_id',
        'checked_in_at',
        'planned_checkout_at',
        'checked_out_at',
        'checkout_requested_at',
        'duration',
        'room_price',
        'nightly_rate',
        'checkout_extension_hours',
        'checkout_extension_fee',
        'discount_amount',
        'extra_hours',
        'extra_hour_fee',
        'down_payment',
        'late_fee',
        'tax',
        'service_charge',
        'total',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => StayType::class,
            'status' => StayStatus::class,
            'checked_in_at' => 'datetime',
            'planned_checkout_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'checkout_requested_at' => 'datetime',
            'duration' => 'integer',
            'room_price' => 'integer',
            'nightly_rate' => 'integer',
            'checkout_extension_hours' => 'integer',
            'checkout_extension_fee' => 'integer',
            'discount_amount' => 'integer',
            'extra_hours' => 'integer',
            'extra_hour_fee' => 'integer',
            'down_payment' => 'integer',
            'late_fee' => 'integer',
            'tax' => 'integer',
            'service_charge' => 'integer',
            'total' => 'integer',
        ];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function transitPackage(): BelongsTo
    {
        return $this->belongsTo(TransitPackage::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function services(): HasMany
    {
        return $this->hasMany(StayService::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function cleanings(): HasMany
    {
        return $this->hasMany(Cleaning::class);
    }

    public function isTransit(): bool
    {
        return $this->type === StayType::Transit;
    }

    public function nightlyRate(): int
    {
        return $this->nightly_rate ?? (int) round($this->room_price / max(1, $this->duration));
    }

    /** Sisa menit sebelum jadwal cekout (negatif = sudah lewat). */
    public function minutesRemaining(): int
    {
        return (int) floor(now()->diffInMinutes($this->planned_checkout_at, false));
    }

    public function scopeActive(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), StayStatus::Aktif->value);
    }

    public function scopeOfType(Builder $query, StayType $type): void
    {
        $query->where('type', $type->value);
    }

    /** Masih menginap, belum waktunya cekout dan belum dipindahkan operator. */
    public function scopeInHouse(Builder $query): void
    {
        $query->active()->whereNull('checkout_requested_at')->where('planned_checkout_at', '>', now());
    }

    /** Menunggu operator memproses cekout, sesuai jadwal atau permintaan lebih awal. */
    public function scopeAwaitingCheckout(Builder $query): void
    {
        $query->active()->where(fn (Builder $q) => $q
            ->where('planned_checkout_at', '<=', now())
            ->orWhereNotNull('checkout_requested_at'));
    }
}
