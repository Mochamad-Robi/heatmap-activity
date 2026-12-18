<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Sengaja tidak membuat user (tidak ada password bawaan).
     * Akun Super Admin dibuat dengan: php artisan user:super-admin <username>
     */
    public function run(): void
    {
        $this->call([
            WilayahSeeder::class,
            MarketReferenceSeeder::class,
            AreaCategorySeeder::class,
        ]);
    }
}