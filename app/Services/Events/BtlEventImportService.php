<?php

namespace App\Services\Events;

use App\Models\BtlEvent;
use App\Models\Dealer;
use App\Models\User;
use App\Support\Xlsx\XlsxException;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan hasil BtlEventParser untuk satu merek + bulan secara atomik.
 * Impor ulang mengganti titik hasil impor sebelumnya (setelah konfirmasi); titik input manual tidak disentuh.
 */
class BtlEventImportService
{
    /**
     * @param array{rows: list<array<string, mixed>>, swapped: int} $parsed
     * @return array{inserted: int, replaced: int, swapped: int, poligon: int, nama: int, tidak: int, dealer_cocok: int, has_heatmap: bool}
     */
    public function import(array $parsed, string $brand, int $year, int $month, string $filename, User $user, bool $confirmReplace): array
    {
        $locator = new BtlEventLocator($year, $month);
        $dealers = $this->dealerMaps();
        $now = now();
        $stats = ['poligon' => 0, 'nama' => 0, 'tidak' => 0, 'dealer_cocok' => 0];
        $records = [];

        foreach ($parsed['rows'] as $row) {
            $loc = $locator->locate($row['latitude'], $row['longitude'], $row['kecamatan_name'], $row['kabupaten_name']);
            $stats[$loc['location_source'] ?? 'tidak']++;

            $dealerId = ($row['dealer_code'] !== null ? ($dealers['code'][$row['dealer_code']] ?? null) : null)
                ?? ($row['dealer_name'] !== null ? ($dealers['name'][self::norm($row['dealer_name'])] ?? null) : null);
            if ($dealerId) {
                $stats['dealer_cocok']++;
            }

            $records[] = array_merge($row, $loc, [
                'brand' => $brand,
                'year' => $year,
                'month' => $month,
                'event_type' => $row['event_type']->value,
                'dealer_id' => $dealerId,
                'coordinates_swapped' => $row['coordinates_swapped'] ? 1 : 0,
                'extra_attributes' => $row['extra_attributes'] ? json_encode($row['extra_attributes'], JSON_UNESCAPED_UNICODE) : null,
                'source' => 'import',
                'source_filename' => mb_substr(basename($filename), 0, 255),
                'created_by' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $replaced = DB::transaction(function () use ($records, $brand, $year, $month, $confirmReplace) {
            $existing = BtlEvent::query()->forMonth($year, $month)
                ->where('brand', $brand)->where('source', 'import')->lockForUpdate()->pluck('id');

            if ($existing->isNotEmpty() && ! $confirmReplace) {
                throw new XlsxException([sprintf('Sudah ada %d titik hasil impor untuk periode ini. Centang konfirmasi untuk menggantinya.', $existing->count())]);
            }

            $deleted = $existing->isNotEmpty() ? BtlEvent::query()->whereIn('id', $existing)->delete() : 0;
            foreach (array_chunk($records, 200) as $chunk) {
                BtlEvent::query()->insert($chunk);
            }

            return $deleted;
        });

        return $stats + [
            'inserted' => count($records),
            'replaced' => $replaced,
            'swapped' => $parsed['swapped'],
            'has_heatmap' => $locator->hasHeatmap,
        ];
    }

    private function dealerMaps(): array
    {
        $code = $name = [];
        foreach (Dealer::query()->get(['id', 'code', 'name']) as $d) {
            if ($d->code) {
                $code[strtoupper(trim($d->code))] = $d->id;
            }
            $name[self::norm($d->name)] = $d->id;
        }

        return ['code' => $code, 'name' => $name];
    }

    private static function norm(string $s): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($s)) ?? '');
    }
}