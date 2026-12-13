<?php

namespace Tests\Feature;

use App\Http\Controllers\CustomerCardController;
use App\Http\Controllers\SaleController;
use App\Models\Customer;
use App\Models\CustomerCard\CustomerCard;
use App\Models\CustomerCard\CustomerCardService;
use App\Models\ProductType;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerCardManagementTest extends TestCase
{
    private array $temporaryTables = [];
    private $dispatcher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dispatcher = Model::getEventDispatcher();
        Model::unsetEventDispatcher();
        foreach (['customers', 'customer_cards', 'customer_card_customer', 'customer_card_business', 'customer_card_inventory', 'temp_sales',
            'inventory', 'businesses', 'master_product_types', 'categories',
            (new CustomerCard())->productTypeRules()->getRelated()->getTable(),
            (new CustomerCard())->productGroupRules()->getRelated()->getTable()] as $table) {
            $columns = DB::select('SHOW COLUMNS FROM `' . $table . '`');
            $definitions = array_map(function ($column) {
                return '`' . $column->Field . '` ' . $column->Type
                    . (str_contains($column->Extra, 'auto_increment') ? ' NOT NULL AUTO_INCREMENT PRIMARY KEY' : ' NULL');
            }, $columns);
            DB::statement('CREATE TEMPORARY TABLE `' . $table . '` (' . implode(', ', $definitions) . ') ENGINE=InnoDB');
            $this->temporaryTables[] = $table;
        }
        if (!collect(DB::select('SHOW COLUMNS FROM temp_sales'))->contains('Field', 'customer_card_id')) {
            DB::statement('ALTER TABLE temp_sales ADD customer_card_id BIGINT UNSIGNED NULL');
        }
        DB::statement('CREATE TEMPORARY TABLE customer_card_services (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255), is_active BOOLEAN, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL)');
        $this->temporaryTables[] = 'customer_card_services';
        DB::statement('CREATE TEMPORARY TABLE customer_card_discount_periods (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_card_id BIGINT UNSIGNED, start_date DATE, end_date DATE NULL, type VARCHAR(30), value DECIMAL(10,2) NULL, rules TEXT NULL, products TEXT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL)');
        $this->temporaryTables[] = 'customer_card_discount_periods';
        DB::statement('CREATE TEMPORARY TABLE customer_card_point_transactions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_card_id BIGINT UNSIGNED, customer_id BIGINT UNSIGNED, temp_sale_id BIGINT UNSIGNED NULL, source_transaction_id BIGINT UNSIGNED NULL, type VARCHAR(20), source VARCHAR(20) NULL, note VARCHAR(255) NULL, points DECIMAL(12,2), expires_at DATE NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL)');
        $this->temporaryTables[] = 'customer_card_point_transactions';
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->name = 'Card Test';
        $user->setRelation('employee', null);
        $user->shouldReceive('hasPermission')->andReturn(true);
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->temporaryTables) as $table) {
            DB::statement('DROP TEMPORARY TABLE `' . $table . '`');
        }
        Model::setEventDispatcher($this->dispatcher);
        parent::tearDown();
    }

    private function card(string $code = 'BRONZE'): CustomerCard
    {
        return CustomerCard::create(['name' => $code, 'code' => $code, 'type' => 'percent', 'value' => 10,
            'start_date' => today()->subDay(), 'end_date' => null, 'is_active' => true]);
    }

    private function payload(): array
    {
        return ['name' => 'Bronz', 'code' => 'BRONZE', 'type' => 'percent', 'value' => 10,
            'start_date' => today()->toDateString(), 'end_date' => null, 'is_active' => 1,
            'rules' => ['purchase_min' => 1000001, 'purchase_max' => 3000000, 'redeem_percent' => 40,
                'point_amount' => 10000, 'point_value' => 1, 'tier_points' => 1000, 'point_expiry_months' => 12, 'inactivity_months' => 12,
                'scrap_gold' => ['type' => 'percent', 'value' => 5]]];
    }

    public function test_card_settings_round_trip_preserves_customers_when_not_submitted(): void
    {
        $customer = Customer::create(['name' => 'Customer One']);
        $type = ProductType::create(['name' => 'Arany nyaklánc', 'status' => 1]);
        $service = CustomerCardService::create(['name' => 'Ötvös munka', 'is_active' => true]);
        $data = $this->payload();
        $data['customers'] = [$customer->customer_id];
        $data['rules']['product_types'] = [['id' => $type->product_type_id, 'type' => 'price', 'value' => 1200]];
        $data['rules']['services'] = [['id' => $service->id, 'type' => 'percent', 'value' => 10]];
        $response = $this->post(route('customercard.store'), $data)->assertSessionHasNoErrors();
        $card = CustomerCard::firstOrFail();
        $response->assertRedirect(route('customercard.edit', $card));
        $this->assertNull($card->end_date);
        $this->assertEquals(1200, $card->rules['product_types'][0]['value']);
        $this->assertSame(1, $card->customers()->count());
        unset($data['customers'], $data['rules']['product_types']);
        $data['is_active'] = 0;
        $this->patch(route('customercard.update', $card), $data)->assertSessionHasNoErrors();
        $this->assertSame(1, $card->customers()->count());
        $this->assertFalse($card->fresh()->is_active);
        $this->assertSame([], $card->fresh()->rules['product_types']);
        $this->assertSame(12, $card->fresh()->rules['point_expiry_months']);
        $this->assertSame(12, $card->fresh()->rules['inactivity_months']);
        $this->assertSame(1000, $card->fresh()->rules['tier_points']);
    }

    public function test_point_expiry_and_inactivity_periods_require_positive_months(): void
    {
        $data = $this->payload();
        $data['rules']['point_expiry_months'] = 0;
        $data['rules']['inactivity_months'] = 1.5;

        $this->post(route('customercard.store'), $data)
            ->assertSessionHasErrors(['rules.point_expiry_months', 'rules.inactivity_months']);
        $this->assertSame(0, CustomerCard::count());
    }

    public function test_bulk_assignment_reclassifies_customer_and_is_idempotent(): void
    {
        $first = Customer::create(['name' => 'First']);
        $second = Customer::create(['name' => 'Second']);
        $bronze = $this->card();
        $silver = $this->card('SILVER');
        $silver->customers()->attach($first->customer_id);
        $data = ['customers' => [$first->customer_id, $second->customer_id], 'cards' => [$bronze->id], 'operation' => 'attach'];
        $this->post(route('customercard.assign'), $data)->assertSessionHasNoErrors();
        $this->post(route('customercard.assign'), $data)->assertSessionHasNoErrors();
        $this->assertSame(2, $bronze->customers()->count());
        $this->assertSame(0, $silver->customers()->count());
        $data['operation'] = 'detach';
        $this->post(route('customercard.assign'), $data)->assertSessionHasNoErrors();
        $this->assertSame(0, $bronze->customers()->count());
        $this->assertSame(0, $silver->customers()->count());
    }

    public function test_customer_filters_return_only_matching_customers(): void
    {
        $first = Customer::create(['name' => 'First']);
        $second = Customer::create(['name' => 'Second']);
        $card = $this->card();
        $card->customers()->attach($first->customer_id);
        $this->getJson(route('customercard.customer-search', ['card' => 'none']))->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.customer_id', $second->customer_id);
        $this->getJson(route('customercard.customer-search', ['card' => 'any']))->assertOk()->assertJsonPath('data.0.customer_id', $first->customer_id);
        $this->getJson(route('customercard.customer-search', ['card' => 'specific', 'card_ids' => [$card->id]]))->assertOk()->assertJsonPath('total', 1);
        $this->getJson(route('customercard.customer-search', ['search' => 'Second']))->assertOk()->assertJsonPath('total', 1);
    }

    public function test_assignments_filter_customer_status_and_card_number(): void
    {
        $active = Customer::create(['name' => 'Active', 'status' => 1]);
        $active->loyalty_card_number = '111111111111';
        $active->save();
        $inactive = Customer::create(['name' => 'Inactive', 'status' => 0]);
        $inactive->loyalty_card_number = '222222222222';
        $inactive->save();
        $card = $this->card();
        $card->customers()->attach([$active->customer_id, $inactive->customer_id]);

        $this->get(route('customercard.assignments', ['customer_status' => 'active', 'card_number' => '111']))
            ->assertOk()->assertViewHas('customers', fn ($customers) => $customers->total() === 1 && $customers->first()->customer_id === $active->customer_id)
            ->assertSee(route('customer.edit', $active->customer_id));
        $this->get(route('customercard.assignments', ['customer_status' => 'inactive']))
            ->assertOk()->assertViewHas('customers', fn ($customers) => $customers->total() === 1 && $customers->first()->customer_id === $inactive->customer_id);
    }

    public function test_customer_card_assignment_can_be_added_and_removed_from_profile(): void
    {
        $customer = Customer::create(['name' => 'Profile customer']);
        $card = $this->card();
        $this->post(route('customercard.customer-cards.attach', $customer), ['card_id' => $card->id])->assertRedirect(route('customer.edit', $customer));
        $this->post(route('customercard.customer-cards.attach', $customer), ['card_id' => $card->id])->assertRedirect(route('customer.edit', $customer));
        $this->assertSame(1, $customer->customerCards()->count());
        $this->delete(route('customercard.customer-cards.detach', [$customer, $card]))->assertRedirect(route('customer.edit', $customer));
        $this->assertSame(0, $customer->customerCards()->count());
    }

    public function test_customer_card_history_permission_allows_profile_assignment_without_card_management_permission(): void
    {
        $customer = Customer::create(['name' => 'Permissioned profile customer']);
        $card = $this->card();
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 4;
        $user->shouldReceive('hasPermission')
            ->with('editCardHistory', Customer::class)
            ->once()
            ->andReturnTrue();
        $this->actingAs($user);

        $this->post(route('customercard.customer-cards.attach', $customer), ['card_id' => $card->id])
            ->assertRedirect(route('customer.edit', $customer));

        $this->assertSame(1, $customer->customerCards()->count());
    }

    public function test_profile_card_history_changes_require_the_customer_card_history_permission(): void
    {
        $customer = Customer::create(['name' => 'Restricted profile customer']);
        $card = $this->card();
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 5;
        $user->shouldReceive('hasPermission')->andReturnFalse();
        $this->actingAs($user);

        $this->post(route('customercard.customer-cards.attach', $customer), ['card_id' => $card->id])
            ->assertForbidden();

        $this->assertSame(0, $customer->customerCards()->count());
    }

    public function test_invalid_values_and_duplicate_codes_are_rejected(): void
    {
        $this->card();
        $data = $this->payload();
        $data['rules']['purchase_max'] = 1;
        $data['rules']['scrap_gold']['value'] = 101;
        $data['customers'] = [999999999];
        $this->post(route('customercard.store'), $data)->assertSessionHasErrors(['code', 'rules.purchase_max', 'customers.0']);
        $this->assertSame(1, CustomerCard::count());
    }

    public function test_service_value_list_can_be_extended_and_deactivated(): void
    {
        $this->post(route('customercard.services.store'), ['name' => 'Fémjelzés'])->assertSessionHasNoErrors();
        $service = CustomerCardService::firstOrFail();
        $this->patch(route('customercard.services.update', $service), ['name' => 'Fémjelzés', 'is_active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($service->fresh()->is_active);
    }

    public function test_card_management_requires_permission(): void
    {
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 2;
        $user->shouldReceive('hasPermission')->andReturn(false);
        $this->actingAs($user);
        $this->get(route('customercard.index'))->assertForbidden();
        $this->post(route('customercard.assign'), [])->assertForbidden();
    }

    public function test_legacy_permissions_still_allow_card_management(): void
    {
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 3;
        $user->name = 'Legacy permission';
        $user->setRelation('employee', null);
        $user->shouldReceive('hasPermission')->withArgs(fn ($ability, $model) => $model === 'App\\Models\\CustomerCard')->andReturn(true);
        $user->shouldReceive('hasPermission')->withArgs(fn ($ability, $model) => $model !== 'App\\Models\\CustomerCard')->andReturn(false);
        $this->actingAs($user);
        $this->get(route('customercard.index'))->assertOk()->assertSee('Ügyfelekhez rendelt kártyák');
        $this->post(route('customercard.store'), $this->payload())->assertSessionHasNoErrors()->assertRedirect(route('customercard.edit', CustomerCard::firstOrFail()));
    }

    public function test_date_scope_includes_the_entire_expiry_day_and_open_ended_cards(): void
    {
        $card = $this->card();
        $this->assertSame(1, CustomerCard::validForDate(today()->endOfDay())->count());
        $card->update(['end_date' => today()]);
        $this->assertSame(1, CustomerCard::validForDate(today()->endOfDay())->count());
        $this->assertSame(0, CustomerCard::validForDate(today()->addDay())->count());
    }

    public function test_sale_uses_card_rules_on_each_line_and_rejects_unassigned_cards(): void
    {
        $customer = Customer::create(['name' => 'Buyer']);
        $card = $this->card();
        $card->rules = ['product_types' => [['id' => 7, 'type' => 'price', 'value' => 1200]]];
        $card->save();
        $card->discountPeriods()->create(['start_date' => today()->subDay(), 'type' => 'percent', 'value' => 10, 'rules' => $card->rules]);
        $card->customers()->attach($customer->customer_id);
        $inventory = new \App\Models\Inventory(['termek_tipus_id' => 7, 'oneprice' => 10000]);
        $inventory->inventory_id = 1;
        $controller = (new \ReflectionClass(SaleController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(SaleController::class, 'buildDiscountBreakdown');
        $method->setAccessible(true);
        $request = \Illuminate\Http\Request::create('/', 'POST', ['customer_card_id' => $card->id, 'customer_id' => $customer->customer_id, 'customer_card_type' => 'forged']);
        $result = $method->invoke($controller, [['inventory_id' => 1, 'quantity' => 2]], collect([1 => $inventory]), $request);
        $this->assertEquals(2400, $result['discount_gross']);
        $this->assertEquals(1200, $result['card_line_discounts'][1]['gross']);
        $card->customers()->detach();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $method->invoke($controller, [['inventory_id' => 1, 'quantity' => 2]], collect([1 => $inventory]), $request);
    }

    public function test_all_management_pages_render_with_saved_settings(): void
    {
        $card = $this->card();
        $customer = Customer::create(['name' => 'Assigned Customer']);
        $card->customers()->attach($customer->customer_id);
        foreach (['customercard.index', 'customercard.create', 'customercard.assignments', 'customercard.services'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('customercard.edit', $card))->assertOk()->assertDontSee('Hozzárendelt ügyfelek')->assertDontSee('Assigned Customer');
        $this->get(route('customercard.show', $card))->assertOk()->assertSee('Korlátlan');
    }

    public function test_card_list_shows_customer_counts_and_filters_by_customer_name(): void
    {
        $card = $this->card();
        $other = $this->card('SILVER');
        $customer = Customer::create(['name' => 'Assigned Customer']);
        $card->customers()->attach($customer->customer_id);

        $this->get(route('customercard.index'))->assertOk()
            ->assertSee('Ügyfelek száma')
            ->assertViewHas('customerCards', fn ($cards) => $cards->firstWhere('id', $card->id)->customers_count === 1
                && $cards->firstWhere('id', $other->id)->customers_count === 0
                && !$cards->firstWhere('id', $card->id)->relationLoaded('customers'));
        $this->get(route('customercard.index', ['customer' => 'Assigned']))->assertOk()
            ->assertViewHas('customerCards', fn ($cards) => $cards->count() === 1 && $cards->first()->id === $card->id);
    }

    public function test_assignments_show_customer_point_balance_and_points_to_next_tier(): void
    {
        $customer = Customer::create(['name' => 'Tier progress customer']);
        $currentTier = $this->card('BRONZE');
        $currentTier->update(['rules' => ['tier_points' => 100]]);
        $nextTier = $this->card('SILVER');
        $nextTier->update(['rules' => ['tier_points' => 500]]);
        $currentTier->customers()->attach($customer->customer_id);
        \App\Models\CustomerCard\CustomerCardPointTransaction::create([
            'customer_card_id' => $currentTier->id, 'customer_id' => $customer->customer_id,
            'type' => 'earned', 'points' => 120, 'expires_at' => today()->addMonthNoOverflow(),
        ]);

        $this->get(route('customercard.assignments'))
            ->assertOk()->assertSee('Aktuális pontszám')->assertSee('Következő szintig szükséges')
            ->assertViewHas('customers', fn ($customers) => (float) $customers->firstWhere('customer_id', $customer->customer_id)->points_balance === 120.0
                && (float) $customers->firstWhere('customer_id', $customer->customer_id)->points_to_next_tier === 380.0);
    }

    public function test_card_edit_hides_card_type_code_but_preserves_it_for_saving(): void
    {
        $card = $this->card('BRONZE');
        $this->get(route('customercard.edit', $card))->assertOk()
            ->assertDontSee('Kód *')->assertSee('name="code"', false)->assertSee('value="BRONZE"', false);
    }

    public function test_card_list_filters_by_unspent_points_expiring_in_requested_months(): void
    {
        $card = $this->card();
        $otherCard = $this->card('SILVER');
        $customer = Customer::create(['name' => 'Expiring customer']);
        $otherCustomer = Customer::create(['name' => 'Later expiration']);
        $card->customers()->attach($customer->customer_id);
        $otherCard->customers()->attach($otherCustomer->customer_id);
        \App\Models\CustomerCard\CustomerCardPointTransaction::create([
            'customer_card_id' => $card->id, 'customer_id' => $customer->customer_id,
            'type' => 'earned', 'points' => 25, 'expires_at' => today()->addMonthsNoOverflow(4),
        ]);
        \App\Models\CustomerCard\CustomerCardPointTransaction::create([
            'customer_card_id' => $otherCard->id, 'customer_id' => $otherCustomer->customer_id,
            'type' => 'earned', 'points' => 10, 'expires_at' => today()->addMonthsNoOverflow(7),
        ]);

        $this->get(route('customercard.index', ['points_expire_in' => 4]))->assertOk()
            ->assertViewHas('customerCards', fn ($cards) => $cards->count() === 1 && $cards->first()->id === $card->id)
            ->assertViewHas('expiringCustomers', fn ($customers) => $customers->count() === 1
                && $customers->first()->customer_name === 'Expiring customer'
                && (float) $customers->first()->points_expiring === 25.0);
        $this->get(route('customercard.index', ['points_expire_in' => 4.5]))->assertSessionHasErrors('points_expire_in');
    }

    public function test_customer_point_balance_survives_manual_tier_change(): void
    {
        $customer = Customer::create(['name' => 'Tier changing customer']);
        $first = $this->card('BRONZE');
        $next = $this->card('SILVER');
        $first->customers()->attach($customer->customer_id);
        \App\Models\CustomerCard\CustomerCardPointTransaction::create([
            'customer_card_id' => $first->id, 'customer_id' => $customer->customer_id,
            'type' => 'earned', 'points' => 75, 'expires_at' => today()->addMonth(),
        ]);

        $this->post(route('customercard.customer-cards.attach', $customer), ['card_id' => $next->id])->assertRedirect();

        $this->assertSame([$next->id], $customer->fresh()->customerCards()->pluck('customer_cards.id')->all());
        $this->assertEquals(75, app(\App\Services\CustomerCardPointLedger::class)->customerBalance($customer->customer_id));
    }

    public function test_point_ledger_records_earning_redemption_and_expiration(): void
    {
        $customer = Customer::create(['name' => 'Point ledger customer']);
        $card = $this->card();
        $card->update(['rules' => ['point_amount' => 1000, 'point_value' => 10, 'point_expiry_months' => 1]]);
        $card->customers()->attach($customer->customer_id);
        $ledger = app(\App\Services\CustomerCardPointLedger::class);
        $sale = \App\Models\TempSale::create([
            'customer_id' => $customer->customer_id, 'customer_card_id' => $card->id,
            'sale_type' => 'receipt', 'final_total_gross' => 2500,
        ]);

        $ledger->recordSale($sale);
        $ledger->recordSale($sale);
        $earned = \App\Models\CustomerCard\CustomerCardPointTransaction::where('temp_sale_id', $sale->id)->where('type', 'earned')->firstOrFail();
        $this->assertEquals(20, $earned->points);
        $this->assertSame(today()->addMonthNoOverflow()->toDateString(), $earned->expires_at->toDateString());
        $this->assertEquals(20, $ledger->balance($card->id, $customer->customer_id));

        $redemptionSale = \App\Models\TempSale::create([
            'customer_id' => $customer->customer_id, 'customer_card_id' => $card->id,
            'sale_type' => 'receipt', 'final_total_gross' => 500,
        ]);
        $ledger->recordSale($redemptionSale, 5);
        $this->assertEquals(15, $ledger->balance($card->id, $customer->customer_id));

        $oldLot = \App\Models\CustomerCard\CustomerCardPointTransaction::create([
            'customer_card_id' => $card->id, 'customer_id' => $customer->customer_id,
            'type' => 'earned', 'points' => 7, 'expires_at' => today()->subDay(),
        ]);
        \App\Models\CustomerCard\CustomerCardPointTransaction::create([
            'customer_card_id' => $card->id, 'customer_id' => $customer->customer_id,
            'source_transaction_id' => $oldLot->id, 'type' => 'redeemed', 'points' => 2,
        ]);
        $this->artisan('customercard:expire-points')->assertExitCode(0);
        $this->artisan('customercard:expire-points')->assertExitCode(0);
        $this->assertEquals(5, \App\Models\CustomerCard\CustomerCardPointTransaction::where('source_transaction_id', $oldLot->id)->where('type', 'expired')->sum('points'));
    }

    public function test_sale_card_lookup_returns_points_and_redemption_obeys_balance_and_card_limit(): void
    {
        $customer = Customer::create(['name' => 'Redeeming customer']);
        $card = $this->card();
        $card->update(['rules' => ['redeem_percent' => 10]]);
        $card->customers()->attach($customer->customer_id);
        \App\Models\CustomerCard\CustomerCardPointTransaction::create([
            'customer_card_id' => $card->id, 'customer_id' => $customer->customer_id,
            'type' => 'earned', 'points' => 20, 'expires_at' => today()->addMonthNoOverflow(),
        ]);

        $this->postJson('/ajax/sale/customer-cards', ['customer_id' => $customer->customer_id])
            ->assertOk()->assertJsonPath('cards.0.points_balance', 20);

        $controller = (new \ReflectionClass(SaleController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(SaleController::class, 'buildDiscountBreakdown');
        $method->setAccessible(true);
        $product = new \App\Models\Inventory(['price' => 100]);
        $product->inventory_id = 1;
        $request = \Illuminate\Http\Request::create('/', 'POST', [
            'customer_card_id' => $card->id, 'customer_id' => $customer->customer_id,
            'receipt_type' => 'receipt', 'loyalty' => 13,
        ]);

        try {
            $method->invoke($controller, [['inventory_id' => 1]], collect([1 => $product]), $request);
            $this->fail('The per-sale redemption cap should reject 13 points.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('loyalty', $exception->errors());
        }
    }

    public function test_card_details_show_point_transaction_history(): void
    {
        $customer = Customer::create(['name' => 'History customer']);
        $card = $this->card();
        \App\Models\CustomerCard\CustomerCardPointTransaction::create([
            'customer_card_id' => $card->id, 'customer_id' => $customer->customer_id,
            'type' => 'earned', 'points' => 12, 'expires_at' => today()->addYear(),
        ]);

        $this->get(route('customercard.show', $card))->assertOk()
            ->assertSee('Pontnapló')->assertSee('History customer')->assertSee('Jóváírás');
    }

    public function test_gift_points_can_be_added_only_to_the_customer_current_card(): void
    {
        $customer = Customer::create(['name' => 'Gift points customer']);
        $card = $this->card();
        $otherCard = $this->card('SILVER');
        $card->update(['rules' => ['point_expiry_months' => 6]]);
        $customer->customerCards()->attach($card->id);

        $this->post(route('customercard.customer-points.store', $customer), [
            'card_id' => $card->id, 'points' => 250, 'note' => 'Születésnapi ajándék',
        ])->assertRedirect(route('customer.edit', $customer));
        $gift = \App\Models\CustomerCard\CustomerCardPointTransaction::where('customer_id', $customer->customer_id)->firstOrFail();
        $this->assertSame('earned', $gift->type);
        $this->assertSame('gift', $gift->source);
        $this->assertSame('Születésnapi ajándék', $gift->note);
        $this->assertSame(today()->addMonthsNoOverflow(6)->toDateString(), $gift->expires_at->toDateString());
        $this->assertEquals(250, app(\App\Services\CustomerCardPointLedger::class)->customerBalance($customer->customer_id));

        $this->post(route('customercard.customer-points.store', $customer), ['card_id' => $otherCard->id, 'points' => 50])
            ->assertSessionHasErrors('card_id');
        $this->assertSame(1, \App\Models\CustomerCard\CustomerCardPointTransaction::where('customer_id', $customer->customer_id)->count());
    }

    public function test_discount_periods_can_be_managed_without_changing_card_points_or_other_cards(): void
    {
        $card = $this->card();
        $other = $this->card('SILVER');
        $card->update(['rules' => ['point_amount' => 10000, 'point_value' => 1]]);
        $data = ['start_date' => '2026-10-01', 'end_date' => '2026-11-30', 'type' => 'percent', 'value' => 10,
            'rules' => ['scrap_gold' => ['type' => 'percent', 'value' => 5]]];

        $this->get(route('customercard.discounts.create', $card))->assertOk()->assertSee('Új kedvezmény');
        $this->post(route('customercard.discounts.store', $card), $data)->assertSessionHasNoErrors()->assertRedirect(route('customercard.edit', $card));
        $period = $card->discountPeriods()->firstOrFail();
        $this->assertSame(1, $card->fresh()->rules['point_value']);
        $this->get(route('customercard.discounts.edit', [$card, $period]))->assertOk()->assertSee('2026-10-01');
        $this->get(route('customercard.discounts.edit', [$other, $period]))->assertNotFound();
        $data['end_date'] = '2026-09-30';
        $this->patch(route('customercard.discounts.update', [$card, $period]), $data)->assertSessionHasErrors('end_date');
        $data['end_date'] = '2026-12-31';
        $data['value'] = 101;
        $this->patch(route('customercard.discounts.update', [$card, $period]), $data)->assertSessionHasErrors('value');
        $data['value'] = 15;
        $this->patch(route('customercard.discounts.update', [$card, $period]), $data)->assertSessionHasNoErrors();
        $this->assertEquals(15, $period->fresh()->value);
        $this->delete(route('customercard.discounts.destroy', [$other, $period]))->assertNotFound();
        $this->delete(route('customercard.discounts.destroy', [$card, $period]))->assertRedirect(route('customercard.edit', $card));
        $this->assertSame(0, $card->discountPeriods()->count());
    }

    public function test_sales_use_only_the_latest_discount_period_valid_today(): void
    {
        $card = $this->card();
        $card->update(['start_date' => '2026-10-01', 'end_date' => '2026-12-31']);
        $card->discountPeriods()->create(['start_date' => '2026-10-01', 'end_date' => '2026-11-30', 'type' => 'percent', 'value' => 10]);
        $card->discountPeriods()->create(['start_date' => '2026-11-15', 'end_date' => '2026-12-31', 'type' => 'percent', 'value' => 20]);
        $card->discountPeriods()->create(['start_date' => '2026-11-15', 'end_date' => '2026-11-20', 'type' => 'price', 'value' => 500]);
        $product = new \App\Models\Inventory(['price' => 10000]);

        try {
            \Carbon\Carbon::setTestNow('2026-10-01 12:00:00');
            $this->assertEquals(1000, $card->calculateDiscount($product));
            \Carbon\Carbon::setTestNow('2026-11-20 23:59:59');
            $this->assertEquals(500, $card->calculateDiscount($product));
            \Carbon\Carbon::setTestNow('2026-12-01 12:00:00');
            $this->assertEquals(2000, $card->calculateDiscount($product));
            \Carbon\Carbon::setTestNow('2027-01-01 12:00:00');
            $this->assertEquals(0, $card->calculateDiscount($product));
            $card->end_date = null;
            $this->assertEquals(0, $card->calculateDiscount($product));
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }

    public function test_sale_card_lookup_reports_the_current_period_and_gaps(): void
    {
        $customer = Customer::create(['name' => 'Period buyer']);
        $card = $this->card();
        $card->update(['start_date' => '2026-10-01']);
        $card->customers()->attach($customer->customer_id);
        $card->discountPeriods()->create(['start_date' => '2026-10-01', 'end_date' => '2026-11-30', 'type' => 'percent', 'value' => 12]);
        $card->discountPeriods()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'type' => 'price', 'value' => 500]);

        try {
            \Carbon\Carbon::setTestNow('2026-11-30');
            $this->postJson('/ajax/sale/customer-cards', ['customer_id' => $customer->customer_id])
                ->assertOk()->assertJsonPath('cards.0.type', 'percent')->assertJsonPath('cards.0.value', 12);
            \Carbon\Carbon::setTestNow('2026-12-01');
            $this->postJson('/ajax/sale/customer-cards', ['customer_id' => $customer->customer_id])
                ->assertOk()->assertJsonPath('cards.0.type', 'price')->assertJsonPath('cards.0.value', 500);
            \Carbon\Carbon::setTestNow('2027-01-01');
            $this->postJson('/ajax/sale/customer-cards', ['customer_id' => $customer->customer_id])
                ->assertOk()->assertJsonPath('cards.0.type', null)->assertJsonPath('cards.0.value', null);
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }

    public function test_purchase_threshold_does_not_change_manual_card_classification(): void
    {
        $customer = Customer::create(['name' => 'Loyal Buyer']);
        $card = $this->card();
        $card->update(['rules' => ['purchase_min' => 1000001, 'purchase_max' => 3000000]]);
        \App\Models\TempSale::create(['customer_id' => $customer->customer_id, 'sale_type' => 'booking', 'final_total_gross' => 2000000]);
        \App\Models\TempSale::create(['customer_id' => $customer->customer_id, 'sale_type' => 'receipt', 'final_total_gross' => 1000001]);
        $this->assertSame(0, $card->customers()->count());
        $this->post(route('customercard.customer-cards.attach', $customer), ['card_id' => $card->id])->assertRedirect();
        $this->assertSame(1, $card->customers()->count());
    }
}