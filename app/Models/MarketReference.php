<?php

namespace App\Models;

use App\Enums\MarketType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MarketReference extends Model
{
    protected $fillable = ['type', 'name', 'description', 'sort_order'];

    protected function casts(): array
    {
        return [
            'type' => MarketType::class,
            'sort_order' => 'integer',
        ];
    }

    public function scopeOfType(Builder $query, MarketType $type): Builder
    {
        return $query->where('type', $type->value);
    }
}