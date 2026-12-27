<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();

            $table->string('name', 100);
            $table->string('slug', 120);
            $table->text('description')->nullable();

            $table->enum('billing_interval', ['monthly', 'yearly']);
            $table->decimal('price', 15, 4);
            $table->string('currency', 3)->default('GHS');

            $table->unsignedSmallInteger('trial_days')->default(0);

            // Configurable plan features and usage limits.
            $table->json('features')->nullable();
            $table->json('limits')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->unique(
                ['slug', 'currency', 'billing_interval'],
                'subscription_plans_slug_currency_interval_unique'
            );

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
