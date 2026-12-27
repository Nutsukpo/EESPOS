<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_subscriptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('subscription_plan_id')
                ->nullable()
                ->constrained('subscription_plans')
                ->nullOnDelete();

            $table->string('plan_name', 100);
            $table->string('status', 30)->default('pending');

            // Snapshot the agreed price so future plan edits
            // do not change an existing subscription.
            $table->decimal('price', 15, 4);
            $table->string('currency', 3)->default('GHS');
            $table->string('billing_interval', 20);

            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('current_period_starts_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('next_billing_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();

            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            $table->json('features_snapshot')->nullable();
            $table->json('limits_snapshot')->nullable();

            $table->timestamps();

            $table->index(['business_id', 'status']);
            $table->index(['status', 'next_billing_at']);
            $table->index(['status', 'grace_ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_subscriptions');
    }
};
