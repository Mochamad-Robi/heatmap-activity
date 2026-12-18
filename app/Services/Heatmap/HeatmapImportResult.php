<?php

namespace App\Services\Heatmap;

use App\Models\HeatmapPeriod;

class HeatmapImportResult
{
    /**
     * @param list<string> $unmatchedKecamatan wilayah KML yang tidak ditemukan di master Kecamatan
     * @param list<string> $unmatchedCategories kategori KML yang tidak ada di Data Poligon
     */
    public function __construct(
        public readonly HeatmapPeriod $period,
        public readonly bool $replaced,
        public readonly int $created,
        public readonly int $updated,
        public readonly int $removed,
        public readonly int $keptColorOverrides,
        public readonly array $unmatchedKecamatan,
        public readonly array $unmatchedCategories,
    ) {
    }
}