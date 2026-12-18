<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->unique()->after('name');
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->string('role', 20)->default('dealer')->index()->after('phone');
            // Relasi ke tabel dealers ditambahkan di tahap Data Wilayah.
            $table->unsignedBigInteger('dealer_id')->nullable()->index()->after('role');
            $table->boolean('is_active')->default(true)->after('dealer_id');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });

        // Email opsional sesuai BRD (Master Role: Email opsional).
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'phone', 'role', 'dealer_id', 'is_active', 'last_login_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};