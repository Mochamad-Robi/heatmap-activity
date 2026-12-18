<?php

namespace App\Services\Heatmap\Kml;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Membaca file KML (ekstensi .kml atau .xml) menjadi wilayah + GeoJSON.
 *
 * - DOCTYPE/ENTITY ditolak, tanpa akses jaringan (LIBXML_NONET), styleUrl eksternal diabaikan.
 * - Identitas: Uniq (tanpa beda huruf besar/kecil) bila ada, kalau tidak kecamatan + kabupaten.
 *   Uniq sama tapi nama berbeda = error (tidak digabung diam-diam).
 * - Atribut: ExtendedData/Data, SchemaData/SimpleData, lalu tabel HTML di description. Disimpan sebagai teks.
 * - Kategori: atribut Kategori bila ada; kalau tidak, nama Placemark (dicocokkan ke master saat impor).
 * - Geometri: semua Polygon (termasuk MultiGeometry), lubang dipertahankan, [lon, lat],
 *   cincin yang belum tertutup ditutup otomatis, minimal 4 posisi.
 * - Warna KML (aabbggrr) dibaca sebagai cadangan; alfa diabaikan; warna valid pertama per wilayah.
 */
class KmlParser
{
    private const KEY_ALIASES = [
        'uniq' => ['uniq', 'uniq_id', 'uniqid', 'id_uniq', 'unique_id'],
        'kecamatan' => ['kecamatan', 'kec', 'nama_kecamatan', 'nm_kecamatan', 'wadmkc'],
        'kabupaten' => ['kabupaten', 'kab', 'kabupaten_kota', 'kab_kota', 'kota', 'nama_kabupaten', 'wadmkk'],
        'category' => ['kategori', 'kategori_pasar', 'category', 'klasifikasi', 'kategori_area'],
        'market_share' => ['market_share', 'marketshare', 'ms', 'share'],
        'volume' => ['volume', 'vol', 'volume_penjualan', 'avg_vol_market'],
    ];

    private const MAX_ERRORS = 20;
    private const MAX_ATTRIBUTES = 60;
    private const MAX_VALUE_LENGTH = 500;

    private int $coordinateCount = 0;

    /** @var list<string> */
    private array $errors = [];

    public function __construct(
        private int $maxPlacemarks = 5000,
        private int $maxCoordinates = 1000000,
    ) {
    }

    public static function fromConfig(): self
    {
        return new self((int) config('heatmap.max_placemarks', 5000), (int) config('heatmap.max_coordinates', 1000000));
    }

    public function parseFile(string $path): ParsedKml
    {
        $content = @file_get_contents($path);
        if ($content === false || trim($content) === '') {
            throw new KmlParseException(['File kosong atau tidak bisa dibaca.']);
        }

        return $this->parseString($content);
    }

