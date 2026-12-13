<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('loyalty_card_number', 12)->nullable()->unique();
            $table->string('loyalty_card_code', 20)->nullable()->unique();
        });

        DB::table('customers')->orderBy('customer_id')->chunkById(500, function ($customers) {
            foreach ($customers as $customer) {
                DB::table('customers')->where('customer_id', $customer->customer_id)->update([
                    'loyalty_card_number' => (string) random_int(100000000000, 999999999999),
                    'loyalty_card_code' => strtoupper(Str::random(20)),
                ]);
            }
        }, 'customer_id');
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['loyalty_card_number']);
            $table->dropUnique(['loyalty_card_code']);
            $table->dropColumn(['loyalty_card_number', 'loyalty_card_code']);
        });
    }
};