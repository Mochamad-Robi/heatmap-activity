<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AreaCategory extends Model
{
    protected $fillable = ['name', 'color', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** Warna teks yang terbaca di atas warna kategori (hitam untuk warna terang, putih untuk gelap). */
    public function textColor(): string
    {
        return self::contrastText($this->color);
    }

    public static function contrastText(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return '#FFFFFF';
        }
        [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.6 ? '#1E293B' : '#FFFFFF';
    }
}