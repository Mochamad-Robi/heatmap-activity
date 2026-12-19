<?php

namespace App\Services\Events;

use App\Enums\EventType;
use App\Support\Xlsx\SimpleXlsxReader;
use App\Support\Xlsx\XlsxException;

/**
 * Membaca Excel titik BTL (format Automatic BTL, 29 field BRD) menjadi baris tervalidasi.
 * - Kolom dikenali dari judul di baris pertama (urutan bebas, judul tidak peka huruf besar/kecil).
 * - Wajib: Event Name, Loc. Latitude, Loc. Longitude. Prop Year/Month bila ada harus sama dengan periode form.
 * - Latitude/Longitude yang pasti tertukar (lat > 90) ditukar otomatis dan dilaporkan.
 * - Satu baris salah = seluruh file ditolak (pesan per nomor baris).
 */
class BtlEventParser
{
    /** field => [alias judul kolom ...]  (alias = judul dinormalisasi, lihat SimpleXlsxReader::normKey) */
    public const COLUMNS = [
        'year' => ['prop_year', 'tahun', 'year'],
        'month' => ['prop_month', 'bulan', 'month'],
        'event_name' => ['event_name', 'nama_event', 'event'],
        'sub_category' => ['sub_category_program', 'sub_category', 'kategori_program'],
        'dealer_code' => ['dealer_code', 'kode_dealer'],
        'dealer_name' => ['dealer_name', 'nama_dealer', 'dealer'],
        'integrated_btl' => ['integrated_btl'],
        'duration' => ['duration', 'durasi'],
        'loc_status' => ['loc_status', 'status_lokasi'],
        'provinsi' => ['provinsi', 'province'],
        'kabupaten_name' => ['kabupaten', 'kabupaten_kota', 'kab_kota', 'kota'],
        'kecamatan_name' => ['kecamatan'],
        'kelurahan' => ['kelurahan', 'desa', 'kelurahan_desa'],
        'latitude' => ['loc_latitude', 'latitude', 'lat'],
        'longitude' => ['loc_longitude', 'longitude', 'lng', 'long', 'lon'],
        'visitors' => ['jumlah_pengunjung', 'pengunjung'],
        'spk' => ['jumlah_penjualan_spk', 'jumlah_penjualan', 'spk'],
        'riding_test' => ['peserta_riding_test', 'riding_test'],
        'unit_entry' => ['unit_entry'],
        'pit' => ['jumlah_pit', 'pit'],
        'mekanik' => ['jumlah_mekanik', 'mekanik'],
        'event_cost' => ['event_cost', 'biaya_event', 'biaya'],
        'category_market' => ['category_market', 'kategori_market', 'kategori_pasar'],
        'avg_vol_market' => ['avg_vol_market', 'average_volume_market', 'avg_volume_market'],
        'market_share' => ['market_share', 'ms'],
        'density' => ['density', 'kepadatan'],
        'prospek' => ['prospek', 'prospect'],
        'deal' => ['deal'],
        'event_type' => ['titik_event', 'type_event', 'tipe_event', 'jenis_event'],
    ];

    /** Judul kolom template (urutan BRD). */
    public const TEMPLATE_HEADERS = [
        'Prop Year', 'Prop Month', 'Event Name', 'Sub Category Program', 'Dealer Code', 'Dealer Name',
        'Integrated BTL', 'Duration', 'Loc Status', 'Provinsi', 'Kabupaten', 'Kecamatan', 'Kelurahan',
        'Loc. Latitude', 'Loc. Longitude', 'Jumlah Pengunjung', 'Jumlah Penjualan (SPK)', 'Peserta Riding Test',
        'Unit Entry', 'Jumlah PIT', 'Jumlah Mekanik', 'Event Cost', 'Category Market', 'Avg Vol Market',
        'Market Share', 'Density', 'Prospek', 'Deal', 'Titik Event',
    ];

    private const INT_FIELDS = [
        'visitors' => 'Jumlah Pengunjung', 'spk' => 'Jumlah Penjualan (SPK)', 'riding_test' => 'Peserta Riding Test',
        'unit_entry' => 'Unit Entry', 'pit' => 'Jumlah PIT', 'mekanik' => 'Jumlah Mekanik', 'prospek' => 'Prospek', 'deal' => 'Deal',
    ];
    private const TEXT_LIMITS = [
        'event_name' => 255, 'sub_category' => 100, 'dealer_code' => 20, 'dealer_name' => 255,
        'integrated_btl' => 100, 'duration' => 50, 'loc_status' => 100, 'provinsi' => 100,
        'kabupaten_name' => 255, 'kecamatan_name' => 255, 'kelurahan' => 255,
        'category_market' => 100, 'market_share' => 50, 'density' => 50,
    ];
    private const MAX_ERRORS = 20;

