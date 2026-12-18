<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HeatmapPeriod extends Model
{
    protected $fillable = [
        'year', 'month', 'data_date', 'source_filename', 'region_count',
        'polygon_count', 'matched_count', 'version', 'imported_by', 'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'data_date' => 'date',
            'region_count' => 'integer',
            'polygon_count' => 'integer',
            'matched_count' => 'integer',
            'version' => 'integer',
            'imported_at' => 'datetime',
        ];
    }

    public function regions(): HasMany
    {
        return $this->hasMany(HeatmapRegion::class, 'period_id');
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('year')->orderByDesc('month');
    }

    /** Contoh: "Oktober 2026" */
    public function getLabelAttribute(): string
    {
        return Carbon::create($this->year, $this->month, 1)->locale('id')->translatedFormat('F Y');
    }

    /** Kunci bulan: "2026-10" */
    public function getKeyMonthAttribute(): string
    {
        return sprintf('%04d-%02d', $this->year, $this->month);
    }
}