    public function parseString(string $content): ParsedKml
    {
        $this->coordinateCount = 0;
        $this->errors = [];

        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $content)) {
            throw new KmlParseException(['File berisi DOCTYPE/ENTITY yang tidak diizinkan demi keamanan. Ekspor ulang KML tanpa DOCTYPE.']);
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $loaded = $dom->loadXML($content, LIBXML_NONET | LIBXML_COMPACT);
        $xmlErrors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            $first = $xmlErrors[0] ?? null;
            $detail = $first ? sprintf(' (baris %d: %s)', $first->line, trim($first->message)) : '';
            throw new KmlParseException(["File rusak atau bukan XML yang valid{$detail}."]);
        }

        $root = $dom->documentElement;
        if (! $root || strtolower($root->localName) !== 'kml') {
            throw new KmlParseException(['Struktur file bukan KML: elemen akar harus <kml>.']);
        }

        $xp = new DOMXPath($dom);
        [$styleColors, $styleMaps] = $this->collectStyles($xp);

        $placemarks = $xp->query("//*[local-name()='Placemark']");
        if ($placemarks->length === 0) {
            throw new KmlParseException(['File KML tidak memiliki Placemark.']);
        }
        if ($placemarks->length > $this->maxPlacemarks) {
            throw new KmlParseException([sprintf('File terlalu kompleks: %d Placemark (batas %d).', $placemarks->length, $this->maxPlacemarks)]);
        }

        $regions = [];
        $nameIndex = [];
        $skipped = 0;
        $polygonTotal = 0;

        foreach ($placemarks as $i => $pm) {
            /** @var DOMElement $pm */
            $name = $this->childText($xp, $pm, 'name');
            $label = sprintf('Placemark #%d%s', $i + 1, $name !== null ? ' "' . mb_substr($name, 0, 60) . '"' : '');

            $polygons = $this->readPolygons($xp, $pm, $label);
            if ($polygons === []) {
                $skipped++;
                continue;
            }

            [$attributes, $lookup] = $this->readAttributes($xp, $pm);

            $kecamatan = $this->pick($lookup, 'kecamatan');
            $kabupaten = $this->pick($lookup, 'kabupaten');
            $uniq = $this->pick($lookup, 'uniq');

            if ($kecamatan === null) {
                $this->errors[] = "{$label}: atribut Kecamatan tidak ditemukan, wilayah tidak bisa diidentifikasi.";
                continue;
            }

            $key = $uniq !== null
                ? 'uniq:' . $this->norm($uniq)
                : 'kk:' . $this->norm($kabupaten ?? '') . '|' . $this->norm($kecamatan);

            $category = $this->pick($lookup, 'category') ?? ($name !== null ? trim($name) : null);
            $color = $this->resolveColor($xp, $pm, $styleColors, $styleMaps);

            if (isset($regions[$key])) {
                $existing = $regions[$key];
                if ($this->norm($existing['kecamatan']) !== $this->norm($kecamatan)
                    || $this->norm($existing['kabupaten'] ?? '') !== $this->norm($kabupaten ?? '')) {
                    $this->errors[] = sprintf(
                        '%s: Uniq "%s" sudah dipakai untuk %s, tetapi fitur ini %s. Identitas ambigu, perbaiki data sumber.',
                        $label, $uniq, $this->describe($existing['kecamatan'], $existing['kabupaten']), $this->describe($kecamatan, $kabupaten)
                    );
                    continue;
                }

                $regions[$key]['polygons'] = array_merge($existing['polygons'], $polygons);
                $regions[$key]['category'] ??= $category;
                $regions[$key]['market_share'] ??= $this->pick($lookup, 'market_share');
                $regions[$key]['volume'] ??= $this->pick($lookup, 'volume');
                $regions[$key]['color'] ??= $color;
                $regions[$key]['attributes'] = $this->mergeAttributes($existing['attributes'], $attributes);
            } else {
                $regions[$key] = [
                    'key' => $key,
                    'source_uniq' => $uniq,
                    'kecamatan' => $kecamatan,
                    'kabupaten' => $kabupaten,
                    'category' => $category,
                    'market_share' => $this->pick($lookup, 'market_share'),
                    'volume' => $this->pick($lookup, 'volume'),
                    'attributes' => $attributes,
                    'polygons' => $polygons,
                    'color' => $color,
                ];
                $nameIndex[$this->norm($kabupaten ?? '') . '|' . $this->norm($kecamatan)][$key] = true;
            }

            $polygonTotal += count($polygons);
        }

        // Wilayah yang sama namanya tetapi sebagian punya Uniq dan sebagian tidak = ambigu.
        foreach ($nameIndex as $keys) {
            $keys = array_keys($keys);
            $hasUniq = array_filter($keys, fn ($k) => str_starts_with($k, 'uniq:'));
            $hasName = array_filter($keys, fn ($k) => str_starts_with($k, 'kk:'));
            if ($hasUniq && $hasName) {
                $r = $regions[reset($hasName)];
                $this->errors[] = sprintf(
                    'Wilayah %s muncul dengan dan tanpa Uniq. Lengkapi Uniq di semua fiturnya.',
                    $this->describe($r['kecamatan'], $r['kabupaten'])
                );
            }
        }

        if ($this->errors !== []) {
            $total = count($this->errors);
            $shown = array_slice($this->errors, 0, self::MAX_ERRORS);
            if ($total > self::MAX_ERRORS) {
                $shown[] = sprintf('... dan %d masalah lain.', $total - self::MAX_ERRORS);
            }
            throw new KmlParseException($shown);
        }

        if ($regions === []) {
            throw new KmlParseException(['Tidak ada poligon yang bisa dibaca di file ini.']);
        }

        $out = [];
        foreach ($regions as $r) {
            $polys = $r['polygons'];
            $out[] = [
                'key' => $r['key'],
                'source_uniq' => $r['source_uniq'],
                'kecamatan' => $r['kecamatan'],
                'kabupaten' => $r['kabupaten'],
                'category' => $r['category'],
                'market_share' => $r['market_share'],
                'volume' => $r['volume'],
                'attributes' => $r['attributes'],
                'geometry' => count($polys) === 1
                    ? ['type' => 'Polygon', 'coordinates' => $polys[0]]
                    : ['type' => 'MultiPolygon', 'coordinates' => $polys],
                'polygon_count' => count($polys),
                'color' => $r['color'],
            ];
        }

        return new ParsedKml($out, $placemarks->length, $polygonTotal, $skipped);
    }

    /** Ubah warna KML aabbggrr (atau bbggrr) menjadi #RRGGBB. Alfa diabaikan. */
    public static function kmlColorToHex(?string $kml): ?string
    {
        $c = ltrim(trim((string) $kml), '#');

        if (preg_match('/^[0-9a-f]{8}$/i', $c)) {
            $c = substr($c, 2);
        } elseif (! preg_match('/^[0-9a-f]{6}$/i', $c)) {
            return null;
        }

        return strtoupper('#' . substr($c, 4, 2) . substr($c, 2, 2) . substr($c, 0, 2));
    }

    // ---------------------------------------------------------------- geometri

    private function readPolygons(DOMXPath $xp, DOMElement $pm, string $label): array
    {
        $result = [];

        foreach ($xp->query(".//*[local-name()='Polygon']", $pm) as $pi => $poly) {
            $ctx = sprintf('%s, poligon ke-%d', $label, $pi + 1);
            $outer = $xp->query("./*[local-name()='outerBoundaryIs']/*[local-name()='LinearRing']/*[local-name()='coordinates']", $poly);

            if ($outer->length !== 1) {
                $this->errors[] = "{$ctx}: batas luar (outerBoundaryIs) tidak ditemukan atau lebih dari satu.";
                continue;
            }

            $ring = $this->parseRing($outer->item(0)->textContent, "{$ctx} (batas luar)");
            if ($ring === null) {
                continue;
            }

            $rings = [$ring];
            $inners = $xp->query("./*[local-name()='innerBoundaryIs']/*[local-name()='LinearRing']/*[local-name()='coordinates']", $poly);
            foreach ($inners as $hi => $inner) {
                $hole = $this->parseRing($inner->textContent, sprintf('%s (lubang ke-%d)', $ctx, $hi + 1));
                if ($hole !== null) {
                    $rings[] = $hole;
                }
            }

            $result[] = $rings;
        }

        return $result;
    }

    private function parseRing(string $text, string $ctx): ?array
    {
        $tokens = preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $ring = [];

        foreach ($tokens as $token) {
            $parts = explode(',', $token);
            if (count($parts) < 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
                $this->errors[] = sprintf('%s: koordinat tidak valid "%s".', $ctx, mb_substr($token, 0, 40));
                return null;
            }

            $lon = (float) $parts[0];
            $lat = (float) $parts[1];
            if (! is_finite($lon) || ! is_finite($lat) || $lon < -180 || $lon > 180 || $lat < -90 || $lat > 90) {
                $this->errors[] = sprintf('%s: koordinat di luar rentang (lon %s, lat %s).', $ctx, $parts[0], $parts[1]);
                return null;
            }

            if (++$this->coordinateCount > $this->maxCoordinates) {
                throw new KmlParseException([sprintf(
                    'File terlalu kompleks: lebih dari %s titik koordinat.', number_format($this->maxCoordinates, 0, ',', '.')
                )]);
            }

            $ring[] = [$lon, $lat];
        }

        if ($ring !== [] && $ring[0] !== $ring[count($ring) - 1]) {
            $ring[] = $ring[0]; // tutup cincin otomatis
        }

        if (count($ring) < 4) {
            $this->errors[] = "{$ctx}: cincin poligon kurang dari 4 posisi.";
            return null;
        }

        return $ring;
    }

    // ---------------------------------------------------------------- atribut

    private function readAttributes(DOMXPath $xp, DOMElement $pm): array
    {
        $list = [];
        $lookup = [];

        $add = function (string $label, ?string $value) use (&$list, &$lookup) {
            $label = $this->cleanText($label);
            $value = $this->cleanText((string) $value);
            $norm = $this->normKey($label);
            if ($norm === '' || isset($lookup[$norm]) || count($list) >= self::MAX_ATTRIBUTES) {
                return;
            }
            $lookup[$norm] = $value;
            $list[] = ['label' => mb_substr($label, 0, 100), 'value' => mb_substr($value, 0, self::MAX_VALUE_LENGTH)];
        };

        foreach ($xp->query(".//*[local-name()='ExtendedData']//*[local-name()='Data'][@name]", $pm) as $d) {
            $add($d->getAttribute('name'), $xp->query("./*[local-name()='value']", $d)->item(0)?->textContent);
        }
        foreach ($xp->query(".//*[local-name()='ExtendedData']//*[local-name()='SimpleData'][@name]", $pm) as $d) {
            $add($d->getAttribute('name'), $d->textContent);
        }

        $description = $this->childText($xp, $pm, 'description');
        if ($description !== null) {
            foreach ($this->parseDescriptionTable($description) as [$k, $v]) {
                $add($k, $v);
            }
        }

        return [$list, $lookup];
    }

    /** Ambil pasangan kunci-nilai dari baris tabel HTML 2 kolom. HTML tidak pernah dirender. */
    private function parseDescriptionTable(string $html): array
    {
        if (stripos($html, '<td') === false && stripos($html, '<th') === false) {
            return [];
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $rows = [];
        foreach ($doc->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    $cells[] = $cell->textContent;
                }
            }
            if (count($cells) === 2) {
                $rows[] = [$cells[0], $cells[1]];
            }
        }

        return $rows;
    }

    private function mergeAttributes(array $a, array $b): array
    {
        $seen = [];
        foreach ($a as $item) {
            $seen[$this->normKey($item['label'])] = true;
        }
        foreach ($b as $item) {
            if (! isset($seen[$this->normKey($item['label'])]) && count($a) < self::MAX_ATTRIBUTES) {
                $a[] = $item;
            }
        }

        return $a;
    }

    private function pick(array $lookup, string $field): ?string
    {
        foreach (self::KEY_ALIASES[$field] as $alias) {
            if (isset($lookup[$alias]) && $lookup[$alias] !== '') {
                return mb_substr($lookup[$alias], 0, $field === 'uniq' ? 150 : 255);
            }
        }

        return null;
    }

    // ---------------------------------------------------------------- warna

    private function collectStyles(DOMXPath $xp): array
    {
        $colors = [];
        foreach ($xp->query("//*[local-name()='Style'][@id]") as $style) {
            $colors[$style->getAttribute('id')] = $this->polyColorOf($xp, $style);
        }

        $maps = [];
        foreach ($xp->query("//*[local-name()='StyleMap'][@id]") as $map) {
            foreach ($xp->query("./*[local-name()='Pair']", $map) as $pair) {
                $key = trim((string) $xp->query("./*[local-name()='key']", $pair)->item(0)?->textContent);
                $url = trim((string) $xp->query("./*[local-name()='styleUrl']", $pair)->item(0)?->textContent);
                if ($key === 'normal' && str_starts_with($url, '#')) {
                    $maps[$map->getAttribute('id')] = substr($url, 1);
                }
            }
        }

        return [$colors, $maps];
    }

    private function resolveColor(DOMXPath $xp, DOMElement $pm, array $colors, array $maps): ?string
    {
        $inline = $xp->query("./*[local-name()='Style']", $pm)->item(0);
        if ($inline instanceof DOMElement && ($c = $this->polyColorOf($xp, $inline)) !== null) {
            return $c;
        }

        $url = trim((string) $xp->query("./*[local-name()='styleUrl']", $pm)->item(0)?->textContent);
        if (! str_starts_with($url, '#')) {
            return null; // styleUrl eksternal tidak dibuka
        }

        $id = substr($url, 1);
        if (isset($maps[$id])) {
            $id = $maps[$id];
        }

        return $colors[$id] ?? null;
    }

    private function polyColorOf(DOMXPath $xp, DOMElement $style): ?string
    {
        $node = $xp->query("./*[local-name()='PolyStyle']/*[local-name()='color']", $style)->item(0);

        return $node ? self::kmlColorToHex($node->textContent) : null;
    }

    // ---------------------------------------------------------------- util

    private function childText(DOMXPath $xp, DOMElement $el, string $local): ?string
    {
        $node = $xp->query("./*[local-name()='{$local}']", $el)->item(0);
        $text = $node ? trim($node->textContent) : '';

        return $text === '' ? null : $text;
    }

    private function cleanText(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    }

    private function normKey(string $label): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', mb_strtolower($label)) ?? '', '_');
    }

    private function norm(string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s) ?? ''));
    }

    private function describe(string $kec, ?string $kab): string
    {
        return $kab ? "{$kec} ({$kab})" : $kec;
    }
}