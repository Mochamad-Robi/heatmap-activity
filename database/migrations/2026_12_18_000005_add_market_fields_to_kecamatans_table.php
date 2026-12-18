<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Data market dominan per kecamatan (ditampilkan di Dashboard saat kecamatan dipilih). */
    public function up(): void
    {
        Schema::table('kecamatans', function (Blueprint $table) {
            $table->foreignId('economic_driven_id')->nullable()->after('name')->constrained('market_references')->nullOnDelete();
            $table->foreignId('jenis_motor_id')->nullable()->after('economic_driven_id')->constrained('market_references')->nullOnDelete();
            $table->foreignId('jenis_pekerjaan_id')->nullable()->after('jenis_motor_id')->constrained('market_references')->nullOnDelete();
            $table->foreignId('fincoy_id')->nullable()->after('jenis_pekerjaan_id')->constrained('market_references')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kecamatans', function (Blueprint $table) {
            foreach (['economic_driven_id', 'jenis_motor_id', 'jenis_pekerjaan_id', 'fincoy_id'] as $col) {
                $table->dropConstrainedForeignId($col);
            }
        });
    }
};