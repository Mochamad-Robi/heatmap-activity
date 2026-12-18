<?php

namespace App\Support\Geo;

/** Uji titik di dalam poligon GeoJSON (Polygon/MultiPolygon, lubang dihitung). Koordinat [lon, lat]. */
class PointInPolygon
{
    /** Kotak batas [minLon, minLat, maxLon, maxLat] untuk penyaringan cepat. */
    public static function bbox(array $geometry): array
    {
        $minX = $minY = INF;
        $maxX = $maxY = -INF;
        foreach (self::polygons($geometry) as $rings) {
            foreach ($rings[0] ?? [] as [$x, $y]) {
                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }

        return [$minX, $minY, $maxX, $maxY];
    }

    public static function contains(array $geometry, float $lon, float $lat, ?array $bbox = null): bool
    {
        if ($bbox !== null && ($lon < $bbox[0] || $lon > $bbox[2] || $lat < $bbox[1] || $lat > $bbox[3])) {
            return false;
        }

        foreach (self::polygons($geometry) as $rings) {
            if (! self::inRing($lon, $lat, $rings[0] ?? [])) {
                continue;
            }
            $inHole = false;
            for ($i = 1, $n = count($rings); $i < $n; $i++) {
                if (self::inRing($lon, $lat, $rings[$i])) {
                    $inHole = true;
                    break;
                }
            }
            if (! $inHole) {
                return true;
            }
        }

        return false;
    }

    private static function polygons(array $geometry): array
    {
        return match ($geometry['type'] ?? null) {
            'Polygon' => [$geometry['coordinates']],
            'MultiPolygon' => $geometry['coordinates'],
            default => [],
        };
    }

    private static function inRing(float $x, float $y, array $ring): bool
    {
        $inside = false;
        $n = count($ring);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];
            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}