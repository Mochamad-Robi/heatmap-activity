<?php

namespace App\Services\Dashboard;

use App\Models\AreaCategory;
use App\Models\BtlEvent;
use App\Models\HeatmapPeriod;
use App\Models\HeatmapRegion;
use App\Models\Kabupaten;
use Illuminate\Support\Collection;

/** Bagian bawah dashboard: tabel wilayah, grafik bulanan, kartu kab/kota, daftar prospek per event. */
class DashboardDetailService
{
    private Collection $categories;

    public function __construct(private DashboardFilters $f)
    {
        $this->categories = AreaCategory::query()->orderBy('sort_order')->orderBy('name')->get();
    }

    public function categories(): Collection
    {
        return $this->categories;
    }

    /** Data Titik Event BTL per kecamatan (sesuai filter). */
    public function wilayahTable(?HeatmapPeriod $period): array
    {
        $events = $this->f->events()
            ->with(['kecamatan:id,kabupaten_id,name', 'kecamatan.kabupaten:id,type,name', 'category:id,name,color'])
            ->get(['id', 'brand', 'event_type', 'kecamatan_id', 'kecamatan_name', 'kabupaten_name', 'area_category_id',
                'avg_vol_market', 'market_share', 'density', 'prospek', 'deal']);

        $regionCat = $period
            ? $period->regions()->whereNotNull('kecamatan_id')->with('category:id,name,color')->get(['id', 'kecamatan_id', 'area_category_id'])->keyBy('kecamatan_id')
            : collect();

        $rows = $events->groupBy(fn ($e) => $e->kecamatan_id ? 'k' . $e->kecamatan_id : 'n' . mb_strtoupper((string) $e->kecamatan_name))
            ->map(function (Collection $g) use ($regionCat) {
                $first = $g->first();
                $category = ($first->kecamatan_id ? $regionCat->get($first->kecamatan_id)?->category : null)
                    ?? $g->pluck('category')->filter()->first();
                $avgVol = $g->pluck('avg_vol_market')->filter(fn ($v) => $v !== null);

                return [
                    'kecamatan' => $first->kecamatan?->name ?? ($first->kecamatan_name ?: '–'),
                    'kabupaten' => $first->kecamatan?->kabupaten?->display_name ?? ($first->kabupaten_name ?: '–'),
                    'linked' => (bool) $first->kecamatan_id,
                    'category' => $category,
                    'avgVol' => $avgVol->isNotEmpty() ? round($avgVol->avg(), 1) : null,
                    'marketShare' => $g->pluck('market_share')->filter()->first(),
                    'density' => $g->pluck('density')->filter()->first(),
                    'prospek' => (int) $g->sum('prospek'),
                    'deal' => (int) $g->sum('deal'),
                    'titik' => $g->count(),
                    'honda' => $g->where('brand', 'honda')->count(),
                    'yamaha' => $g->where('brand', 'yamaha')->count(),
                    'types' => $g->map(fn ($e) => $e->event_type->label())->countBy()->sortDesc()->all(),
                ];
            })
            ->sortByDesc('titik')->values();

        $avgVols = $rows->pluck('avgVol')->filter(fn ($v) => $v !== null);

        return [
            'rows' => $rows,
            'total' => [
                'avgVol' => $avgVols->isNotEmpty() ? round($avgVols->avg(), 1) : null,
                'prospek' => $rows->sum('prospek'),
                'deal' => $rows->sum('deal'),
                'titik' => $rows->sum('titik'),
            ],
        ];
    }

    /** Grafik: jumlah titik Honda vs Yamaha per bulan (Jan–Des tahun terpilih). */
    public function monthlyBrand(): array
    {
        $rows = $this->f->withMonth(0)->events()
            ->selectRaw('month, brand, COUNT(*) as total')->groupBy('month', 'brand')->get();

        $out = ['honda' => array_fill(0, 12, 0), 'yamaha' => array_fill(0, 12, 0)];
        foreach ($rows as $r) {
            $out[$r->brand][$r->month - 1] = (int) $r->total;
        }

        return $out;
    }

