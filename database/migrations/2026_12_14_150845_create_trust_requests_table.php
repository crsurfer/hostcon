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
        Schema::create('trust_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('category', 16);
            $table->text('email');
            $table->text('message');
            $table->timestamp('created_at');
            $table->timestamp('reviewed_at')->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trust_requests');
    }
};
