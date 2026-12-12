<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hosted_sites', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedBigInteger('owner_id');
            $table->string('name');
            $table->string('email');
            $table->string('hostname');
            $table->string('status', 12)->default('inactive');
            $table->string('interval', 8)->default('monthly');
            $table->unsignedBigInteger('revision')->default(0);
            $table->unsignedBigInteger('delivered_revision')->default(0);
            $table->ulid('checkout_key')->nullable()->unique();
            $table->timestamp('checkout_expires_at')->nullable();
            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_subscription_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('hosting_handoffs', function (Blueprint $table): void {
            $table->string('token_hash', 64)->primary();
            $table->foreignUlid('site_id')->constrained('hosted_sites')->cascadeOnDelete();
            $table->timestamp('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosting_handoffs');
        Schema::dropIfExists('hosted_sites');
    }
};
