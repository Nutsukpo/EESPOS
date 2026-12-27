<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addStaffReference(
            'platform_audit_logs',
            'platform_staff_id',
            'platform_audit_staff_fk'
        );

        $this->addStaffReference(
            'billing_audit_logs',
            'platform_staff_id',
            'billing_audit_staff_fk'
        );

        $this->addStaffReference(
            'subscription_payment_reviews',
            'reviewed_by_platform_staff_id',
            'spr_staff_reviewer_fk'
        );
    }

    private function addStaffReference(
        string $tableName,
        string $columnName,
        string $foreignKeyName
    ): void {
        if (!Schema::hasColumn($tableName, $columnName)) {
            Schema::table($tableName, function (Blueprint $table) use ($columnName) {
                $table->unsignedBigInteger($columnName)->nullable();
            });
        }

        $foreignKeys = Schema::getForeignKeys($tableName);

        foreach ($foreignKeys as $foreignKey) {
            if (
                in_array($columnName, $foreignKey['columns'] ?? [], true)
                && ($foreignKey['foreign_table'] ?? null) === 'platform_staff'
            ) {
                return;
            }
        }

        Schema::table($tableName, function (Blueprint $table) use ($columnName, $foreignKeyName) {
            $table->foreign($columnName, $foreignKeyName)
                ->references('id')
                ->on('platform_staff')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payment_reviews', function (Blueprint $table) {
            $table->dropForeign('spr_staff_reviewer_fk');
            $table->dropColumn('reviewed_by_platform_staff_id');
        });

        Schema::table('billing_audit_logs', function (Blueprint $table) {
            $table->dropForeign('billing_audit_staff_fk');
            $table->dropColumn('platform_staff_id');
        });

        Schema::table('platform_audit_logs', function (Blueprint $table) {
            $table->dropForeign('platform_audit_staff_fk');
            $table->dropColumn('platform_staff_id');
        });
    }
};
