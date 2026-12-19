<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeatmapRegion extends Model
{
    protected $guarded = ['id', 'color_override', 'color_updated_by', 'color_updated_at', 'category_manual', 'category_updated_by', 'category_updated_at'];

    protected function casts(): array
    {
        return [
            'extra_attributes' => 'array',
            'geometry' => 'array',
            'polygon_count' => 'integer',
            'category_manual' => 'boolean',
            'category_updated_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(HeatmapPeriod::class, 'period_id');
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AreaCategory::class, 'area_category_id');
    }

    /** Warna awal: warna kategori (Data Poligon) → warna KML → putih. */
    public function defaultColor(): string
    {
        return $this->category?->color ?? $this->kml_color ?? config('heatmap.fallback_color', '#FFFFFF');
    }

    /** Warna yang tampil: warna manual bulan ini bila ada, selain itu warna awal. */
    public function effectiveColor(): string
    {
        return $this->color_override ?? $this->defaultColor();
    }
}