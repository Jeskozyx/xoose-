<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('app_builds', function (Blueprint $table) {
            $table->string('execution_mode', 16)->default('async')->after('format');
            $table->boolean('clean_build')->default(false)->after('execution_mode');
            $table->boolean('cache_hit')->nullable()->after('clean_build');
            $table->string('cache_key', 120)->nullable()->after('cache_hit');
            $table->unsignedBigInteger('analysis_duration_ms')->nullable()->after('cache_key');
            $table->unsignedBigInteger('packaging_duration_ms')->nullable()->after('analysis_duration_ms');
            $table->unsignedBigInteger('total_duration_ms')->nullable()->after('packaging_duration_ms');
            $table->unsignedBigInteger('artifact_size_bytes')->nullable()->after('total_duration_ms');
            $table->json('telemetry')->nullable()->after('artifact_size_bytes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('app_builds', function (Blueprint $table) {
            $table->dropColumn([
                'execution_mode',
                'clean_build',
                'cache_hit',
                'cache_key',
                'analysis_duration_ms',
                'packaging_duration_ms',
                'total_duration_ms',
                'artifact_size_bytes',
                'telemetry',
            ]);
        });
    }
};
