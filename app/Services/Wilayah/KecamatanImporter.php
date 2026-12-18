<?php

namespace App\Services\Wilayah;

use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\MarketReference;
use App\Support\Xlsx\SimpleXlsxReader;
use App\Support\Xlsx\XlsxException;
use Illuminate\Support\Facades\DB;

/**
 * Impor Data Kecamatan dari Excel.
 * - Kunci: Nama Kecamatan + kabupaten (dari "Kode Kota" atau "Nama Kab/Kota").
 * - Kecamatan baru ditambahkan, yang sudah ada diperbarui kolom market-nya (bila diisi).
 * - Tidak ada yang dihapus. Satu baris salah = seluruh file ditolak.
 */
class KecamatanImporter
{
    public const HEADERS = ['Nama Kecamatan', 'Kode Kota', 'Nama Kab/Kota', 'Economic Driven', 'Jenis Motor', 'Jenis Pekerjaan', 'Fincoy'];

    private const COLUMNS = [
        'name' => ['nama_kecamatan', 'kecamatan', 'nama'],
        'code' => ['kode_kota', 'kode_kab_kota', 'kode_kabupaten', 'kode'],
        'kabupaten' => ['nama_kab_kota', 'kabupaten_kota', 'kab_kota', 'kabupaten', 'kota'],
        'economic_driven_id' => ['economic_driven'],
        'jenis_motor_id' => ['jenis_motor'],
        'jenis_pekerjaan_id' => ['jenis_pekerjaan'],
        'fincoy_id' => ['fincoy'],
    ];

    private const MAX_ERRORS = 20;

    /** @return array{created: int, updated: int, unchanged: int} */
    public function import(string $path): array
    {
        $rows = (new SimpleXlsxReader())->readFirstSheet($path);
        if ($rows === []) {
            throw new XlsxException(['Sheet pertama kosong.']);
        }

        $headerRow = array_key_first($rows);
        $colOf = $this->mapColumns($rows[$headerRow]);
        unset($rows[$headerRow]);

        if (! isset($colOf['name'])) {
            throw new XlsxException(['Kolom "Nama Kecamatan" tidak ditemukan di baris pertama. Gunakan tombol Template.']);
        }
        if (! isset($colOf['code']) && ! isset($colOf['kabupaten'])) {
            throw new XlsxException(['Kolom "Kode Kota" atau "Nama Kab/Kota" wajib ada di baris pertama.']);
        }

        $kabByCode = Kabupaten::query()->pluck('id', 'code')->all();
        $kabByName = $this->kabupatenNameMap();
        $market = $this->marketMap();

        $records = [];
        $seen = [];
        $errors = [];

        foreach ($rows as $rowNumber => $cells) {
            $get = fn (string $f) => isset($colOf[$f]) ? SimpleXlsxReader::text($cells[$colOf[$f]] ?? null) : '';

            if (implode('', array_map(fn ($v) => SimpleXlsxReader::text($v), $cells)) === '') {
                continue; // baris kosong
            }

            $rowErrors = [];
            $name = Kecamatan::normalizeName($get('name'));
            if ($name === '') {
                $rowErrors[] = 'Nama Kecamatan kosong';
            } elseif (mb_strlen($name) > 100) {
                $rowErrors[] = 'Nama Kecamatan lebih dari 100 karakter';
            }

            $kabId = null;
            $code = preg_replace('/\D+/', '', $get('code')) ?? '';
            if ($code !== '') {
                $kabId = $kabByCode[$code] ?? null;
                if (! $kabId) {
                    $rowErrors[] = "Kode Kota {$code} tidak terdaftar di Data Kabupaten";
                }
            } else {
                $kabText = $get('kabupaten');
                $kabId = $kabByName[$this->normKab($kabText)] ?? null;
                if (! $kabId) {
                    $rowErrors[] = $kabText === ''
                        ? 'Kode Kota / Nama Kab/Kota kosong'
                        : "Kab/Kota \"{$kabText}\" tidak dikenali (isi Kode Kota agar pasti)";
                }
            }

            $values = [];
            foreach (['economic_driven_id' => 'economic_driven', 'jenis_motor_id' => 'jenis_motor', 'jenis_pekerjaan_id' => 'jenis_pekerjaan', 'fincoy_id' => 'fincoy'] as $field => $type) {
                $text = $get($field);
                if ($text === '') {
                    continue; // kosong = tidak diubah
                }
                $id = $market[$type][mb_strtolower($text)] ?? null;
                if (! $id) {
                    $rowErrors[] = "\"{$text}\" tidak ada di Data Market " . str_replace('_', ' ', ucwords($type, '_'));
                } else {
                    $values[$field] = $id;
                }
            }

            if ($kabId && $name !== '') {
                $key = $kabId . '|' . $name;
                if (isset($seen[$key])) {
                    $rowErrors[] = "duplikat dengan baris {$seen[$key]}";
                }
                $seen[$key] = $rowNumber;
            }

            if ($rowErrors) {
                $errors[] = "Baris {$rowNumber}: " . implode('; ', $rowErrors) . '.';
                continue;
            }

            $records[] = ['kabupaten_id' => $kabId, 'name' => $name, 'values' => $values];
        }

        if ($errors) {
            $total = count($errors);
            $errors = array_slice($errors, 0, self::MAX_ERRORS);
            if ($total > self::MAX_ERRORS) {
                $errors[] = '... dan ' . ($total - self::MAX_ERRORS) . ' baris bermasalah lainnya.';
            }
            throw new XlsxException($errors);
        }
        if ($records === []) {
            throw new XlsxException(['Tidak ada baris data di bawah judul kolom.']);
        }

        return DB::transaction(function () use ($records) {
            $created = $updated = $unchanged = 0;
            foreach ($records as $r) {
                $kec = Kecamatan::firstOrNew(['kabupaten_id' => $r['kabupaten_id'], 'name' => $r['name']]);
                $isNew = ! $kec->exists;
                $kec->fill($r['values']);

                if ($isNew) {
                    $kec->save();
                    $created++;
                } elseif ($kec->isDirty()) {
                    $kec->save();
                    $updated++;
                } else {
                    $unchanged++;
                }
            }

            return compact('created', 'updated', 'unchanged');
        });
    }

