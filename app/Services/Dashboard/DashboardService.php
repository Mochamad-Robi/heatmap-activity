<?php

namespace App\Services\Dashboard;

use App\Models\AreaCategory;
use App\Models\HeatmapPeriod;

/** Angka-angka dashboard. Semua dihitung dari filter yang sama agar konsisten. */
class DashboardService
{
    public function __construct(private DashboardFilters $f)
    {
    }

    /**
     * Ringkasan Wilayah by Category.
     * - Kecamatan per kategori: dari Data Heatmap periode acuan (sesuai filter wilayah).
     * - Titik/Prospek/Deal per kategori: dari titik BTL (kategori titik = poligon tempat titik berada).
     */
    public function categorySummary(?HeatmapPeriod $period): array
    {
        $regions = $period
            ? $period->regions()
                ->when($this->f->kabId, fn ($q) => $q->whereHas('kecamatan', fn ($k) => $k->where('kabupaten_id', $this->f->kabId)))
                ->when($this->f->kecId, fn ($q) => $q->where('kecamatan_id', $this->f->kecId))
                ->get(['id', 'kecamatan_id', 'kecamatan_name', 'area_category_id'])
            : collect();

        $eventStats = $this->f->events()
            ->selectRaw('area_category_id, kecamatan_id, COUNT(*) as titik, COALESCE(SUM(prospek),0) as prospek, COALESCE(SUM(deal),0) as deal')
            ->groupBy('area_category_id', 'kecamatan_id')->get();

        $totalRegions = max(1, $regions->count());
        $cards = [];

        foreach (AreaCategory::query()->orderBy('sort_order')->orderBy('name')->get() as $cat) {
            $catRegions = $regions->where('area_category_id', $cat->id);
            $catEvents = $eventStats->where('area_category_id', $cat->id);

            // Daftar kecamatan: dari peta + jumlah titik di tiap kecamatan.
            $titikPerKec = $catEvents->groupBy('kecamatan_id')->map(fn ($g) => (int) $g->sum('titik'));
            $list = $catRegions->map(fn ($r) => [
                'name' => $r->kecamatan_name,
                'titik' => $r->kecamatan_id ? ($titikPerKec[$r->kecamatan_id] ?? 0) : 0,
            ])->sortByDesc('titik')->values()->all();

            $cards[] = [
                'category' => $cat,
                'kecamatan' => $catRegions->count(),
                'percent' => $regions->isEmpty() ? 0 : (int) round($catRegions->count() * 100 / $totalRegions),
                'list' => $list,
                'titik' => (int) $catEvents->sum('titik'),
                'prospek' => (int) $catEvents->sum('prospek'),
                'deal' => (int) $catEvents->sum('deal'),
            ];
        }

        $uncategorized = $eventStats->whereNull('area_category_id');

        return [
            'cards' => $cards,
            'regionCount' => $regions->count(),
            'titik' => (int) $eventStats->sum('titik'),
            'uncategorized' => (int) $uncategorized->sum('titik'),
            'kecWithEvents' => $eventStats->pluck('kecamatan_id')->filter()->unique()->count(),
        ];
    }

    /** Rekap Event BTL Honda vs Yamaha. */
    public function brandRecap(): array
    {
        $rows = $this->f->events()
            ->selectRaw('brand, COUNT(*) as titik, COALESCE(SUM(prospek),0) as prospek, COALESCE(SUM(deal),0) as deal, COALESCE(SUM(spk),0) as spk, COALESCE(SUM(visitors),0) as visitors')
            ->groupBy('brand')->get()->keyBy('brand');

        $out = [];
        foreach (['honda', 'yamaha'] as $b) {
            $r = $rows->get($b);
            $out[$b] = [
                'titik' => (int) ($r->titik ?? 0),
                'prospek' => (int) ($r->prospek ?? 0),
                'deal' => (int) ($r->deal ?? 0),
                'spk' => (int) ($r->spk ?? 0),
                'visitors' => (int) ($r->visitors ?? 0),
            ];
        }
        $total = $out['honda']['titik'] + $out['yamaha']['titik'];
        $out['hondaPercent'] = $total ? round($out['honda']['titik'] * 100 / $total, 1) : 50;

        return $out;
    }
}