<?php

namespace App\Services\Heatmap;

use App\Models\AreaCategory;
use App\Models\HeatmapPeriod;
use App\Models\HeatmapRegion;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\User;
use App\Services\Heatmap\Kml\ParsedKml;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menyimpan hasil parsing KML ke satu periode bulan-tahun secara atomik, sekaligus
 * mencocokkan tiap wilayah ke master Kecamatan dan kategorinya ke Data Poligon.
 */
class HeatmapImportService
{
    public function import(
        ParsedKml $parsed,
        CarbonImmutable $dataDate,
        string $sourceFilename,
        User $user,
        bool $confirmReplace,
        ?int $expectedVersion,
    ): HeatmapImportResult {
        // Pencocokan dilakukan di luar transaksi (hanya membaca master).
        $matched = $this->matchMasters($parsed);

        try {
            return DB::transaction(fn () => $this->write(
                $parsed, $matched, $dataDate, $sourceFilename, $user, $confirmReplace, $expectedVersion
            ));
        } catch (QueryException $e) {
            $message = (string) ($e->errorInfo[2] ?? $e->getMessage());
            if (str_contains($message, 'heatmap_periods_year_month_unique')) {
                throw new HeatmapImportException('Periode yang sama sedang diimpor oleh pengguna lain. Muat ulang halaman lalu coba lagi.');
            }
            report($e);
            throw new HeatmapImportException('Impor gagal saat menyimpan ke database: ' . Str::limit($message, 300));
        }
    }

