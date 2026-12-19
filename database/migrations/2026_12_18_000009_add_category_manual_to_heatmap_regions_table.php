<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kategori kecamatan yang diubah manual dari peta (tidak ditimpa saat KML bulan itu diimpor ulang). */
    public function up(): void
    {
        Schema::table('heatmap_regions', function (Blueprint $table) {
            $table->boolean('category_manual')->default(false)->after('area_category_id');
            $table->foreignId('category_updated_by')->nullable()->after('category_manual')->constrained('users')->nullOnDelete();
            $table->timestamp('category_updated_at')->nullable()->after('category_updated_by');
        });
    }

    public function down(): void
    {
        Schema::table('heatmap_regions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_updated_by');
            $table->dropColumn(['category_manual', 'category_updated_at']);
        });
    }
};