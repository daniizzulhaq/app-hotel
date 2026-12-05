<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    protected $fillable = [
        'number',
        'room_type_id',
        'floor',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'status' => RoomStatus::class,
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function stays(): HasMany
    {
        return $this->hasMany(Stay::class);
    }

    /** Stay yang sedang berjalan (maksimal satu per kamar). */
    public function activeStay(): HasOne
    {
        return $this->hasOne(Stay::class)->where('status', StayStatus::Aktif->value);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function upcomingBookings(): HasMany
    {
        return $this->bookings()
            ->where('status', BookingStatus::Pending->value)
            ->whereDate('check_out_date', '>', today())
            ->orderBy('check_in_date');
    }

    public function cleanings(): HasMany
    {
        return $this->hasMany(Cleaning::class);
    }

    public function scopeStatus(Builder $query, RoomStatus $status): void
    {
        $query->where('status', $status->value);
    }
}