    /**
     * @return array{rows: array<string, array{kecamatan_id: ?int, area_category_id: ?int}>, unmatchedKecamatan: list<string>, unmatchedCategories: list<string>}
     */
    private function matchMasters(ParsedKml $parsed): array
    {
        $kabMap = $this->kabupatenMap();
        $kecByKab = [];
        $kecByName = [];
        foreach (Kecamatan::query()->get(['id', 'kabupaten_id', 'name']) as $k) {
            $norm = Kecamatan::matchKey($k->name);
            $kecByKab[$k->kabupaten_id][$norm] = $k->id;
            $kecByName[$norm][] = $k->id;
        }
        $catMap = AreaCategory::query()->pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => $id])->all();

        $rows = [];
        $unmatchedKec = [];
        $unmatchedCat = [];

        foreach ($parsed->regions as $r) {
            $kecName = Kecamatan::matchKey($r['kecamatan']);
            $kabId = $kabMap[$this->normKab((string) $r['kabupaten'])] ?? null;

            $kecId = $kabId
                ? ($kecByKab[$kabId][$kecName] ?? null)
                : (count($kecByName[$kecName] ?? []) === 1 ? $kecByName[$kecName][0] : null); // tanpa kabupaten: hanya bila nama unik

            if (! $kecId) {
                $unmatchedKec[] = $r['kecamatan'] . ($r['kabupaten'] ? " ({$r['kabupaten']})" : '');
            }

            $catId = null;
            if ($r['category'] !== null && $r['category'] !== '') {
                $catId = $catMap[mb_strtolower(trim($r['category']))] ?? null;
                if (! $catId) {
                    $unmatchedCat[$r['category']] = true;
                }
            }

            $rows[$r['key']] = ['kecamatan_id' => $kecId, 'area_category_id' => $catId];
        }

        return ['rows' => $rows, 'unmatchedKecamatan' => $unmatchedKec, 'unmatchedCategories' => array_keys($unmatchedCat)];
    }

    private function write(
        ParsedKml $parsed,
        array $matched,
        CarbonImmutable $dataDate,
        string $sourceFilename,
        User $user,
        bool $confirmReplace,
        ?int $expectedVersion,
    ): HeatmapImportResult {
        $period = HeatmapPeriod::query()
            ->where('year', $dataDate->year)
            ->where('month', $dataDate->month)
            ->lockForUpdate()
            ->first();

        $replaced = $period !== null;

        if ($replaced) {
            if (! $confirmReplace) {
                throw new HeatmapImportException("Peta {$period->label} sudah ada. Centang konfirmasi untuk mengganti peta periode ini.");
            }
            if ($expectedVersion !== $period->version) {
                throw new HeatmapImportException(
                    "Peta {$period->label} baru saja diubah (versi sekarang {$period->version}). Muat ulang halaman, periksa, lalu konfirmasi lagi."
                );
            }
        } else {
            $period = new HeatmapPeriod(['year' => $dataDate->year, 'month' => $dataDate->month]);
            $period->version = 0;
        }

        $matchedCount = count(array_filter($matched['rows'], fn ($m) => $m['kecamatan_id'] !== null));

        $period->fill([
            'data_date' => $dataDate->toDateString(),
            'source_filename' => mb_substr(basename($sourceFilename), 0, 255),
            'region_count' => $parsed->regionCount(),
            'polygon_count' => $parsed->polygonCount,
            'matched_count' => $matchedCount,
            'imported_by' => $user->id,
            'imported_at' => now(),
        ]);
        $period->version = $period->version + 1;
        $period->save();

        // Wilayah lama: hanya kolom kecil, geometri tidak dimuat.
        $existing = $period->regions()->get(['id', 'period_id', 'region_key', 'color_override', 'area_category_id', 'category_manual'])->keyBy('region_key');
        $created = $updated = $kept = 0;

        foreach ($parsed->regions as $r) {
            /** @var HeatmapRegion $region */
            $region = $existing->get($r['key']) ?? new HeatmapRegion(['period_id' => $period->id, 'region_key' => $r['key']]);
            $isNew = ! $region->exists;

            // color_override tidak disentuh: warna manual wilayah yang masih ada dipertahankan.
            $region->fill([
                'kecamatan_id' => $matched['rows'][$r['key']]['kecamatan_id'],
                'area_category_id' => $region->category_manual ? $region->area_category_id : $matched['rows'][$r['key']]['area_category_id'],
                'source_uniq' => $r['source_uniq'],
                'kecamatan_name' => mb_substr($r['kecamatan'], 0, 255),
                'kabupaten_name' => $r['kabupaten'] !== null ? mb_substr($r['kabupaten'], 0, 255) : null,
                'category_name' => $r['category'] !== null ? mb_substr($r['category'], 0, 100) : null,
                'market_share' => $r['market_share'] !== null ? mb_substr($r['market_share'], 0, 100) : null,
                'volume' => $r['volume'] !== null ? mb_substr($r['volume'], 0, 100) : null,
                'extra_attributes' => $r['attributes'],
                'geometry' => $r['geometry'],
                'polygon_count' => $r['polygon_count'],
                'kml_color' => $r['color'],
            ])->save();

            if ($isNew) {
                $created++;
            } else {
                $updated++;
                if ($region->color_override !== null) {
                    $kept++;
                }
            }
        }

        // Wilayah yang tidak ada lagi di file baru dihapus beserta warna manualnya.
        $removed = $period->regions()->whereNotIn('region_key', array_column($parsed->regions, 'key'))->delete();

        return new HeatmapImportResult(
            $period->refresh(), $replaced, $created, $updated, $removed, $kept,
            $matched['unmatchedKecamatan'], $matched['unmatchedCategories'],
        );
    }

    /** "Kab. Serang", "Kab Serang", "Kabupaten Serang", "Kota Serang", "Pandeglang" → id. */
    private function kabupatenMap(): array
    {
        $kabs = Kabupaten::query()->get();
        $plainCount = $kabs->countBy(fn ($k) => $this->normKab($k->name));
        $map = [];

        foreach ($kabs as $k) {
            foreach ($k->type === 'kota' ? ['kota'] : ['kab', 'kabupaten'] as $prefix) {
                $map[$this->normKab("{$prefix} {$k->name}")] = $k->id;
            }
            if ($plainCount[$this->normKab($k->name)] === 1) {
                $map[$this->normKab($k->name)] = $k->id;
            }
        }

        return $map;
    }

    private function normKab(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace('.', ' ', mb_strtolower($s))) ?? '');
    }
}