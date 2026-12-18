<?php

namespace App\Support\Xlsx;

use DOMDocument;
use DOMElement;
use ZipArchive;

/**
 * Pembaca .xlsx ringan (sheet pertama saja) tanpa paket tambahan.
 * Aman: batas ukuran hasil ekstrak, tolak DOCTYPE/ENTITY, tanpa akses jaringan.
 */
class SimpleXlsxReader
{
    public function __construct(
        private int $maxUncompressedBytes = 50_000_000,
        private int $maxRows = 10000,
    ) {
    }

    /**
     * @return array<int, array<int, string|int|float|bool|null>>  [nomorBarisExcel => [indeksKolom0 => nilai]]
     */
    public function readFirstSheet(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new XlsxException(['Ekstensi PHP "zip" belum aktif. Aktifkan lewat Laragon: Menu → PHP → Extensions → zip.']);
        }

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new XlsxException(['File bukan .xlsx yang valid atau rusak. Simpan ulang dari Excel sebagai "Excel Workbook (*.xlsx)".']);
        }

        try {
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $total += (int) ($zip->statIndex($i)['size'] ?? 0);
            }
            if ($total > $this->maxUncompressedBytes) {
                throw new XlsxException(['Isi file .xlsx terlalu besar setelah diekstrak.']);
            }

            $sheetPath = $this->firstSheetPath($zip);
            $shared = $this->sharedStrings($zip);

            return $this->rows($this->loadXml($zip, $sheetPath, true), $shared);
        } finally {
            $zip->close();
        }
    }

    private function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = $this->loadXml($zip, 'xl/workbook.xml', true);
        $sheet = $workbook->getElementsByTagNameNS('*', 'sheet')->item(0);
        if (! $sheet instanceof DOMElement) {
            throw new XlsxException(['Workbook tidak memiliki sheet.']);
        }

        $relId = null;
        foreach ($sheet->attributes as $attr) {
            if ($attr->localName === 'id' && $attr->namespaceURI !== null) {
                $relId = $attr->value;
            }
        }

        $rels = $this->loadXml($zip, 'xl/_rels/workbook.xml.rels', false);
        if ($relId !== null && $rels !== null) {
            foreach ($rels->getElementsByTagNameNS('*', 'Relationship') as $rel) {
                if ($rel->getAttribute('Id') === $relId) {
                    $target = ltrim($rel->getAttribute('Target'), '/');
                    $path = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    if (! str_contains($path, '..')) {
                        return $path;
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /** @return list<string> */
    private function sharedStrings(ZipArchive $zip): array
    {
        $doc = $this->loadXml($zip, 'xl/sharedStrings.xml', false);
        if ($doc === null) {
            return [];
        }

        $out = [];
        foreach ($doc->getElementsByTagNameNS('*', 'si') as $si) {
            $text = '';
            foreach ($si->getElementsByTagNameNS('*', 't') as $t) {
                if ($t->parentNode instanceof DOMElement && $t->parentNode->localName === 'rPh') {
                    continue; // teks fonetik, bukan isi sel
                }
                $text .= $t->textContent;
            }
            $out[] = $text;
        }

        return $out;
    }

    private function rows(DOMDocument $sheet, array $shared): array
    {
        $rows = [];
        $count = 0;

        foreach ($sheet->getElementsByTagNameNS('*', 'row') as $position => $row) {
            /** @var DOMElement $row */
            $rowNumber = (int) ($row->getAttribute('r') ?: $position + 1);
            $cells = [];
            $col = 0;

            foreach ($row->childNodes as $c) {
                if (! $c instanceof DOMElement || $c->localName !== 'c') {
                    continue;
                }
                $ref = $c->getAttribute('r');
                $col = $ref !== '' ? $this->columnIndex($ref) : $col;
                $cells[$col] = $this->cellValue($c, $shared);
                $col++;
            }

            if ($cells !== []) {
                if (++$count > $this->maxRows + 1) {
                    throw new XlsxException([sprintf('File terlalu besar: lebih dari %d baris data.', $this->maxRows)]);
                }
                $rows[$rowNumber] = $cells;
            }
        }

        return $rows;
    }

    private function cellValue(DOMElement $c, array $shared): string|int|float|bool|null
    {
        $type = $c->getAttribute('t');

        if ($type === 'inlineStr') {
            $text = '';
            foreach ($c->getElementsByTagNameNS('*', 't') as $t) {
                $text .= $t->textContent;
            }
            return $text;
        }

        $v = null;
        foreach ($c->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'v') {
                $v = $child->textContent;
            }
        }
        if ($v === null) {
            return null;
        }

        return match ($type) {
            's' => $shared[(int) $v] ?? '',
            'str', 'e' => $v,
            'b' => $v === '1',
            default => is_numeric($v)
                ? (preg_match('/^-?\d+$/', $v) ? (int) $v : (float) $v)
                : $v,
        };
    }

    private function columnIndex(string $ref): int
    {
        $letters = strtoupper(preg_replace('/[^A-Za-z]/', '', $ref) ?? '');
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return max(0, $n - 1);
    }

    private function loadXml(ZipArchive $zip, string $name, bool $required): ?DOMDocument
    {
        $content = $zip->getFromName($name);
        if ($content === false) {
            if ($required) {
                throw new XlsxException(['Struktur .xlsx tidak lengkap (' . $name . ' tidak ditemukan).']);
            }
            return null;
        }

        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $content)) {
            throw new XlsxException(['File .xlsx berisi DOCTYPE/ENTITY yang tidak diizinkan.']);
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($content, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $ok) {
            throw new XlsxException(['File .xlsx rusak (' . $name . ' tidak bisa dibaca).']);
        }

        return $doc;
    }

    /** Ubah judul kolom jadi kunci sederhana: "Loc. Latitude" → "loc_latitude". */
    public static function normKey(string $label): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', mb_strtolower(trim($label))) ?? '', '_');
    }

    /** Teks sel yang sudah dirapikan (spasi tunggal, tanpa karakter kontrol). */
    public static function text(mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        if (is_bool($v)) {
            return $v ? 'TRUE' : 'FALSE';
        }
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $v) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    }
}