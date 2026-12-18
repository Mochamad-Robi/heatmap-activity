<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Titik event BTL Honda & Yamaha (menu Mapping Location Event, BRD 8.6). */
    public function up(): void
    {
        Schema::create('btl_events', function (Blueprint $table) {
            $table->id();
            $table->string('brand', 10);                         // honda | yamaha
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('event_type', 30);                    // App\Enums\EventType
            $table->string('event_name');
            $table->string('sub_category', 100)->nullable();
            $table->string('dealer_code', 20)->nullable();
            $table->string('dealer_name')->nullable();
            $table->foreignId('dealer_id')->nullable()->constrained('dealers')->nullOnDelete();
            $table->string('integrated_btl', 100)->nullable();
            $table->string('duration', 50)->nullable();
            $table->string('loc_status', 100)->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->string('kabupaten_name')->nullable();        // sesuai Excel
            $table->string('kecamatan_name')->nullable();        // sesuai Excel
            $table->string('kelurahan')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('coordinates_swapped')->default(false);
            $table->unsignedInteger('visitors')->nullable();     // Jumlah Pengunjung
            $table->unsignedInteger('spk')->nullable();          // Jumlah Penjualan (SPK)
            $table->unsignedInteger('riding_test')->nullable();
            $table->unsignedInteger('unit_entry')->nullable();
            $table->unsignedInteger('pit')->nullable();
            $table->unsignedInteger('mekanik')->nullable();
            $table->unsignedBigInteger('event_cost')->nullable();
            $table->string('category_market', 100)->nullable();  // sesuai Excel
            $table->decimal('avg_vol_market', 14, 2)->nullable();
            $table->string('market_share', 50)->nullable();
            $table->string('density', 50)->nullable();
            $table->unsignedInteger('prospek')->nullable();
            $table->unsignedInteger('deal')->nullable();
            // Hasil pencocokan lokasi ke Data Heatmap bulan yang sama (titik di dalam poligon).
            $table->foreignId('kecamatan_id')->nullable()->constrained('kecamatans')->nullOnDelete();
            $table->foreignId('area_category_id')->nullable()->constrained('area_categories')->nullOnDelete();
            $table->string('location_source', 10)->nullable();   // poligon | nama | null
            $table->json('extra_attributes')->nullable();
            $table->string('source', 10)->default('import');     // import | manual
            $table->string('source_filename')->nullable();
            $table->unsignedInteger('source_row')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['brand', 'year', 'month']);
            $table->index(['year', 'month', 'kecamatan_id']);
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('btl_events');
    }
};