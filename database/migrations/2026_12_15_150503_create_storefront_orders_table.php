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
        Schema::create('storefront_orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained();
            $table->string('domain', 253);
            $table->unsignedInteger('domain_cents');
            $table->unsignedInteger('renewal_cents');
            $table->string('interval', 8);
            $table->unsignedInteger('hosting_cents');
            $table->unsignedInteger('hosting_renewal_cents');
            $table->unsignedInteger('total_cents');
            $table->string('status', 12)->default('pending');
            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_subscription_id')->nullable()->unique();
            $table->timestamp('checkout_expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('domain_expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('storefront_orders');
    }
};
