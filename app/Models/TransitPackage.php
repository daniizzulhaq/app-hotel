<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransitPackage extends Model
{
    protected $fillable = [
        'room_type_id',
        'name',
        'hours',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'hours' => 'integer',
            'price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
