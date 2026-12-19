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
        Schema::table('storefront_orders', function (Blueprint $table) {
            $table->foreignId('domain_owner_id')->nullable()->constrained('users');
            $table->string('registrar_domain', 253)->nullable()->unique();
            $table->json('domain_settings')->nullable();
        });

        Schema::create('sandbox_domain_access', function (Blueprint $table) {
            $table->foreignUlid('order_id')->constrained('storefront_orders')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 12);
            $table->timestamp('expires_at')->nullable();
            $table->primary(['order_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sandbox_domain_access');
        Schema::table('storefront_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('domain_owner_id');
            $table->dropUnique(['registrar_domain']);
            $table->dropColumn(['registrar_domain', 'domain_settings']);
        });
    }
};
