<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_card_point_transactions', function (Blueprint $table) {
            $table->string('source', 20)->default('sale')->after('type');
            $table->string('note', 255)->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('customer_card_point_transactions', function (Blueprint $table) {
            $table->dropColumn(['source', 'note']);
        });
    }
};