    public function __construct(private SimpleXlsxReader $reader = new SimpleXlsxReader())
    {
    }

    /**
     * @return array{rows: list<array<string, mixed>>, swapped: int}
     */
    public function parseFile(string $path, string $brand, int $year, int $month): array
    {
        return $this->parseRows($this->reader->readFirstSheet($path), $brand, $year, $month);
    }

    public function parseRows(array $rows, string $brand, int $year, int $month): array
    {
        if ($rows === []) {
            throw new XlsxException(['Sheet pertama kosong.']);
        }

        $headerRow = array_key_first($rows);
        $header = $rows[$headerRow];
        unset($rows[$headerRow]);

        $labels = [];
        $byNorm = [];
        foreach ($header as $idx => $label) {
            $label = SimpleXlsxReader::text($label);
            if ($label !== '') {
                $labels[$idx] = $label;
                $byNorm[SimpleXlsxReader::normKey($label)] ??= $idx;
            }
        }

        $colOf = [];
        foreach (self::COLUMNS as $field => $aliases) {
            foreach ($aliases as $alias) {
                if (isset($byNorm[$alias])) {
                    $colOf[$field] = $byNorm[$alias];
                    break;
                }
            }
        }

        $required = ['event_name' => 'Event Name', 'latitude' => 'Loc. Latitude', 'longitude' => 'Loc. Longitude'];
        $missing = array_values(array_diff_key($required, $colOf));
        if ($missing) {
            throw new XlsxException(['Kolom wajib tidak ditemukan di baris pertama: ' . implode(', ', $missing) . '. Gunakan tombol Template.']);
        }

         // Bila seluruh file berisi satu periode yang berbeda dari pilihan form, cukup satu pesan yang jelas.
        if (isset($colOf['year'], $colOf['month'])) {
            $filePeriods = [];
            foreach ($rows as $cells) {
                $y = $this->toInt($cells[$colOf['year']] ?? null);
                $m = $this->toInt($cells[$colOf['month']] ?? null);
                if ($y !== null && $m !== null) {
                    $filePeriods[sprintf('%04d-%02d', $y, $m)] = [$y, $m];
                }
            }
            if (count($filePeriods) === 1) {
                [$fy, $fm] = reset($filePeriods);
                if ($fy !== $year || $fm !== $month) {
                    $names = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                    throw new XlsxException([sprintf(
                        'File ini berisi data %s %d (Prop Year/Month), tetapi periode yang dipilih %s %d. Ubah Bulan/Tahun di form menjadi %s %d lalu impor lagi.',
                        $names[$fm - 1] ?? $fm, $fy, $names[$month - 1], $year, $names[$fm - 1] ?? $fm, $fy
                    )]);
                }
            }
        }

        $allowedTypes = EventType::forBrand($brand);
        $out = [];
        $errors = [];
        $swapped = 0;

        foreach ($rows as $rowNumber => $cells) {
            if (implode('', array_map(fn ($v) => SimpleXlsxReader::text($v), $cells)) === '') {
                continue;
            }

            $raw = fn (string $f) => isset($colOf[$f]) ? ($cells[$colOf[$f]] ?? null) : null;
            $text = fn (string $f) => SimpleXlsxReader::text($raw($f));
            $err = [];
            $row = ['source_row' => $rowNumber];

            // Periode
            foreach (['year' => $year, 'month' => $month] as $f => $expected) {
                if ($text($f) === '') {
                    continue;
                }
                $v = $this->toInt($raw($f));
                if ($v !== $expected) {
                    $err[] = sprintf('Prop %s = %s, tidak sama dengan periode yang dipilih (%s)',
                        $f === 'year' ? 'Year' : 'Month', $text($f), $f === 'year' ? $year : $month);
                }
            }

            // Teks
            foreach (self::TEXT_LIMITS as $f => $limit) {
                $v = $text($f);
                $row[$f] = $v === '' ? null : mb_substr($v, 0, $limit);
            }
            if ($row['event_name'] === null) {
                $err[] = 'Event Name kosong';
            }
            if ($row['dealer_code'] !== null) {
                $row['dealer_code'] = strtoupper($row['dealer_code']);
            }

            // Koordinat
            $lat = $this->toFloat($raw('latitude'));
            $lon = $this->toFloat($raw('longitude'));
            $rowSwapped = false;
            if ($lat !== null && $lon !== null && abs($lat) > 90 && abs($lat) <= 180 && abs($lon) <= 90) {
                [$lat, $lon] = [$lon, $lat];
                $rowSwapped = true;
            }
            if ($lat === null || $lon === null) {
                $err[] = 'Latitude/Longitude harus angka';
            } elseif ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                $err[] = "koordinat di luar rentang (lat {$lat}, lon {$lon})";
            } elseif ($lat == 0.0 && $lon == 0.0) {
                $err[] = 'koordinat 0,0 (belum diisi)';
            }
            $row['latitude'] = $lat;
            $row['longitude'] = $lon;
            $row['coordinates_swapped'] = $rowSwapped;

            // Angka
            foreach (self::INT_FIELDS as $f => $label) {
                $row[$f] = $this->numberField($raw($f), $text($f), $label, $err, false);
            }
            // Excel Automatic BTL tidak punya kolom Prospek/Deal: pakai Pengunjung & SPK (sesuai mockup BRD).
            $row['prospek'] ??= $row['visitors'];
            $row['deal'] ??= $row['spk'];
            $row['event_cost'] = $this->numberField($raw('event_cost'), $text('event_cost'), 'Event Cost', $err, false);
            $row['avg_vol_market'] = $this->numberField($raw('avg_vol_market'), $text('avg_vol_market'), 'Avg Vol Market', $err, true);

            // Type Event: kolom "Titik Event", kalau kosong dari Sub Category Program; Yamaha default BTL Yamaha.
            $typeText = $text('event_type') !== '' ? $text('event_type') : (string) $row['sub_category'];
            $type = EventType::fromText($typeText);
            if ($type === null && $typeText === '' && $brand === 'yamaha') {
                $type = EventType::BtlYamaha;
            }
            if ($type === null || ! in_array($type, $allowedTypes, true)) {
                $err[] = sprintf('Type Event "%s" tidak dikenali untuk %s (pilihan: %s)',
                    $typeText, ucfirst($brand), implode(', ', array_map(fn ($t) => $t->label(), $allowedTypes)));
            }
            $row['event_type'] = $type;

            if ($err) {
                $errors[] = "Baris {$rowNumber}: " . implode('; ', $err) . '.';
                continue;
            }
            if ($rowSwapped) {
                $swapped++;
            }

            // Kolom lain di Excel yang tidak dipetakan disimpan sebagai atribut tambahan.
            $mappedIdx = array_flip($colOf);
            $extra = [];
            foreach ($labels as $idx => $label) {
                if (isset($mappedIdx[$idx])) {
                    continue;
                }
                $v = SimpleXlsxReader::text($cells[$idx] ?? null);
                if ($v !== '') {
                    $extra[] = ['label' => mb_substr($label, 0, 100), 'value' => mb_substr($v, 0, 500)];
                }
            }
            $row['extra_attributes'] = $extra ?: null;

            $out[] = $row;
        }

