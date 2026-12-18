<?php

namespace App\Services\Events;

use App\Models\BtlEvent;
use App\Models\HeatmapPeriod;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Support\Geo\PointInPolygon;

/**
 * Menentukan kecamatan & kategori area tiap titik dari Data Heatmap bulan yang sama.
 * 1) Titik di dalam poligon heatmap → kecamatan & kategori wilayah itu (location_source = "poligon").
 * 2) Bila tidak ada poligon yang memuat titik → cocokkan nama Kecamatan/Kabupaten dari Excel
 *    ke master (location_source = "nama"); kategori diambil dari wilayah heatmap kecamatan tsb bila ada.
 */
class BtlEventLocator
{
    /** @var list<array{bbox: array, geometry: array, kecamatan_id: ?int, area_category_id: ?int}> */
    private array $regions = [];
    /** @var array<int, ?int> kecamatan_id => area_category_id (dari heatmap) */
    private array $categoryByKecamatan = [];
    private ?array $kecByKab = null;
    private ?array $kecByName = null;
    private ?array $kabMap = null;
    public readonly bool $hasHeatmap;

    public function __construct(public readonly int $year, public readonly int $month)
    {
        $period = HeatmapPeriod::query()->where('year', $year)->where('month', $month)->first();
        $this->hasHeatmap = $period !== null;
        if (! $period) {
            return;
        }

        foreach ($period->regions()->get(['id', 'kecamatan_id', 'area_category_id', 'geometry']) as $r) {
            $geometry = $r->geometry ?? [];
            $this->regions[] = [
                'bbox' => PointInPolygon::bbox($geometry),
                'geometry' => $geometry,
                'kecamatan_id' => $r->kecamatan_id,
                'area_category_id' => $r->area_category_id,
            ];
            if ($r->kecamatan_id) {
                $this->categoryByKecamatan[$r->kecamatan_id] ??= $r->area_category_id;
            }
        }
    }

    /**
     * @return array{kecamatan_id: ?int, area_category_id: ?int, location_source: ?string}
     */
    public function locate(float $lat, float $lon, ?string $kecamatanName, ?string $kabupatenName): array
    {
        foreach ($this->regions as $r) {
            if (PointInPolygon::contains($r['geometry'], $lon, $lat, $r['bbox'])) {
                $kecId = $r['kecamatan_id'] ?? $this->byName($kecamatanName, $kabupatenName);

                return ['kecamatan_id' => $kecId, 'area_category_id' => $r['area_category_id'], 'location_source' => 'poligon'];
            }
        }

        $kecId = $this->byName($kecamatanName, $kabupatenName);

        return [
            'kecamatan_id' => $kecId,
            'area_category_id' => $kecId ? ($this->categoryByKecamatan[$kecId] ?? null) : null,
            'location_source' => $kecId ? 'nama' : null,
        ];
    }

    /** Hitung ulang lokasi semua titik bulan ini (dipakai setelah Data Heatmap diimpor/dihapus). */
    public function relocateAll(?string $brand = null): array
    {
        $stats = ['total' => 0, 'poligon' => 0, 'nama' => 0, 'tidak' => 0];

        BtlEvent::query()->forMonth($this->year, $this->month)
            ->when($brand, fn ($q) => $q->where('brand', $brand))
            ->select(['id', 'latitude', 'longitude', 'kecamatan_name', 'kabupaten_name'])
            ->chunkById(500, function ($events) use (&$stats) {
                foreach ($events as $e) {
                    $loc = $this->locate($e->latitude, $e->longitude, $e->kecamatan_name, $e->kabupaten_name);
                    BtlEvent::query()->whereKey($e->id)->update($loc);
                    $stats['total']++;
                    $stats[$loc['location_source'] ?? 'tidak']++;
                }
            });

        return $stats;
    }

    private function byName(?string $kecamatanName, ?string $kabupatenName): ?int
    {
        $kec = Kecamatan::normalizeName($kecamatanName);
        if ($kec === '') {
            return null;
        }
        if ($this->kecByKab === null) {
            $this->kecByKab = $this->kecByName = [];
            foreach (Kecamatan::query()->get(['id', 'kabupaten_id', 'name']) as $k) {
                $n = Kecamatan::normalizeName($k->name);
                $this->kecByKab[$k->kabupaten_id][$n] = $k->id;
                $this->kecByName[$n][] = $k->id;
            }
        }

        $kabId = $this->kabupatenId($kabupatenName);
        if ($kabId) {
            return $this->kecByKab[$kabId][$kec] ?? null;
        }

        return count($this->kecByName[$kec] ?? []) === 1 ? $this->kecByName[$kec][0] : null;
    }

    /** "KABUPATEN SERANG", "Kab. Serang", "Kota Serang", "Pandeglang" → id. */
    private function kabupatenId(?string $name): ?int
    {
        if ($this->kabMap === null) {
            $this->kabMap = [];
            $kabs = Kabupaten::query()->get(['id', 'type', 'name']);
            $plain = $kabs->countBy(fn ($k) => self::normKab($k->name));
            foreach ($kabs as $k) {
                foreach ($k->type === 'kota' ? ['kota'] : ['kab', 'kabupaten'] as $prefix) {
                    $this->kabMap[self::normKab("{$prefix} {$k->name}")] = $k->id;
                }
                if ($plain[self::normKab($k->name)] === 1) {
                    $this->kabMap[self::normKab($k->name)] = $k->id;
                }
            }
        }

        return $this->kabMap[self::normKab((string) $name)] ?? null;
    }

    private static function normKab(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace('.', ' ', mb_strtolower($s))) ?? '');
    }
}