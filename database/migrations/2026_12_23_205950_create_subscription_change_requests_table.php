<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('subscription_change_requests')) {
            Schema::create('subscription_change_requests', function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('business_id');
                $table->unsignedBigInteger('current_subscription_id')->nullable();
                $table->unsignedBigInteger('requested_plan_id')->nullable();

                $table->string('plan_name', 100);
                $table->decimal('price', 15, 4);
                $table->string('currency', 3);
                $table->string('billing_interval', 20);
                $table->json('features_snapshot')->nullable();
                $table->json('limits_snapshot')->nullable();

                $table->string('status', 30)->default('pending_review');

                $table->unsignedBigInteger('reviewed_by_platform_staff_id')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_reason')->nullable();

                $table->unsignedBigInteger('resulting_subscription_id')->nullable();

                $table->timestamp('completed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();

                $table->timestamps();

                $table->index(['business_id', 'status'], 'scr_business_status_idx');
                $table->index(['status', 'created_at'], 'scr_status_created_idx');
                $table->index(
                    ['reviewed_by_platform_staff_id', 'reviewed_at'],
                    'scr_reviewer_reviewed_idx'
                );
            });
        }

        // Inspect existing constraints so a partially completed migration
        // can safely continue without duplicating foreign keys.
        $existingForeignKeys = Schema::getForeignKeys('subscription_change_requests');

        $existingColumns = [];
        foreach ($existingForeignKeys as $foreignKey) {
            foreach ($foreignKey['columns'] as $column) {
                $existingColumns[] = $column;
            }
        }

        Schema::table('subscription_change_requests', function (Blueprint $table) use ($existingColumns) {
            if (!in_array('business_id', $existingColumns, true)) {
                $table->foreign('business_id', 'scr_business_fk')
                    ->references('id')->on('businesses')
                    ->restrictOnDelete();
            }

            if (!in_array('current_subscription_id', $existingColumns, true)) {
                $table->foreign('current_subscription_id', 'scr_current_sub_fk')
                    ->references('id')->on('business_subscriptions')
                    ->nullOnDelete();
            }

            if (!in_array('requested_plan_id', $existingColumns, true)) {
                $table->foreign('requested_plan_id', 'scr_plan_fk')
                    ->references('id')->on('subscription_plans')
                    ->nullOnDelete();
            }

            if (!in_array('reviewed_by_platform_staff_id', $existingColumns, true)) {
                $table->foreign('reviewed_by_platform_staff_id', 'scr_reviewer_fk')
                    ->references('id')->on('platform_staff')
                    ->nullOnDelete();
            }

            if (!in_array('resulting_subscription_id', $existingColumns, true)) {
                $table->foreign('resulting_subscription_id', 'scr_result_sub_fk')
                    ->references('id')->on('business_subscriptions')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_change_requests');
    }
};