        if ($errors) {
            $total = count($errors);
            $errors = array_slice($errors, 0, self::MAX_ERRORS);
            if ($total > self::MAX_ERRORS) {
                $errors[] = '... dan ' . ($total - self::MAX_ERRORS) . ' baris bermasalah lainnya.';
            }
            throw new XlsxException($errors);
        }
        if ($out === []) {
            throw new XlsxException(['Tidak ada baris data titik di bawah judul kolom.']);
        }

        return ['rows' => $out, 'swapped' => $swapped];
    }

    /** Angka bulat/desimal; terima "1.200", "Rp 4.800.000", "12,5". Kosong = null. */
    private function numberField(mixed $raw, string $text, string $label, array &$err, bool $decimal): int|float|null
    {
        if ($text === '') {
            return null;
        }
        if (is_int($raw) || is_float($raw)) {
            $v = (float) $raw;
        } else {
            $s = preg_replace('/^rp\.?\s*/i', '', $text) ?? '';
            $s = str_replace(' ', '', $s);
            if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) {        // 4.800.000 atau 1.200,5
                $s = str_replace(['.', ','], ['', '.'], $s);
            } elseif (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $s)) {   // 4,800,000
                $s = str_replace(',', '', $s);
            } else {
                $s = str_replace(',', '.', $s);
            }
            if (! is_numeric($s)) {
                $err[] = "{$label} harus angka (isi: \"{$text}\")";
                return null;
            }
            $v = (float) $s;
        }
        if ($v < 0) {
            $err[] = "{$label} tidak boleh negatif";
            return null;
        }

        return $decimal ? round($v, 2) : (int) round($v);
    }

    private function toInt(mixed $v): ?int
    {
        if (is_int($v)) {
            return $v;
        }
        if (is_float($v) && floor($v) === $v) {
            return (int) $v;
        }
        $s = trim((string) $v);

        return preg_match('/^-?\d+$/', $s) ? (int) $s : null;
    }

    private function toFloat(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return is_finite((float) $v) ? (float) $v : null;
        }
        $s = str_replace(',', '.', trim((string) $v));

        return is_numeric($s) ? (float) $s : null;
    }
}