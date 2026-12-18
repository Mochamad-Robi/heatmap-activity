<?php

namespace App\Services\Heatmap\Kml;

/** Hasil parsing KML yang sudah tervalidasi, siap disimpan. */
class ParsedKml
{
    /**
     * @param list<array{
     *   key: string, source_uniq: ?string, kecamatan: string, kabupaten: ?string,
     *   category: ?string, market_share: ?string, volume: ?string,
     *   attributes: list<array{label: string, value: string}>,
     *   geometry: array{type: string, coordinates: array}, polygon_count: int, color: ?string
     * }> $regions
     */
    public function __construct(
        public readonly array $regions,
        public readonly int $placemarkCount,
        public readonly int $polygonCount,
        public readonly int $skippedPlacemarks,
    ) {
    }

    public function regionCount(): int
    {
        return count($this->regions);
    }
}