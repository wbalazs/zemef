<?php

namespace Tests\Unit;

use App\Models\CustomerCard\CustomerCard;
use App\Models\CustomerCard\CustomerCardDiscountPeriod;
use Tests\TestCase;

class CustomerCardTest extends TestCase
{
    public function test_card_without_end_date_remains_valid(): void
    {
        $card = new CustomerCard(['is_active' => true, 'start_date' => today()->subDay(), 'end_date' => null]);

        $this->assertTrue($card->isValidFor());
        $this->assertTrue($card->is_currently_active);
    }

    public function test_card_is_valid_on_its_last_day_but_not_afterwards(): void
    {
        $card = new CustomerCard(['is_active' => true, 'start_date' => today()->subDay(), 'end_date' => today()]);

        $this->assertTrue($card->isValidFor(null, null, today()->endOfDay()));
        $this->assertFalse($card->isValidFor(null, null, today()->addDay()));
    }

    public function test_mixed_rules_use_real_inventory_type_and_category_ids(): void
    {
        $card = new CustomerCard(['is_active' => true, 'start_date' => today()->subDay(), 'type' => 'percent', 'value' => 2,
            'rules' => ['product_types' => [['id' => 7, 'type' => 'price', 'value' => 1200]],
                'categories' => [['id' => 3, 'type' => 'percent', 'value' => 10]]]]);
        $card->setRelation('discountPeriods', collect([new CustomerCardDiscountPeriod(['start_date' => today()->subDay(), 'type' => 'percent', 'value' => 2, 'rules' => $card->rules])]));
        $product = new \App\Models\Inventory(['price' => 10000, 'termek_tipus_id' => 7]);
        $product->item_data = ['category_id' => 3];
        $this->assertEquals(2400, $card->calculateDiscount($product, 2));
        $product->termek_tipus_id = 8;
        $this->assertEquals(2000, $card->calculateDiscount($product, 2));
        $product->price = 100;
        $product->termek_tipus_id = 7;
        $this->assertEquals(200, $card->calculateDiscount($product, 2));
    }

    public function test_purchase_band_points_and_scrap_bonus(): void
    {
        $card = new CustomerCard(['is_active' => true, 'start_date' => today()->subDay(),
            'rules' => ['purchase_min' => 1000001, 'purchase_max' => 3000000, 'point_amount' => 10000, 'point_value' => 1,
                'scrap_gold' => ['type' => 'percent', 'value' => 5], 'scrap_silver' => ['type' => 'price', 'value' => 150],
                'services' => [['id' => 1, 'type' => 'percent', 'value' => 10]]]]);
            $card->setRelation('discountPeriods', collect([new CustomerCardDiscountPeriod(['start_date' => today()->subDay(), 'rules' => $card->rules])]));
        $this->assertFalse($card->qualifiesForPurchaseTotal(1000000));
        $this->assertTrue($card->qualifiesForPurchaseTotal(1000001));
        $this->assertTrue($card->qualifiesForPurchaseTotal(3000000));
        $this->assertFalse($card->qualifiesForPurchaseTotal(3000001));
        $this->assertEquals(2, $card->calculatePoints(25000));
        $this->assertEquals(1000, $card->calculateScrapBonus('gold', 10000, 2));
        $this->assertEquals(300, $card->calculateScrapBonus('silver', 200, 2));
        $this->assertEquals(100, $card->calculateServiceDiscount(1, 1000));
    }

    public function test_latest_matching_period_wins_and_gaps_have_no_discount(): void
    {
        $card = new CustomerCard(['is_active' => true, 'start_date' => '2026-10-01']);
        $first = new CustomerCardDiscountPeriod(['start_date' => '2026-10-01', 'end_date' => '2026-11-30']);
        $first->id = 1;
        $second = new CustomerCardDiscountPeriod(['start_date' => '2026-11-15', 'end_date' => '2026-12-31']);
        $second->id = 2;
        $latest = new CustomerCardDiscountPeriod(['start_date' => '2026-11-15', 'end_date' => '2026-11-20']);
        $latest->id = 3;
        $card->setRelation('discountPeriods', collect([$first, $second, $latest]));

        $this->assertSame($first, $card->activeDiscountPeriod('2026-10-01'));
        $this->assertSame($latest, $card->activeDiscountPeriod('2026-11-20'));
        $this->assertSame($second, $card->activeDiscountPeriod('2026-12-31'));
        $this->assertNull($card->activeDiscountPeriod('2027-01-01'));
    }

    public function test_product_item_discount_uses_only_products_from_the_active_period(): void
    {
        $card = new CustomerCard(['is_active' => true, 'start_date' => today()->subDay()]);
        $card->setRelation('discountPeriods', collect([new CustomerCardDiscountPeriod([
            'start_date' => today(), 'type' => 'product_item', 'products' => [42],
        ])]));
        $product = new \App\Models\Inventory(['price' => 1000]);
        $product->inventory_id = 42;
        $this->assertEquals(2000, $card->calculateDiscount($product, 2));
        $product->inventory_id = 43;
        $this->assertEquals(0, $card->calculateDiscount($product, 2));
        $card->is_active = false;
        $product->inventory_id = 42;
        $this->assertEquals(0, $card->calculateDiscount($product, 2));
    }
}