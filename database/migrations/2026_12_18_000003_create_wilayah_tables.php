<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kabupatens', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();               // kode BPS, mis. 3601
            $table->string('type', 10);                         // kabupaten | kota
            $table->string('name', 100);                        // mis. Pandeglang
            $table->unsignedBigInteger('umr')->nullable();      // Rupiah
            $table->decimal('target_market_share', 5, 2)->nullable(); // persen
            $table->timestamps();

            $table->unique(['type', 'name']);
        });

        Schema::create('kecamatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kabupaten_id')->constrained('kabupatens')->restrictOnDelete();
            $table->string('name', 100);
            $table->timestamps();

            $table->unique(['kabupaten_id', 'name']);           // nama sama boleh di kabupaten berbeda
        });

        Schema::create('dealers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();   // Dealer Code dari Automatic BTL
            $table->string('name', 150)->unique();
            $table->foreignId('kabupaten_id')->constrained('kabupatens')->restrictOnDelete();
            $table->foreignId('kecamatan_id')->nullable()->constrained('kecamatans')->nullOnDelete();
            $table->timestamps();
        });

        // Relasi user → dealer (kolom sudah dibuat di migration akun).
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('dealer_id')->references('id')->on('dealers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['dealer_id']);
        });
        Schema::dropIfExists('dealers');
        Schema::dropIfExists('kecamatans');
        Schema::dropIfExists('kabupatens');
    }
};