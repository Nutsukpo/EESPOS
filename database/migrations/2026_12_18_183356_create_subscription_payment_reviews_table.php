<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payment_reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subscription_payment_id')
                ->constrained('subscription_payments')
                ->restrictOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->enum('decision', ['approved', 'rejected']);

            $table->text('reason')->nullable();

            // Preserve the payment status before and after this review.
            $table->string('previous_status', 30);
            $table->string('new_status', 30);

            $table->timestamp('reviewed_at');

            $table->timestamps();

            $table->index(
                ['subscription_payment_id', 'reviewed_at'],
                'spr_payment_reviewed_idx'
            );

            $table->index(
                ['reviewed_by', 'reviewed_at'],
                'spr_reviewer_reviewed_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payment_reviews');
    }
};
