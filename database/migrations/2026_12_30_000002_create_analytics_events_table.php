<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('companies', 'ga4_measurement_id')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('ga4_measurement_id', 40)->nullable()->after('invoice_prefix');
            });
        }

        if (!Schema::hasTable('analytics_events')) {
            Schema::create('analytics_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('event_name', 50)->index();
                $table->string('path', 255)->nullable();
                $table->string('referrer', 255)->nullable();
                $table->string('device_type', 20)->default('mobile');
                $table->string('session_hash', 64)->nullable()->index();
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');

        if (Schema::hasColumn('companies', 'ga4_measurement_id')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('ga4_measurement_id');
            });
        }
    }
};
