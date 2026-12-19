<?php

namespace App\Http\Controllers;

use App\Models\AreaCategory;
use App\Models\HeatmapRegion;
use App\Services\Dashboard\DashboardFilters;
use App\Services\Events\BtlEventLocator;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Data Peta GIS dashboard + ubah warna / kategori kecamatan per bulan. */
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
                    'properties' => $this->regionProps($r) + [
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

        $canEdit = (bool) $request->user()->role?->canAccess('data-wilayah');

        return response()->json([
            'period' => $period?->label,
            'regions' => ['type' => 'FeatureCollection', 'features' => $features],
            'points' => $points,
            'canEditColor' => $canEdit,
            'categories' => $canEdit
                ? AreaCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'color'])
                : [],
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

        return response()->json($this->regionProps($region->load('category')));
    }

    /**
     * Ubah kategori satu kecamatan pada satu bulan, mis. Rising Force → Champion.
     * category_id kosong = kembalikan ke kategori asli dari file KML.
     * Titik BTL bulan itu ikut dihitung ulang kategorinya.
     */
    public function category(Request $request, HeatmapRegion $region): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('area_categories', 'id')],
        ]);

        $old = $region->category?->name ?? $region->category_name ?? '–';

        if (! empty($data['category_id'])) {
            $region->area_category_id = (int) $data['category_id'];
            $region->category_manual = true;
            $region->category_updated_by = $request->user()->id;
            $region->category_updated_at = now();
        } else {
            // Kembali ke kategori KML (disimpan sebagai teks di category_name).
            $region->area_category_id = $region->category_name
                ? AreaCategory::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($region->category_name))])->value('id')
                : null;
            $region->category_manual = false;
            $region->category_updated_by = null;
            $region->category_updated_at = null;
        }
        $region->save();
        $region->load('category', 'period');

        $period = $region->period;
        $relocated = (new BtlEventLocator($period->year, $period->month))->relocateAll();

        $new = $region->category?->name ?? '–';
        ActivityLogger::log('update', $region->category_manual
            ? "Mengubah kategori kecamatan {$region->kecamatan_name} ({$period->label}): {$old} → {$new}."
            : "Mengembalikan kategori kecamatan {$region->kecamatan_name} ({$period->label}) ke KML: {$new}.", $region, [
                'titik_dihitung_ulang' => $relocated['total'],
            ]);

        return response()->json($this->regionProps($region) + ['relocated' => $relocated['total']]);
    }

    private function regionProps(HeatmapRegion $r): array
    {
        return [
            'id' => $r->id,
            'name' => $r->kecamatan_name,
            'kabupaten' => $r->kecamatan?->kabupaten?->display_name ?? $r->kabupaten_name,
            'category' => $r->category?->name ?? $r->category_name,
            'categoryId' => $r->area_category_id,
            'kmlCategory' => $r->category_name,
            'categoryManual' => (bool) $r->category_manual,
            'color' => $r->effectiveColor(),
            'defaultColor' => $r->defaultColor(),
            'overridden' => $r->color_override !== null,
            'marketShare' => $r->market_share,
            'volume' => $r->volume,
        ];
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