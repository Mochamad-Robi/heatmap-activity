<?php

namespace App\Services\Heatmap;

use RuntimeException;

/** Impor ditolak karena aturan bisnis (konfirmasi ganti periode, versi usang, bentrok). */
class HeatmapImportException extends RuntimeException
{
}