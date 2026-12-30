<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('plan')->default('free')->after('password');
            $table->string('billing_provider')->nullable()->after('plan');
            $table->string('billing_customer_id')->nullable()->after('billing_provider');
            $table->string('billing_subscription_id')->nullable()->after('billing_customer_id');
            $table->timestamp('plan_renews_at')->nullable()->after('billing_subscription_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'plan',
                'billing_provider',
                'billing_customer_id',
                'billing_subscription_id',
                'plan_renews_at',
            ]);
        });
    }
};
