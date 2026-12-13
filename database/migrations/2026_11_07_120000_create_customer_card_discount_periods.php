<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customer_card_discount_periods')) {
            Schema::create('customer_card_discount_periods', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_card_id')->constrained('customer_cards')->cascadeOnDelete();
                $table->date('start_date');
                $table->date('end_date')->nullable();
                $table->string('type');
                $table->decimal('value', 10, 2)->nullable();
                $table->text('rules')->nullable();
                $table->text('products')->nullable();
                $table->timestamps();
            });
        } elseif (!Schema::hasColumns('customer_card_discount_periods', ['id', 'customer_card_id', 'start_date', 'end_date', 'type', 'value', 'rules', 'products', 'created_at', 'updated_at'])
            || DB::table('customer_card_discount_periods')->exists()) {
            throw new RuntimeException('The existing customer_card_discount_periods table is incompatible or contains data.');
        }

        $index = DB::select('SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
            ['customer_card_discount_periods', 'card_discount_period_dates_idx']);
        if (!$index) {
            Schema::table('customer_card_discount_periods', function (Blueprint $table) {
                $table->index(['customer_card_id', 'start_date', 'end_date'], 'card_discount_period_dates_idx');
            });
        }

        DB::transaction(function () {
            DB::table('customer_cards')->orderBy('id')->chunkById(100, function ($cards) {
                foreach ($cards as $card) {
                    $rules = $card->rules ? json_decode($card->rules, true, 512, JSON_THROW_ON_ERROR) : [];
                    foreach (['product_types' => ['customer_card_product_type_rules', 'product_type_id'], 'categories' => ['customer_card_product_group_rules', 'product_group_id']] as $section => [$table, $column]) {
                        if (!array_key_exists($section, $rules)) {
                            $rules[$section] = DB::table($table)->where('customer_card_id', $card->id)->get()
                                ->map(fn ($rule) => ['id' => $rule->$column, 'type' => 'percent', 'value' => $rule->percent])->all();
                        }
                    }
                    $discountRules = array_intersect_key($rules, array_flip(['product_types', 'categories', 'services', 'scrap_gold', 'scrap_silver']));
                    $products = DB::table('customer_card_inventory')->where('customer_card_id', $card->id)->pluck('inventory_id')->all();
                    DB::table('customer_card_discount_periods')->insert([
                        'customer_card_id' => $card->id,
                        'start_date' => $card->start_date,
                        'end_date' => $card->end_date,
                        'type' => $card->type,
                        'value' => $card->value,
                        'rules' => json_encode($discountRules, JSON_THROW_ON_ERROR),
                        'products' => json_encode($products, JSON_THROW_ON_ERROR),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_card_discount_periods');
    }
};