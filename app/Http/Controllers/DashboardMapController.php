<?php

namespace App\Http\Controllers;

use App\Models\HeatmapRegion;
use App\Services\Dashboard\DashboardFilters;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Data Peta GIS dashboard (poligon Data Heatmap + titik BTL) dan ubah warna kecamatan per bulan. */
class DashboardMapController extends Controller
{
    public function data(Request $request): JsonResponse
    {
        $f = DashboardFilters::fromRequest($request, $request->user());
        $period = $f->heatmapPeriod();

        $events = $f->events()
            ->with(['kecamatan:id,kabupaten_id,name', 'kecamatan.kabupaten:id,type,name', 'category:id,name,color'])
            ->get();

        $titikPerKec = $events->whereNotNull('kecamatan_id')->countBy('kecamatan_id');

        $features = [];
        if ($period) {
            $regions = $period->regions()
                ->with(['category:id,name,color', 'kecamatan:id,kabupaten_id', 'kecamatan.kabupaten:id,type,name'])
                ->when($f->kabId, fn ($q) => $q->whereHas('kecamatan', fn ($k) => $k->where('kabupaten_id', $f->kabId)))
                ->when($f->kecId, fn ($q) => $q->where('kecamatan_id', $f->kecId))
                ->get();

            foreach ($regions as $r) {
                $features[] = [
                    'type' => 'Feature',
                    'geometry' => self::roundGeometry($r->geometry ?? []),
                    'properties' => [
                        'id' => $r->id,
                        'name' => $r->kecamatan_name,
                        'kabupaten' => $r->kecamatan?->kabupaten?->display_name ?? $r->kabupaten_name,
                        'category' => $r->category?->name ?? $r->category_name,
                        'color' => $r->effectiveColor(),
                        'defaultColor' => $r->defaultColor(),
                        'overridden' => $r->color_override !== null,
                        'marketShare' => $r->market_share,
                        'volume' => $r->volume,
                        'titik' => $r->kecamatan_id ? ($titikPerKec[$r->kecamatan_id] ?? 0) : 0,
                    ],
                ];
            }
        }

        $points = $events->map(fn ($e) => [
            'lat' => round($e->latitude, 6),
            'lng' => round($e->longitude, 6),
            'brand' => $e->brand,
            'name' => $e->event_name,
            'type' => $e->event_type->label(),
            'dealer' => $e->dealer_name,
            'kecamatan' => $e->kecamatan?->name ?? $e->kecamatan_name,
            'kabupaten' => $e->kecamatan?->kabupaten?->display_name ?? $e->kabupaten_name,
            'category' => $e->category?->name,
            'categoryColor' => $e->category?->color,
            'visitors' => $e->visitors,
            'prospek' => $e->prospek,
            'deal' => $e->deal,
            'period' => $e->period_label,
        ])->values();

        return response()->json([
            'period' => $period?->label,
            'regions' => ['type' => 'FeatureCollection', 'features' => $features],
            'points' => $points,
            'canEditColor' => (bool) $request->user()->role?->canAccess('data-wilayah'),
        ]);
    }

    /** Ubah / kembalikan warna satu kecamatan pada satu bulan (hanya Super Admin & Main Dealer). */
    public function color(Request $request, HeatmapRegion $region): JsonResponse
    {
        $data = $request->validate([
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], ['color.regex' => 'Warna harus format hex, contoh #16A34A.']);

        $color = isset($data['color']) ? strtoupper($data['color']) : null;
        $region->color_override = $color;
        $region->color_updated_by = $color ? $request->user()->id : null;
        $region->color_updated_at = $color ? now() : null;
        $region->save();

        $label = $region->period?->label;
        ActivityLogger::log('update', $color
            ? "Mengubah warna kecamatan {$region->kecamatan_name} ({$label}) menjadi {$color}."
            : "Mengembalikan warna kecamatan {$region->kecamatan_name} ({$label}) ke warna kategori.", $region);

        return response()->json([
            'color' => $region->effectiveColor(),
            'overridden' => $region->color_override !== null,
        ]);
    }

    /** Bulatkan koordinat ke 5 desimal (±1 m) agar data peta lebih ringan. */
    private static function roundGeometry(array $g): array
    {
        $round = function ($c) use (&$round) {
            return is_array($c) ? array_map($round, $c) : round((float) $c, 5);
        };
        if (isset($g['coordinates'])) {
            $g['coordinates'] = $round($g['coordinates']);
        }

        return $g;
    }
}