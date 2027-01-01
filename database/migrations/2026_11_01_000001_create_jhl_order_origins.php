<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('jhl_order_origins')) {
            return;
        }
        Schema::create('jhl_order_origins', function (Blueprint $table): void {
            $table->unsignedBigInteger('order_id')->primary();
            $table->string('ip', 45)->nullable()->index();
            $table->string('ip_source', 32);
            $table->string('lookup_status', 32);
            $table->string('country_code', 2)->nullable();
            $table->string('country_name', 100)->nullable();
            $table->string('region', 160)->nullable();
            $table->string('city', 160)->nullable();
            $table->string('database_release', 20)->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamp('location_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jhl_order_origins');
    }
};
