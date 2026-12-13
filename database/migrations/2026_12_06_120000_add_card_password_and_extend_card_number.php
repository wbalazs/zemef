<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE customers MODIFY loyalty_card_number VARCHAR(13) NULL');

        Schema::table('customers', function (Blueprint $table) {
            $table->string('card_password')->nullable()->after('loyalty_card_code');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('card_password');
        });

        DB::statement('ALTER TABLE customers MODIFY loyalty_card_number VARCHAR(12) NULL');
    }
};
