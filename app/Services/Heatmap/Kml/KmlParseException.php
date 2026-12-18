<?php

namespace App\Services\Heatmap\Kml;

use RuntimeException;

/** Kesalahan isi/struktur file KML. Berisi daftar pesan yang bisa ditindaklanjuti. */
class KmlParseException extends RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(private array $errors)
    {
        parent::__construct($errors[0] ?? 'File KML tidak valid.');
    }

    /** @return list<string> */
    public function errors(): array
    {
        return $this->errors;
    }
}