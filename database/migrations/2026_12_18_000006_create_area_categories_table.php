<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Master kategori wilayah + warna poligon (tab Data Poligon). */
    public function up(): void
    {
        Schema::create('area_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->char('color', 7);                       // #RRGGBB
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('area_categories');
    }
};