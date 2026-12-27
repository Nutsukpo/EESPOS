<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('business_subscription_id')
                ->constrained('business_subscriptions')
                ->restrictOnDelete();

            $table->decimal('amount', 15, 4);
            $table->string('currency', 3)->default('GHS');

            $table->string('payment_method', 40);
            $table->string('provider', 100)->nullable();

            // User-submitted or gateway transaction reference.
            $table->string('reference', 150)->nullable();

            $table->string('status', 30)->default('pending');

            // Private storage path for manual payment evidence.
            $table->string('proof_of_payment_path')->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            // Gateway verification metadata.
            $table->string('gateway_transaction_id', 150)->nullable();
            $table->json('gateway_response')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['business_id', 'status']);
            $table->index(['business_subscription_id', 'status']);
            $table->index(['status', 'submitted_at']);
            $table->unique(
                ['business_id', 'reference'],
                'subscription_payments_business_reference_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
