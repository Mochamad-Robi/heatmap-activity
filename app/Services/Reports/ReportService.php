<?php

namespace App\Services\Reports;

use App\Models\BtlEvent;
use App\Models\HeatmapPeriod;
use App\Models\Kecamatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Enam laporan BRD bab 6. Tiap laporan menghasilkan kolom + baris yang sama untuk layar dan Excel.
 * Kolom: [key, judul, format] dengan format text | num | money | dec | category.
 */
class ReportService
{
    public const REPORTS = [
        'persebaran' => ['Persebaran Titik BTL', 'Rekapitulasi lokasi event BTL Honda dan Yamaha per kecamatan.'],
        'dealer' => ['Aktivitas BTL per Dealer', 'Kegiatan BTL per dealer beserta lokasi dan informasi event.'],
        'potensi' => ['Potensi Wilayah', 'Potensi pasar per kecamatan & kabupaten berdasarkan Data Heatmap (poligon).'],
        'karakteristik' => ['Analisis Karakteristik Pasar', 'Economic Driven, Jenis Motor, Jenis Pekerjaan, dan Fincoy dominan per kecamatan.'],
        'evaluasi' => ['Evaluasi Lokasi Event BTL', 'Data pendukung evaluasi kesesuaian lokasi: persebaran titik, hasil event, dan potensi wilayah (tanpa skor otomatis).'],
        'import' => ['Hasil Import Data BTL', 'Rekapitulasi data titik BTL dan Data Heatmap yang sudah diimpor ke sistem.'],
    ];

    public function __construct(private ReportFilters $f)
    {
    }

    /** @return array{columns: list<array{0: string, 1: string, 2: string}>, rows: Collection} */
    public function build(string $report): array
    {
        return match ($report) {
            'persebaran' => $this->persebaran(),
            'dealer' => $this->dealer(),
            'potensi' => $this->potensi(),
            'karakteristik' => $this->karakteristik(),
            'evaluasi' => $this->evaluasi(),
            'import' => $this->import(),
        };
    }

    // ------------------------------------------------------------------ 1
    private function persebaran(): array
    {
        $stats = $this->eventStatsByKecamatan();
        $regions = $this->regionsByKecamatan();

        $rows = $this->kecamatans()->map(fn ($k) => [
            'kabupaten' => $k->kabupaten->display_name,
            'kecamatan' => $k->name,
            'category' => $regions[$k->id]->category ?? null,
            'honda' => $stats[$k->id]['honda'] ?? 0,
            'yamaha' => $stats[$k->id]['yamaha'] ?? 0,
            'total' => $stats[$k->id]['total'] ?? 0,
            'visitors' => $stats[$k->id]['visitors'] ?? 0,
            'prospek' => $stats[$k->id]['prospek'] ?? 0,
            'deal' => $stats[$k->id]['deal'] ?? 0,
        ]);

        if (isset($stats[0])) {
            $rows->push(['kabupaten' => '–', 'kecamatan' => '(Belum terhubung ke kecamatan)', 'category' => null] + $stats[0]);
        }

        return ['columns' => [
            ['kabupaten', 'Kabupaten/Kota', 'text'], ['kecamatan', 'Kecamatan', 'text'], ['category', 'Kategori', 'category'],
            ['honda', 'Titik Honda', 'num'], ['yamaha', 'Titik Yamaha', 'num'], ['total', 'Total Titik', 'num'],
            ['visitors', 'Pengunjung', 'num'], ['prospek', 'Prospek', 'num'], ['deal', 'Deal', 'num'],
        ], 'rows' => $rows->values(), 'totals' => ['honda', 'yamaha', 'total', 'visitors', 'prospek', 'deal']];
    }

    // ------------------------------------------------------------------ 2
    private function dealer(): array
    {
        $rows = $this->f->events()
            ->with(['kecamatan.kabupaten', 'category', 'dealer:id,name,code'])
            ->orderByRaw("COALESCE(dealer_name, '~') asc")->orderBy('year')->orderBy('month')->orderBy('event_name')
            ->get()
            ->map(fn (BtlEvent $e) => [
                'dealer' => $e->dealer?->name ?? $e->dealer_name ?? '(Tanpa dealer)',
                'dealer_code' => $e->dealer?->code ?? $e->dealer_code,
                'brand' => BtlEvent::BRANDS[$e->brand],
                'periode' => $e->period_label,
                'event' => $e->event_name,
                'type' => $e->event_type->label(),
                'kecamatan' => $e->kecamatan?->name ?? $e->kecamatan_name,
                'kabupaten' => $e->kecamatan?->kabupaten?->display_name ?? $e->kabupaten_name,
                'category' => $e->category,
                'visitors' => $e->visitors,
                'spk' => $e->spk,
                'prospek' => $e->prospek,
                'deal' => $e->deal,
                'cost' => $e->event_cost,
            ]);

        return ['columns' => [
            ['dealer', 'Dealer', 'text'], ['dealer_code', 'Kode', 'text'], ['brand', 'Merek', 'text'], ['periode', 'Periode', 'text'],
            ['event', 'Event', 'text'], ['type', 'Type Event', 'text'], ['kecamatan', 'Kecamatan', 'text'], ['kabupaten', 'Kab/Kota', 'text'],
            ['category', 'Kategori', 'category'], ['visitors', 'Pengunjung', 'num'], ['spk', 'SPK', 'num'],
            ['prospek', 'Prospek', 'num'], ['deal', 'Deal', 'num'], ['cost', 'Event Cost', 'money'],
        ], 'rows' => $rows, 'totals' => ['visitors', 'spk', 'prospek', 'deal', 'cost']];
    }

