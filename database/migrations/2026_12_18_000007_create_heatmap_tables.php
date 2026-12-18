<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu peta heatmap (impor KML) per bulan-tahun.
        Schema::create('heatmap_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->date('data_date');
            $table->string('source_filename');
            $table->unsignedInteger('region_count')->default(0);
            $table->unsignedInteger('polygon_count')->default(0);
            $table->unsignedInteger('matched_count')->default(0);   // wilayah yang cocok dengan master Kecamatan
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();

            $table->unique(['year', 'month']);
        });

        Schema::create('heatmap_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('heatmap_periods')->cascadeOnDelete();
            $table->string('region_key', 191);                  // identitas stabil dari KML (Uniq / kecamatan+kabupaten)
            $table->foreignId('kecamatan_id')->nullable()->constrained('kecamatans')->nullOnDelete();
            $table->foreignId('area_category_id')->nullable()->constrained('area_categories')->nullOnDelete();
            $table->string('source_uniq', 191)->nullable();
            $table->string('kecamatan_name');                   // nama sesuai KML
            $table->string('kabupaten_name')->nullable();
            $table->string('category_name', 100)->nullable();   // kategori sesuai KML
            $table->string('market_share', 100)->nullable();
            $table->string('volume', 100)->nullable();
            $table->json('extra_attributes')->nullable();
            $table->longText('geometry');                       // GeoJSON Polygon/MultiPolygon [lon, lat]
            $table->unsignedInteger('polygon_count')->default(1);
            $table->char('kml_color', 7)->nullable();           // warna asli di KML (cadangan)
            $table->char('color_override', 7)->nullable();      // warna manual per bulan (Dashboard)
            $table->foreignId('color_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('color_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['period_id', 'region_key']);
            $table->index(['period_id', 'kecamatan_id']);
            $table->index(['period_id', 'area_category_id']);
        });

        // Bandingkan region_key persis (huruf besar/kecil sudah dinormalisasi parser).
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE heatmap_regions MODIFY region_key VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('heatmap_regions');
        Schema::dropIfExists('heatmap_periods');
    }
};