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
        Schema::table('hosted_sites', function (Blueprint $table) {
            $table->string('managed_domain', 253)->nullable()->unique();
            $table->string('cloudflare_zone_id', 32)->nullable()->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hosted_sites', function (Blueprint $table) {
            $table->dropUnique(['managed_domain']);
            $table->dropUnique(['cloudflare_zone_id']);
            $table->dropColumn(['managed_domain', 'cloudflare_zone_id']);
        });
    }
};
