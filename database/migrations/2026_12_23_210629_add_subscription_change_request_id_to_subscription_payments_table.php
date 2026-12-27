<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->foreignId('subscription_change_request_id')
                ->nullable()
                ->after('business_subscription_id')
                ->constrained('subscription_change_requests')
                ->restrictOnDelete();

            $table->index(
                ['subscription_change_request_id', 'status'],
                'subscription_payments_change_request_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropIndex('subscription_payments_change_request_status_idx');
            $table->dropConstrainedForeignId('subscription_change_request_id');
        });
    }
};
