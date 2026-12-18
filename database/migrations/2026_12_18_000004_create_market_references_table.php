<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu tabel untuk 4 tab Data Market: economic_driven, jenis_motor, jenis_pekerjaan, fincoy.
        Schema::create('market_references', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index();
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['type', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_references');
    }
};