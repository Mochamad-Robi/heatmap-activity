<?php

namespace Database\Seeders;

use App\Models\AreaCategory;
use Illuminate\Database\Seeder;

/** Kategori wilayah bawaan BRD. Aman dijalankan berulang (warna yang sudah diubah admin tidak ditimpa). */
class AreaCategorySeeder extends Seeder
{
    private const DATA = [
        ['Champion', '#16A34A'],
        ['Challenging', '#EAB308'],
        ['Rising Force', '#2563EB'],
        ['Weak', '#DC2626'],
    ];

    public function run(): void
    {
        foreach (self::DATA as $i => [$name, $color]) {
            AreaCategory::firstOrCreate(['name' => $name], ['color' => $color, 'sort_order' => $i + 1]);
        }

        $this->command?->info('Kategori wilayah: ' . AreaCategory::count() . ' kategori.');
    }
}