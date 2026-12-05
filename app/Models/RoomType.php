<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomType extends Model
{
    protected $fillable = [
        'name',
        'price_per_night',
        'transit_price_per_hour',
        'extra_hour_price',
        'capacity',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'price_per_night' => 'integer',
            'transit_price_per_hour' => 'integer',
            'extra_hour_price' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function transitPackages(): HasMany
    {
        return $this->hasMany(TransitPackage::class)->orderBy('hours');
    }

    public function activeTransitPackages(): HasMany
    {
        return $this->transitPackages()->where('is_active', true);
    }
}
