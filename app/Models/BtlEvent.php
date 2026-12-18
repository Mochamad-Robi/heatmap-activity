<?php

namespace App\Models;

use App\Enums\EventType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BtlEvent extends Model
{
    public const BRANDS = ['honda' => 'Honda', 'yamaha' => 'Yamaha'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'event_type' => EventType::class,
            'year' => 'integer',
            'month' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'coordinates_swapped' => 'boolean',
            'visitors' => 'integer',
            'spk' => 'integer',
            'riding_test' => 'integer',
            'unit_entry' => 'integer',
            'pit' => 'integer',
            'mekanik' => 'integer',
            'event_cost' => 'integer',
            'avg_vol_market' => 'float',
            'prospek' => 'integer',
            'deal' => 'integer',
            'extra_attributes' => 'array',
            'source_row' => 'integer',
        ];
    }

    public function dealer(): BelongsTo
    {
        return $this->belongsTo(Dealer::class);
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AreaCategory::class, 'area_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeForMonth(Builder $query, int $year, int $month): Builder
    {
        return $query->where('year', $year)->where('month', $month);
    }

    public function getPeriodLabelAttribute(): string
    {
        return Carbon::create($this->year, $this->month, 1)->locale('id')->translatedFormat('F Y');
    }
}