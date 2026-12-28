<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->boolean('storefront_enabled')
                ->default(false)
                ->after('is_active');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_public')
                ->default(false)
                ->after('is_active');

            $table->index(['business_id', 'is_public']);
        });

        Schema::table('product_variations', function (Blueprint $table) {
            $table->boolean('is_public')
                ->default(false)
                ->after('is_active');

            $table->index(['business_id', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::table('product_variations', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'is_public']);
            $table->dropColumn('is_public');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'is_public']);
            $table->dropColumn('is_public');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn('storefront_enabled');
        });
    }
};
