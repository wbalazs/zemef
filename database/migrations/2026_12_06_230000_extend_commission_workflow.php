<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commission_campaigns', function (Blueprint $table) {
            $table->enum('duration_type', ['permanent', 'periodic'])->default('periodic')->after('name');
            $table->boolean('applies_to_all_businesses')->default(false)->after('campaign_type');
        });

        Schema::table('commission_rules', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->after('rule_type');
        });

        Schema::table('employee_commissions', function (Blueprint $table) {
            $table->date('calculation_period_start')->nullable()->after('commission_date');
            $table->date('calculation_period_end')->nullable()->after('calculation_period_start');
            $table->index(
                ['commission_campaign_id', 'calculation_period_start', 'calculation_period_end'],
                'idx_emp_comm_calculation_period'
            );
        });
    }

    public function down(): void
    {
        Schema::table('employee_commissions', function (Blueprint $table) {
            $table->dropIndex('idx_emp_comm_calculation_period');
            $table->dropColumn(['calculation_period_start', 'calculation_period_end']);
        });

        Schema::table('commission_rules', function (Blueprint $table) {
            $table->dropColumn('category_id');
        });

        Schema::table('commission_campaigns', function (Blueprint $table) {
            $table->dropColumn(['duration_type', 'applies_to_all_businesses']);
        });
    }
};
