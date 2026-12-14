<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'code',
        'invoice_group',
        'nightly_rate',
        'discount_amount',
        'guest_id',
        'room_id',
        'check_in_date',
        'check_out_date',
        'down_payment',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'down_payment' => 'integer',
            'nightly_rate' => 'integer',
            'discount_amount' => 'integer',
            'status' => BookingStatus::class,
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stay(): HasOne
    {
        return $this->hasOne(Stay::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function nights(): int
    {
        return (int) $this->check_in_date->diffInDays($this->check_out_date);
    }

    /**
     * Booking aktif yang tanggalnya beririsan dengan rentang [$from, $to).
     * Tanggal keluar tidak dihitung menginap, jadi cekout 5 & cekin 5 tidak bentrok.
     */
    public function scopeOverlapping(Builder $query, string $from, string $to): void
    {
        $query->where('status', BookingStatus::Pending->value)
            ->whereDate('check_in_date', '<', $to)
            ->whereDate('check_out_date', '>', $from);
    }
}
