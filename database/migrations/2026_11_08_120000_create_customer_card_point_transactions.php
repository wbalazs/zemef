<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('temp_sales', 'customer_card_id')) {
            Schema::table('temp_sales', function (Blueprint $table) {
                $table->unsignedBigInteger('customer_card_id')->nullable()->index();
            });
        }

        Schema::create('customer_card_point_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_card_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('temp_sale_id')->nullable();
            $table->unsignedBigInteger('source_transaction_id')->nullable();
            $table->enum('type', ['earned', 'redeemed', 'expired']);
            $table->decimal('points', 12, 2);
            $table->date('expires_at')->nullable();
            $table->timestamps();
            $table->index(['customer_card_id', 'customer_id', 'expires_at'], 'card_points_balance_idx');
            $table->index(['temp_sale_id', 'customer_card_id', 'type'], 'card_points_sale_type_idx');
            $table->index(['source_transaction_id', 'type'], 'card_points_use_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_card_point_transactions');
    }
};