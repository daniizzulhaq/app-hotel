<?php

namespace App\Models;

use App\Enums\IdType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guest extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'id_type',
        'id_number',
        'address',
        'guest_count',
    ];

    protected function casts(): array
    {
        return [
            'id_type' => IdType::class,
            'guest_count' => 'integer',
        ];
    }

    public function stays(): HasMany
    {
        return $this->hasMany(Stay::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $query->when($term, fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%")
            ->orWhere('id_number', 'like', "%{$term}%")));
    }
}