    /** Baris untuk file template: data kecamatan saat ini, siap diedit lalu diunggah kembali. */
    public function templateRows(): array
    {
        return Kecamatan::query()
            ->with(['kabupaten', 'economicDriven', 'jenisMotor', 'jenisPekerjaan', 'fincoy'])
            ->get()
            ->sortBy(fn ($k) => $k->kabupaten->code . '|' . $k->name)
            ->map(fn ($k) => [
                $k->name, $k->kabupaten->code, $k->kabupaten->display_name,
                $k->economicDriven?->name, $k->jenisMotor?->name, $k->jenisPekerjaan?->name, $k->fincoy?->name,
            ])
            ->values()
            ->all();
    }

    private function mapColumns(array $header): array
    {
        $byNorm = [];
        foreach ($header as $idx => $label) {
            $byNorm[SimpleXlsxReader::normKey((string) $label)] ??= $idx;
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

        return $colOf;
    }

    /** "Kab Serang", "Kab. Serang", "Kabupaten Serang", "Kota Serang", "Pandeglang" → id. */
    private function kabupatenNameMap(): array
    {
        $kabs = Kabupaten::query()->get();
        $map = [];
        $plainCount = $kabs->countBy(fn ($k) => $this->normKab($k->name));

        foreach ($kabs as $k) {
            $prefixes = $k->type === 'kota' ? ['kota'] : ['kab', 'kabupaten'];
            foreach ($prefixes as $p) {
                $map[$this->normKab("{$p} {$k->name}")] = $k->id;
            }
            if ($plainCount[$this->normKab($k->name)] === 1) {
                $map[$this->normKab($k->name)] = $k->id; // nama tanpa awalan hanya bila tidak ambigu
            }
        }

        return $map;
    }

    private function normKab(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace('.', ' ', mb_strtolower($s))) ?? '');
    }

    /** ['economic_driven' => ['industri pengolahan' => id, ...], ...] */
    private function marketMap(): array
    {
        $map = [];
        foreach (MarketReference::query()->get(['id', 'type', 'name']) as $m) {
            $map[$m->type->value][mb_strtolower($m->name)] = $m->id;
        }

        return $map;
    }
}