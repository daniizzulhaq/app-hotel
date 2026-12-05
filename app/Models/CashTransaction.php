<?php

namespace App\Models;

use App\Enums\CashType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CashTransaction extends Model
{
    protected $fillable = [
        'type',
        'category',
        'amount',
        'method',
        'description',
        'date',
        'source_type',
        'source_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => CashType::class,
            'method' => PaymentMethod::class,
            'amount' => 'integer',
            'date' => 'date',
        ];
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeIncome(Builder $query): void
    {
        $query->where('type', CashType::Masuk->value);
    }

    public function scopeExpense(Builder $query): void
    {
        $query->where('type', CashType::Keluar->value);
    }
}
