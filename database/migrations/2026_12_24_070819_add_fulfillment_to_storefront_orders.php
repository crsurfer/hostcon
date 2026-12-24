<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('storefront_orders', function (Blueprint $table): void {
            $table->foreignUlid('hosted_site_id')->nullable()->unique()->constrained('hosted_sites')->nullOnDelete();
            $table->string('subscription_status', 24)->nullable();
            $table->timestamp('subscription_check_at')->nullable()->index();
            $table->timestamp('registration_due_at')->nullable()->index();
            $table->unsignedSmallInteger('registration_attempts')->default(0);
        });

        $sandbox = DB::table('storefront_orders')->where('status', 'paid')->where('stripe_session_id', 'like', 'cs_test_%');
        (clone $sandbox)->update(['domain_expires_at' => null]);
        (clone $sandbox)->whereNotNull('stripe_subscription_id')->update(['subscription_check_at' => now()]);
        (clone $sandbox)->whereNotNull('registrar_domain')
            ->whereIn('domain_settings->state', ['submitting', 'registering', 'updating', 'sync', 'registered'])
            ->update(['registration_due_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('storefront_orders', function (Blueprint $table): void {
            $table->dropForeign(['hosted_site_id']);
            $table->dropUnique(['hosted_site_id']);
            $table->dropIndex(['registration_due_at']);
            $table->dropIndex(['subscription_check_at']);
            $table->dropColumn(['subscription_check_at', 'hosted_site_id', 'subscription_status', 'registration_due_at', 'registration_attempts']);
        });
    }
};