    // ------------------------------------------------------------------ 3
    private function potensi(): array
    {
        $stats = $this->eventStatsByKecamatan();
        $regions = $this->regionsByKecamatan();

        $rows = $this->kecamatans()->map(fn ($k) => [
            'kabupaten' => $k->kabupaten->display_name,
            'umr' => $k->kabupaten->umr,
            'target_ms' => $k->kabupaten->target_market_share !== null ? (float) $k->kabupaten->target_market_share : null,
            'kecamatan' => $k->name,
            'category' => $regions[$k->id]->category ?? null,
            'market_share' => $regions[$k->id]->market_share ?? null,
            'volume' => $regions[$k->id]->volume ?? null,
            'total' => $stats[$k->id]['total'] ?? 0,
            'prospek' => $stats[$k->id]['prospek'] ?? 0,
            'deal' => $stats[$k->id]['deal'] ?? 0,
        ]);

        return ['columns' => [
            ['kabupaten', 'Kabupaten/Kota', 'text'], ['umr', 'UMR', 'money'], ['target_ms', 'Target MS Kab (%)', 'dec'],
            ['kecamatan', 'Kecamatan', 'text'], ['category', 'Kategori Poligon', 'category'], ['market_share', 'Market Share', 'text'],
            ['volume', 'Volume', 'text'], ['total', 'Titik BTL', 'num'], ['prospek', 'Prospek', 'num'], ['deal', 'Deal', 'num'],
        ], 'rows' => $rows->values(), 'totals' => ['total', 'prospek', 'deal']];
    }

    // ------------------------------------------------------------------ 4
    private function karakteristik(): array
    {
        $regions = $this->regionsByKecamatan();

        $rows = $this->kecamatans(['economicDriven', 'jenisMotor', 'jenisPekerjaan', 'fincoy'])->map(fn ($k) => [
            'kabupaten' => $k->kabupaten->display_name,
            'kecamatan' => $k->name,
            'category' => $regions[$k->id]->category ?? null,
            'economic' => $k->economicDriven?->name,
            'motor' => $k->jenisMotor?->name,
            'pekerjaan' => $k->jenisPekerjaan?->name,
            'fincoy' => $k->fincoy?->name,
        ]);

        return ['columns' => [
            ['kabupaten', 'Kabupaten/Kota', 'text'], ['kecamatan', 'Kecamatan', 'text'], ['category', 'Kategori', 'category'],
            ['economic', 'Economic Driven', 'text'], ['motor', 'Jenis Motor', 'text'], ['pekerjaan', 'Jenis Pekerjaan', 'text'], ['fincoy', 'Fincoy', 'text'],
        ], 'rows' => $rows->values(), 'totals' => []];
    }

    // ------------------------------------------------------------------ 5
    private function evaluasi(): array
    {
        $stats = $this->eventStatsByKecamatan();
        $regions = $this->regionsByKecamatan();

        $rows = $this->kecamatans(['economicDriven'])->map(function ($k) use ($stats, $regions) {
            $s = $stats[$k->id] ?? ['honda' => 0, 'yamaha' => 0, 'total' => 0, 'visitors' => 0, 'prospek' => 0, 'deal' => 0, 'cost' => 0];

            return [
                'kabupaten' => $k->kabupaten->display_name,
                'kecamatan' => $k->name,
                'category' => $regions[$k->id]->category ?? null,
                'market_share' => $regions[$k->id]->market_share ?? null,
                'economic' => $k->economicDriven?->name,
                'honda' => $s['honda'],
                'yamaha' => $s['yamaha'],
                'prospek' => $s['prospek'],
                'deal' => $s['deal'],
                'conversion' => $s['prospek'] ? round($s['deal'] * 100 / $s['prospek'], 1) : null,
                'cost' => $s['cost'],
                'cost_per_deal' => $s['deal'] ? (int) round($s['cost'] / $s['deal']) : null,
            ];
        })->sortByDesc(fn ($r) => $r['honda'] + $r['yamaha']);

        return ['columns' => [
            ['kabupaten', 'Kabupaten/Kota', 'text'], ['kecamatan', 'Kecamatan', 'text'], ['category', 'Kategori', 'category'],
            ['market_share', 'Market Share', 'text'], ['economic', 'Economic Driven', 'text'],
            ['honda', 'Titik Honda', 'num'], ['yamaha', 'Titik Yamaha', 'num'], ['prospek', 'Prospek', 'num'], ['deal', 'Deal', 'num'],
            ['conversion', 'Deal/Prospek (%)', 'dec'], ['cost', 'Total Cost', 'money'], ['cost_per_deal', 'Cost per Deal', 'money'],
        ], 'rows' => $rows->values(), 'totals' => ['honda', 'yamaha', 'prospek', 'deal', 'cost']];
    }

