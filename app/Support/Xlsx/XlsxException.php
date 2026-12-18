<?php

namespace App\Support\Xlsx;

use RuntimeException;

/** Kesalahan membaca file / isi Excel. Berisi daftar pesan yang bisa ditindaklanjuti. */
class XlsxException extends RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(private array $errors)
    {
        parent::__construct($errors[0] ?? 'File Excel tidak valid.');
    }

    /** @return list<string> */
    public function errors(): array
    {
        return $this->errors;
    }
}