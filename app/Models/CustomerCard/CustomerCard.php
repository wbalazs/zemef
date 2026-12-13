<?php
// app/Models/GuestCard.php

namespace App\Models\CustomerCard;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Customer;
use App\Models\Business;
use App\Models\Inventory;
use App\Models\CustomerCard\CustomerCardProductTypeRule;
use App\Models\CustomerCard\CustomerCardProductGroupRule;

class CustomerCard extends Model
{
    use HasFactory;

    public static function allows($user, string $ability): bool
    {
        return $user && ($user->hasPermission($ability, static::class)
            || $user->hasPermission($ability, 'App\\Models\\CustomerCard'));
    }

    protected $fillable = [
        'name',
        'code',
        'type',
        'value',
        'start_date',
        'end_date',
        'is_active',
        'rules',
        'json',
    ];

    protected $casts = [
        'type' => 'string',
        'value' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'rules' => 'array',
        'json' => 'array',
    ];

    // Relationships
    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(
            Business::class,
            'customer_card_business',
            'customer_card_id',
            'business_id',
            'id',
            'business_id'
        );
    }

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(
            Customer::class,
            'customer_card_customer',
            'customer_card_id',
            'customer_id',
            'id',
            'customer_id'
        );
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Inventory::class,
            'customer_card_inventory',
            'customer_card_id',
            'inventory_id',
            'id',
            'inventory_id'
        );
    }

    public function productTypeRules()
    {
        return $this->hasMany(CustomerCardProductTypeRule::class, 'customer_card_id', 'id');
    }

    public function productGroupRules()
    {
        return $this->hasMany(CustomerCardProductGroupRule::class, 'customer_card_id', 'id');
    }

    public function discountPeriods()
    {
        return $this->hasMany(CustomerCardDiscountPeriod::class, 'customer_card_id');
    }

    public function pointTransactions()
    {
        return $this->hasMany(CustomerCardPointTransaction::class, 'customer_card_id');
    }

    public function activeDiscountPeriod($date = null): ?CustomerCardDiscountPeriod
    {
        $day = \Carbon\Carbon::parse($date ?: now())->toDateString();

        return $this->discountPeriods
            ->filter(fn ($period) => $period->start_date->toDateString() <= $day
                && (!$period->end_date || $period->end_date->toDateString() >= $day))
            ->sortByDesc(fn ($period) => $period->start_date->toDateString() . sprintf('%020d', $period->id))
            ->first();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeValidForDate($query, $date = null)
    {
        $date = \Carbon\Carbon::parse($date ?: now())->toDateString();
        return $query->where('start_date', '<=', $date)
                    ->where(function ($query) use ($date) {
                        $query->whereNull('end_date')->orWhere('end_date', '>=', $date);
                    });
    }

    public function scopeValidForBusiness($query, $businessId)
    {
        return $query->where(function ($q) use ($businessId) {
            $q->whereDoesntHave('businesses')
              ->orWhereHas('businesses', function ($bq) use ($businessId) {
                  $bq->where('businesses.business_id', $businessId);
              });
        });
    }

    public function scopeValidForCustomer($query, $customerId)
    {
        return $query->whereHas('customers', function ($q) use ($customerId) {
            $q->where('customers.customer_id', $customerId);
        });
    }

    // Methods
    public function isValidFor($businessId = null, $customerId = null, $date = null): bool
    {
        $date = $date ?: now();

        if (!$this->is_active) {
            return false;
        }

        if (!$this->start_date || $date < $this->start_date->copy()->startOfDay()
            || ($this->end_date && $date > $this->end_date->copy()->endOfDay())) {
            return false;
        }

        if ($businessId && $this->businesses->isNotEmpty() && !$this->businesses->contains('business_id', $businessId)) {
            return false;
        }

        if ($customerId && !$this->customers->contains('customer_id', $customerId)) {
            return false;
        }

        return true;
    }

    public function calculateDiscount($product, $quantity = 1)
    {
        if (!$this->isValidFor()) {
            return 0;
        }

        $period = $this->activeDiscountPeriod();
        if (!$period) {
            return 0;
        }

        $itemData = $product->item_data ?? [];
        $typeId = $product->termek_tipus_id ?? $product->product_type_id ?? ($itemData['termek_tipus_id'] ?? null);
        $categoryId = $product->category_id ?? ($itemData['category_id'] ?? null);
        foreach (['product_types' => $typeId, 'categories' => $categoryId] as $section => $id) {
            $rule = collect($period->rules[$section] ?? [])->first(function ($rule) use ($id) {
                return $id && (string) ($rule['id'] ?? '') === (string) $id && isset($rule['value']);
            });
            if ($rule) {
                return $this->ruleAdjustment($rule, (float) $product->price, $quantity, true);
            }
        }

        switch ($period->type) {
            case 'percent':
            return $this->ruleAdjustment(['type' => 'percent', 'value' => $period->value], (float) $product->price, $quantity, true);
            
            case 'price':
                return $this->ruleAdjustment(['type' => 'price', 'value' => $period->value], (float) $product->price, $quantity, true);
            
            case 'product_item':
                $inventoryId = $product->inventory_id ?? $product->product_id ?? $product->id ?? null;
                return $inventoryId && in_array((string) $inventoryId, array_map('strval', $period->products ?? []), true)
                    ? max(0, (float) $product->price) * max(0, $quantity) : 0;
            
            default:
                return 0;
        }
    }

    protected function calculatePercentDiscount($product, $quantity)
    {
        $basePrice = $product->price * $quantity;
        
        // Check for product type specific rules
        if ($product->product_type_id) {
            $typeRule = $this->productTypeRules
                ->where('product_type_id', $product->product_type_id)
                ->first();
            
            if ($typeRule) {
                return $basePrice * ($typeRule->percent / 100);
            }
        }

        // Check for product group specific rules
        if ($product->product_group_id) {
            $groupRule = $this->productGroupRules
                ->where('product_group_id', $product->product_group_id)
                ->first();
            
            if ($groupRule) {
                return $basePrice * ($groupRule->percent / 100);
            }
        }

        // Use default value
        return $basePrice * ($this->value / 100);
    }

    protected function calculateFixedDiscount($quantity)
    {
        return $this->value * $quantity;
    }

    public function ruleAdjustment(array $rule, float $unitPrice, float $quantity = 1, bool $cap = false): float
    {
        $base = max(0, $unitPrice) * max(0, $quantity);
        $value = max(0, (float) ($rule['value'] ?? 0));
        $amount = ($rule['type'] ?? 'percent') === 'percent'
            ? $base * min(100, $value) / 100 : $value * max(0, $quantity);

        return round($cap ? min($base, $amount) : $amount, 2);
    }

    public function calculateScrapBonus(string $metal, float $pricePerGram, float $grams): float
    {
        if (!$this->isValidFor() || !in_array($metal, ['gold', 'silver'])) {
            return 0;
        }

        $period = $this->activeDiscountPeriod();
        return $period ? $this->ruleAdjustment($period->rules['scrap_' . $metal] ?? [], $pricePerGram, $grams) : 0;
    }

    public function calculateServiceDiscount(int $serviceId, float $price, float $quantity = 1): float
    {
        if (!$this->isValidFor()) {
            return 0;
        }
        $period = $this->activeDiscountPeriod();
        $rule = collect($period->rules['services'] ?? [])->firstWhere('id', $serviceId);

        return $rule ? $this->ruleAdjustment($rule, $price, $quantity, true) : 0;
    }

    public function qualifiesForPurchaseTotal(float $total): bool
    {
        $min = $this->rules['purchase_min'] ?? null;
        $max = $this->rules['purchase_max'] ?? null;

        return ($min !== null || $max !== null)
            && ($min === null || $total >= $min) && ($max === null || $total <= $max);
    }

    public function calculatePoints(float $purchaseAmount): float
    {
        $amount = (float) ($this->rules['point_amount'] ?? 0);
        $points = (float) ($this->rules['point_value'] ?? 0);

        return $amount > 0 && $points > 0 ? floor(max(0, $purchaseAmount) / $amount) * $points : 0;
    }

    protected function calculateProductItemDiscount($product, $quantity)
    {
        $inventoryId = $product->inventory_id ?? $product->product_id ?? $product->id ?? null;
        if (!$inventoryId || !$this->products->contains('inventory_id', $inventoryId)) {
            return 0;
        }

        return $product->price * $quantity;
    }

    public function getDiscountTypeLabel(): string
    {
        $period = $this->isValidFor() ? $this->activeDiscountPeriod() : null;
        return match($period?->type) {
            'percent' => $period->value . '%',
            'price' => number_format($period->value, 0, ',', ' ') . ' HUF',
            'product_item' => 'Termék alapú',
            default => 'Nincs érvényes kedvezmény',
        };
    }

    public function getIsCurrentlyActiveAttribute(): bool
    {
        if (!$this->is_active || !$this->start_date) {
            return false;
        }

        $today = today();
        return $today->gte($this->start_date->copy()->startOfDay())
            && (!$this->end_date || $today->lte($this->end_date->copy()->endOfDay()));
    }

    public function getIsUpcomingAttribute(): bool
    {
        if (!$this->is_active || !$this->start_date) {
            return false;
        }

        return today()->lt($this->start_date->copy()->startOfDay());
    }

    public function getStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'Inactive';
        }

        if ($this->is_upcoming) {
            return 'Scheduled';
        } elseif (!$this->is_currently_active) {
            return 'Expired';
        } else {
            return 'Active';
        }
    }
}