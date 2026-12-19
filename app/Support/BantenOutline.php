<?php

namespace App\Support;

use App\Models\HeatmapPeriod;
use Illuminate\Support\Facades\Cache;

/**
 * Garis batas kecamatan Banten (dari Data Heatmap terbaru) sebagai SVG ringan untuk latar halaman login.
 * Hanya bentuk wilayah yang dipakai — tanpa kategori, angka, atau data event.
 */
class BantenOutline
{
    private const WIDTH = 1000;
    private const MIN_STEP = 1.6; // titik yang lebih rapat dari ini (px) dibuang agar ringan

    /** @return array{viewBox: string, paths: list<string>, dots: list<array{0: float, 1: float}>, count: int}|null */
    public static function get(): ?array
    {
        $period = HeatmapPeriod::query()->orderByDesc('year')->orderByDesc('month')->first();
        if (! $period) {
            return null;
        }

        return Cache::rememberForever("login-outline:{$period->id}:{$period->version}", fn () => self::build($period));
    }

    private static function build(HeatmapPeriod $period): ?array
    {
        $polys = [];
        $minX = $minY = INF;
        $maxX = $maxY = -INF;

        foreach ($period->regions()->get(['id', 'geometry']) as $r) {
            $g = $r->geometry ?? [];
            $list = match ($g['type'] ?? null) {
                'Polygon' => [$g['coordinates']],
                'MultiPolygon' => $g['coordinates'],
                default => [],
            };
            foreach ($list as $rings) {
                $outer = $rings[0] ?? [];
                if (count($outer) < 4) {
                    continue;
                }
                $polys[] = $outer;
                foreach ($outer as [$x, $y]) {
                    $minX = min($minX, $x);
                    $maxX = max($maxX, $x);
                    $minY = min($minY, $y);
                    $maxY = max($maxY, $y);
                }
            }
        }
        if (! $polys) {
            return null;
        }

        // Proyeksi equirectangular sederhana (cukup untuk wilayah sekecil Banten).
        $kx = cos(deg2rad(($minY + $maxY) / 2));
        $scale = self::WIDTH / (($maxX - $minX) * $kx);
        $height = (int) ceil(($maxY - $minY) * $scale);
        $project = fn (float $lon, float $lat) => [($lon - $minX) * $kx * $scale, ($maxY - $lat) * $scale];

        $paths = [];
        $dots = [];
        foreach ($polys as $i => $ring) {
            $d = '';
            $last = null;
            $sx = $sy = 0;
            $n = 0;
            foreach ($ring as [$lon, $lat]) {
                [$x, $y] = $project((float) $lon, (float) $lat);
                $sx += $x;
                $sy += $y;
                $n++;
                if ($last && hypot($x - $last[0], $y - $last[1]) < self::MIN_STEP) {
                    continue;
                }
                $d .= ($d === '' ? 'M' : 'L') . round($x, 1) . ' ' . round($y, 1);
                $last = [$x, $y];
            }
            if (substr_count($d, 'L') >= 2) {
                $paths[] = $d . 'Z';
                if ($i % 9 === 0) {
                    $dots[] = [round($sx / $n, 1), round($sy / $n, 1)];
                }
            }
        }

        return [
            'viewBox' => '0 0 ' . self::WIDTH . ' ' . $height,
            'paths' => $paths,
            'dots' => array_slice($dots, 0, 14),
            'count' => $period->region_count,
        ];
    }
}