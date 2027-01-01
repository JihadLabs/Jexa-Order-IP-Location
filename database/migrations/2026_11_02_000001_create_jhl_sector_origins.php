<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('jhl_sector_origins')) return;
        Schema::create('jhl_sector_origins', function (Blueprint $t): void {
            $t->string('sector', 64); $t->string('order_key', 128);
            $t->primary(['sector', 'order_key']);
            $t->string('ip',45)->nullable()->index(); $t->string('ip_source',32);
            $t->string('lookup_status',32); $t->string('country_code',2)->nullable();
            $t->string('country_name',100)->nullable(); $t->string('region',160)->nullable();
            $t->string('city',160)->nullable(); $t->string('database_release',20)->nullable();
            $t->timestamp('recorded_at')->nullable(); $t->timestamp('location_checked_at')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('jhl_sector_origins'); }
};
