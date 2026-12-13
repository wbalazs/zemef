<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerCard\CustomerCard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class MobileCustomerTest extends TestCase
{
    private array $temporaryTables = [];
    private $eventDispatcher;
    private Customer $customer;
    private CustomerCard $card;

    protected function setUp(): void
    {
        parent::setUp();
        $this->eventDispatcher = Model::getEventDispatcher();
        Model::unsetEventDispatcher();
        $tables = ['customers', 'customer_cards', 'customer_card_customer', 'customer_card_business',
            'customer_card_inventory', 'businesses', 'inventory',
            (new CustomerCard())->productTypeRules()->getRelated()->getTable(),
            (new CustomerCard())->productGroupRules()->getRelated()->getTable()];
        foreach ($tables as $table) {
            $columns = DB::select('SHOW COLUMNS FROM `' . $table . '`');
            $definitions = array_map(function ($column) {
                return '`' . $column->Field . '` ' . $column->Type
                    . (str_contains($column->Extra, 'auto_increment') ? ' NOT NULL AUTO_INCREMENT PRIMARY KEY' : ' NULL');
            }, $columns);
            DB::statement('CREATE TEMPORARY TABLE `' . $table . '` (' . implode(', ', $definitions) . ') ENGINE=InnoDB');
            $this->temporaryTables[] = $table;
        }
        DB::statement('CREATE TEMPORARY TABLE customer_card_point_transactions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_card_id BIGINT UNSIGNED, customer_id BIGINT UNSIGNED, temp_sale_id BIGINT UNSIGNED NULL, source_transaction_id BIGINT UNSIGNED NULL, type VARCHAR(20), points DECIMAL(12,2), expires_at DATE NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL) ENGINE=InnoDB');
        $this->temporaryTables[] = 'customer_card_point_transactions';
        $this->customer = Customer::create([
            'name' => 'Test Customer', 'email' => 'customer@example.test', 'phone' => '+36 30 123 4567', 'status' => 1,
        ]);
        $this->customer->loyalty_card_number = '1234567890123';
        $this->customer->loyalty_card_code = 'UNIQUE-CUSTOMER-CODE';
        $this->customer->save();
        $this->card = CustomerCard::create(['name' => 'Customer Card', 'code' => 'SECRET-123', 'type' => 'percent', 'value' => 12.5,
            'start_date' => today()->subDay(), 'end_date' => today()->addMonth(), 'is_active' => true]);
        $this->card->customers()->attach($this->customer->customer_id);
        RateLimiter::clear('mobile-customer-login:' . hash('sha256', '127.0.0.1'));
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryTables as $table) DB::statement('DROP TEMPORARY TABLE `' . $table . '`');
        if ($this->eventDispatcher) Model::setEventDispatcher($this->eventDispatcher);
        parent::tearDown();
    }

    private function credentials(): array
    {
        return ['email' => $this->customer->email, 'password' => $this->customer->loyalty_card_number];
    }

    public function test_guest_routes_and_successful_customer_session(): void
    {
        $this->get('/mobil/customer')->assertRedirect(route('mobile.customer.login'));
        $this->get('/mobil/customer/login')->assertOk()->assertSee('Bejelentkezés');
        $this->withSession(['erp_test_state' => 'preserved'])->post('/mobil/customer/login', $this->credentials())
            ->assertRedirect(route('mobile.customer'))->assertSessionHas('mobile_customer.customer_id', $this->customer->customer_id);
        $this->assertGuest();
        $this->get('/mobil/customer')->assertOk()->assertSee('Test Customer')->assertSee($this->customer->email)
            ->assertSee($this->customer->phone)->assertSee('12,5')->assertSee('Érvényes')
            ->assertDontSee($this->card->code)->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/mobil/customer/logout')->assertRedirect(route('mobile.customer.login'))
            ->assertSessionMissing('mobile_customer')->assertSessionHas('erp_test_state', 'preserved');
        $this->get('/mobil/customer')->assertRedirect(route('mobile.customer.login'));
    }

    public function test_duplicate_links_for_the_same_customer_allow_login(): void
    {
        $this->card->customers()->attach($this->customer->customer_id);
        $this->assertSame(2, $this->card->customers()->count());
        $this->post('/mobil/customer/login', $this->credentials())
            ->assertRedirect(route('mobile.customer'))
            ->assertSessionHas('mobile_customer.customer_id', $this->customer->customer_id);
        $this->get('/mobil/customer')->assertOk()->assertSee('Test Customer');
    }

    public function test_login_by_card_number_and_custom_password(): void
    {
        $this->post('/mobil/customer/login', ['email' => $this->customer->loyalty_card_number, 'password' => $this->customer->loyalty_card_number])
            ->assertRedirect(route('mobile.customer'));
        $this->post('/mobil/customer/logout');

        $this->customer->setCardPassword('titok-jelszo');
        $this->customer->save();
        $this->post('/mobil/customer/login', ['email' => $this->customer->email, 'password' => $this->customer->loyalty_card_number])
            ->assertSessionHasErrors('email')->assertSessionMissing('mobile_customer');
        $this->post('/mobil/customer/login', ['email' => $this->customer->loyalty_card_number, 'password' => 'titok-jelszo'])
            ->assertRedirect(route('mobile.customer'));
    }

    public function test_unrelated_email_and_inactive_card_cannot_log_in(): void
    {
        Customer::create(['name' => 'Other Customer', 'email' => 'other@example.test', 'status' => 1]);
        $this->post('/mobil/customer/login', ['email' => 'other@example.test', 'password' => $this->card->code])
            ->assertSessionHasErrors('email')->assertSessionMissing('mobile_customer');
        $this->assertNull(session()->get('_old_input.password'));
        $this->get('/mobil/customer/login')->assertDontSee($this->card->code);
        $this->card->update(['is_active' => false]);
        $this->post('/mobil/customer/login', $this->credentials())->assertSessionHasErrors('email')->assertSessionMissing('mobile_customer');
    }

    public function test_expired_discount_is_shown_and_revoked_ownership_ends_access(): void
    {
        $this->card->update(['start_date' => today()->subMonth(), 'end_date' => today()->subDay()]);
        $this->post('/mobil/customer/login', $this->credentials())->assertRedirect(route('mobile.customer'));
        $this->get('/mobil/customer')->assertOk()->assertSee('Lejárt');
        $this->card->customers()->detach($this->customer->customer_id);
        $this->get('/mobil/customer')->assertRedirect(route('mobile.customer.login'))->assertSessionMissing('mobile_customer');
    }

    public function test_failed_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/mobil/customer/login', ['email' => $this->customer->email, 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $this->post('/mobil/customer/login', $this->credentials())->assertSessionHasErrors('email')->assertSessionMissing('mobile_customer');
        $this->get('/mobil/customer/login')->assertSee('Túl sok sikertelen próbálkozás');
    }

    public function test_mobile_card_shows_customer_balance_and_next_tier_points(): void
    {
        $this->card->update(['rules' => ['tier_points' => 100]]);
        $nextTier = CustomerCard::create(['name' => 'Diamond', 'code' => 'DIAMOND', 'type' => 'percent', 'value' => 15,
            'start_date' => today()->subDay(), 'end_date' => null, 'is_active' => true,
            'rules' => ['tier_points' => 500]]);
        \App\Models\CustomerCard\CustomerCardPointTransaction::create([
            'customer_card_id' => $this->card->id, 'customer_id' => $this->customer->customer_id,
            'type' => 'earned', 'points' => 120, 'expires_at' => today()->addMonth(),
        ]);

        $this->post('/mobil/customer/login', $this->credentials());
        $this->get('/mobil/customer')->assertOk()
            ->assertSee($this->customer->loyalty_card_number)
            ->assertSee('120 pont')->assertSee('Diamond')->assertSee('380 pont');
    }
}