    /** Grafik: per bulan, jumlah kecamatan (dari Data Heatmap) & jumlah titik per kategori. */
    public function monthlyCategory(): array
    {
        $kec = [];
        $titik = [];
        foreach ($this->categories as $c) {
            $kec[$c->id] = array_fill(0, 12, 0);
            $titik[$c->id] = array_fill(0, 12, 0);
        }

        $regionRows = HeatmapRegion::query()
            ->join('heatmap_periods', 'heatmap_periods.id', '=', 'heatmap_regions.period_id')
            ->where('heatmap_periods.year', $this->f->year)
            ->whereNotNull('heatmap_regions.area_category_id')
            ->when($this->f->kabId, fn ($q) => $q->whereHas('kecamatan', fn ($k) => $k->where('kabupaten_id', $this->f->kabId)))
            ->when($this->f->kecId, fn ($q) => $q->where('heatmap_regions.kecamatan_id', $this->f->kecId))
            ->selectRaw('heatmap_periods.month as month, heatmap_regions.area_category_id as cat, COUNT(*) as total')
            ->groupBy('heatmap_periods.month', 'heatmap_regions.area_category_id')->get();
        foreach ($regionRows as $r) {
            if (isset($kec[$r->cat])) {
                $kec[$r->cat][$r->month - 1] = (int) $r->total;
            }
        }

        $eventRows = $this->f->withMonth(0)->events()->whereNotNull('area_category_id')
            ->selectRaw('month, area_category_id as cat, COUNT(*) as total')->groupBy('month', 'area_category_id')->get();
        foreach ($eventRows as $r) {
            if (isset($titik[$r->cat])) {
                $titik[$r->cat][$r->month - 1] = (int) $r->total;
            }
        }

        $series = fn (array $data) => $this->categories->map(fn ($c) => [
            'label' => $c->name, 'color' => $c->color, 'data' => $data[$c->id],
        ])->values()->all();

        return ['kecamatan' => $series($kec), 'titik' => $series($titik)];
    }

    /** Kartu Heatmap per Kab/Kota: titik H/Y, prospek, dan rincian kategori kecamatan. */
    public function kabupatenCards(?HeatmapPeriod $period): array
    {
        $events = $this->f->events()->whereNotNull('kecamatan_id')
            ->join('kecamatans', 'kecamatans.id', '=', 'btl_events.kecamatan_id')
            ->selectRaw('kecamatans.kabupaten_id as kab, btl_events.brand as brand, COUNT(*) as titik, COALESCE(SUM(btl_events.prospek),0) as prospek, COALESCE(SUM(btl_events.deal),0) as deal')
            ->groupBy('kecamatans.kabupaten_id', 'btl_events.brand')->get();

        $catCounts = $period
            ? $period->regions()->whereNotNull('heatmap_regions.kecamatan_id')
                ->join('kecamatans', 'kecamatans.id', '=', 'heatmap_regions.kecamatan_id')
                ->selectRaw('kecamatans.kabupaten_id as kab, heatmap_regions.area_category_id as cat, COUNT(*) as total')
                ->groupBy('kecamatans.kabupaten_id', 'heatmap_regions.area_category_id')->get()
            : collect();

        $kabs = Kabupaten::query()->withCount('kecamatans')->orderBy('code')
            ->when($this->f->kabId, fn ($q) => $q->whereKey($this->f->kabId))->get();

        $cards = $kabs->map(function ($kab) use ($events, $catCounts) {
            $ev = $events->where('kab', $kab->id);

            return [
                'kabupaten' => $kab,
                'titik' => (int) $ev->sum('titik'),
                'honda' => (int) $ev->where('brand', 'honda')->sum('titik'),
                'yamaha' => (int) $ev->where('brand', 'yamaha')->sum('titik'),
                'prospek' => (int) $ev->sum('prospek'),
                'deal' => (int) $ev->sum('deal'),
                'categories' => $this->categories->map(fn ($c) => [
                    'category' => $c,
                    'count' => (int) ($catCounts->first(fn ($r) => (int) $r->kab === $kab->id && (int) $r->cat === $c->id)?->total ?? 0),
                ])->all(),
            ];
        })->sortByDesc('titik')->values();

        $max = max(1, (int) $cards->max('titik'));

        return $cards->map(fn ($c) => $c + ['percent' => (int) round($c['titik'] * 100 / $max)])->all();
    }

    /** Titik BTL per Event, diurutkan menurut prospek. */
    public function eventsByProspek(string $direction, int $limit = 30): Collection
    {
        return $this->f->events()
            ->with(['kecamatan:id,kabupaten_id,name', 'kecamatan.kabupaten:id,type,name'])
            ->whereNotNull('prospek')
            ->orderBy('prospek', $direction === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('deal')
            ->limit($limit)->get();
    }
}