    // ------------------------------------------------------------------ 6
    private function import(): array
    {
        $users = User::query()->pluck('name', 'id');

        $btl = BtlEvent::query()
            ->where('year', $this->f->year)
            ->when($this->f->month, fn ($q) => $q->where('month', $this->f->month))
            ->when($this->f->brand, fn ($q) => $q->where('brand', $this->f->brand))
            ->selectRaw('brand, year, month, source, source_filename, created_by, COUNT(*) as total, MAX(created_at) as at,
                SUM(coordinates_swapped) as swapped, SUM(CASE WHEN kecamatan_id IS NULL THEN 1 ELSE 0 END) as unlocated,
                SUM(CASE WHEN area_category_id IS NULL THEN 1 ELSE 0 END) as uncategorized')
            ->groupBy('brand', 'year', 'month', 'source', 'source_filename', 'created_by')
            ->get()
            ->map(fn ($r) => [
                'jenis' => 'Titik BTL ' . BtlEvent::BRANDS[$r->brand] . ($r->source === 'manual' ? ' (input manual)' : ''),
                'periode' => Carbon::create($r->year, $r->month, 1)->locale('id')->translatedFormat('F Y'),
                'file' => $r->source_filename ?? '–',
                'total' => (int) $r->total,
                'info' => sprintf('%d tertukar dikoreksi · %d belum terhubung · %d tanpa kategori', $r->swapped, $r->unlocated, $r->uncategorized),
                'user' => $users[$r->created_by] ?? '–',
                'at' => $r->at ? Carbon::parse($r->at)->format('d-m-Y H:i') : '–',
                'sort' => sprintf('%04d%02d', $r->year, $r->month),
            ]);

        $heatmap = HeatmapPeriod::query()->where('year', $this->f->year)
            ->when($this->f->month, fn ($q) => $q->where('month', $this->f->month))
            ->get()
            ->map(fn (HeatmapPeriod $p) => [
                'jenis' => 'Data Heatmap (KML)',
                'periode' => $p->label,
                'file' => $p->source_filename,
                'total' => $p->region_count,
                'info' => sprintf('%d bagian poligon · %d cocok master · versi %d', $p->polygon_count, $p->matched_count, $p->version),
                'user' => $users[$p->imported_by] ?? '–',
                'at' => $p->imported_at?->format('d-m-Y H:i') ?? '–',
                'sort' => sprintf('%04d%02d', $p->year, $p->month),
            ]);

        $rows = $btl->concat($heatmap)->sortByDesc('sort')->values();

        return ['columns' => [
            ['jenis', 'Jenis Data', 'text'], ['periode', 'Periode', 'text'], ['file', 'File', 'text'], ['total', 'Jumlah Baris/Wilayah', 'num'],
            ['info', 'Keterangan', 'text'], ['user', 'Diimpor oleh', 'text'], ['at', 'Waktu', 'text'],
        ], 'rows' => $rows, 'totals' => []];
    }

    // ------------------------------------------------------------------ helpers
    private function kecamatans(array $with = []): Collection
    {
        return Kecamatan::query()->with(array_merge(['kabupaten'], $with))
            ->when($this->f->kabId, fn ($q) => $q->where('kabupaten_id', $this->f->kabId))
            ->get()
            ->sortBy(fn ($k) => [$k->kabupaten->code, $k->name])->values();
    }

    /** kecamatan_id (0 = belum terhubung) => ringkasan titik. */
    private function eventStatsByKecamatan(): array
    {
        $out = [];
        $rows = $this->f->events()
            ->selectRaw('COALESCE(kecamatan_id, 0) as kec, brand, COUNT(*) as total, COALESCE(SUM(visitors),0) as visitors,
                COALESCE(SUM(prospek),0) as prospek, COALESCE(SUM(deal),0) as deal, COALESCE(SUM(event_cost),0) as cost')
            ->groupBy('kec', 'brand')->get();

        foreach ($rows as $r) {
            $k = (int) $r->kec;
            $out[$k] ??= ['honda' => 0, 'yamaha' => 0, 'total' => 0, 'visitors' => 0, 'prospek' => 0, 'deal' => 0, 'cost' => 0];
            $out[$k][$r->brand] += (int) $r->total;
            $out[$k]['total'] += (int) $r->total;
            foreach (['visitors', 'prospek', 'deal', 'cost'] as $f) {
                $out[$k][$f] += (int) $r->{$f};
            }
        }
        if ($this->f->kabId) {
            unset($out[0]); // titik tanpa kecamatan tidak bisa disaring per kabupaten
        }

        return $out;
    }

    /** kecamatan_id => region Data Heatmap acuan (dengan kategori). */
    private function regionsByKecamatan(): Collection
    {
        $period = $this->f->heatmapPeriod();

        return $period
            ? $period->regions()->whereNotNull('kecamatan_id')->with('category')
                ->get(['id', 'kecamatan_id', 'area_category_id', 'market_share', 'volume'])->keyBy('kecamatan_id')
            : collect();
    }
}