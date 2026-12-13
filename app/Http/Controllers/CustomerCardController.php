<?php
// app/Http/Controllers/CustomerCardController.php

namespace App\Http\Controllers;

use App\Models\CustomerCard\CustomerCard;
use App\Models\Business;
use App\Models\Customer;
use App\Models\CustomerCard\CustomerCardPointTransaction;
use App\Models\Inventory;
use App\Category;
use App\Models\ProductType;
use App\Models\CustomerCard\CustomerCardService;
use App\Http\Requests\CustomerCardRequest;
use App\Http\Requests\CustomerCardDiscountPeriodRequest;
use App\Models\CustomerCard\CustomerCardDiscountPeriod;
use App\Services\CustomerCardPointLedger;
use App\Services\CustomerCardTierProgress;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerCardController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (in_array($request->route()->getActionMethod(), [
                'attachCustomerCard',
                'detachCustomerCard',
                'grantCustomerPoints',
            ], true)) {
                abort_unless($request->user()?->can('editCardHistory', $request->route('customer')), 403);

                return $next($request);
            }

            $permission = match ($request->route()->getActionMethod()) {
                'create', 'store' => 'create',
                'edit', 'update', 'assign', 'storeService', 'updateService', 'createDiscount', 'storeDiscount', 'editDiscount', 'updateDiscount', 'destroyDiscount' => 'edit',
                'destroy' => 'delete',
                default => 'index',
            };
            abort_unless(CustomerCard::allows($request->user(), $permission), 403);
            return $next($request);
        })->except(['getValidCards', 'calculateDiscount']);
    }

    private function formData(CustomerCard $card): array
    {
        return [
            'customercard' => $card,
            'businesses' => Business::orderBy('name')->get(),
            'customers' => collect(),
            'products' => Inventory::orderBy('name')->get(),
            'productTypes' => ProductType::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'services' => CustomerCardService::orderBy('name')->get(),
        ];
    }

    private function filteredCustomers(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'card' => 'nullable|in:none,any,specific',
            'card_ids' => 'nullable|array',
            'card_ids.*' => 'integer|exists:customer_cards,id',
            'customer_status' => 'nullable|in:active,inactive',
            'card_number' => 'nullable|string|max:100',
        ]);
        return Customer::with('customerCards')->when($request->filled('search'), function ($query) use ($request) {
            $search = '%' . $request->input('search') . '%';
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', $search)->orWhere('email', 'like', $search)->orWhere('phone', 'like', $search);
            });
        })->when($request->input('card') === 'none', fn ($query) => $query->whereDoesntHave('customerCards'))
            ->when($request->input('card') === 'any', fn ($query) => $query->whereHas('customerCards'))
            ->when($request->input('customer_status') === 'active', fn ($query) => $query->where('status', 1))
            ->when($request->input('customer_status') === 'inactive', fn ($query) => $query->where('status', 0))
            ->when($request->filled('card_number'), fn ($query) => $query->where('loyalty_card_number', 'like', '%' . trim($request->input('card_number')) . '%'))
            ->when($request->input('card') === 'specific' && $request->filled('card_ids'), function ($query) use ($request) {
                $query->whereHas('customerCards', fn ($query) => $query->whereIn('customer_cards.id', $request->input('card_ids')));
            })->orderBy('name')->orderBy('customer_id');
    }

    public function assignments(Request $request): View
    {
        $customers = $this->filteredCustomers($request)->paginate(50)->withQueryString();
        $cards = CustomerCard::orderBy('name')->get();
        $tiers = $cards->where('is_active', true)->values();
        $balances = app(CustomerCardPointLedger::class)->customerBalances($customers->getCollection()->pluck('customer_id')->all());
        $tierProgress = app(CustomerCardTierProgress::class);
        $customers->getCollection()->each(function ($customer) use ($balances, $tiers, $tierProgress) {
            $customer->points_balance = (float) ($balances[$customer->customer_id] ?? 0);
            $customer->points_to_next_tier = $tierProgress->pointsToNextTier(
                $customer->customerCards->first(), $customer->points_balance, $tiers
            );
        });
        return view('customercard.assignments', compact('customers', 'cards'));
    }

    public function customerSearch(Request $request)
    {
        return response()->json($this->filteredCustomers($request)->paginate(20));
    }

    public function assign(Request $request)
    {
        $data = $request->validate([
            'customers' => 'required|array|min:1',
            'customers.*' => 'required|integer|distinct|exists:customers,customer_id',
            'cards' => 'required|array|min:1',
            'cards.*' => 'required|integer|distinct|exists:customer_cards,id',
            'operation' => 'required|in:attach,detach',
        ]);
        if ($data['operation'] === 'attach' && count($data['cards']) !== 1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['cards' => 'Egy ügyfélhez egyszerre egy kártyatípus rendelhető.']);
        }
        DB::transaction(function () use ($data) {
            foreach (CustomerCard::whereIn('id', $data['cards'])->lockForUpdate()->get() as $card) {
                if ($data['operation'] === 'attach') {
                    foreach ($data['customers'] as $customerId) {
                        Customer::findOrFail($customerId)->customerCards()->sync([$card->id]);
                    }
                } else {
                    $card->customers()->detach($data['customers']);
                }
            }
        });
        return back()->with('success', 'Az ügyfélkártya-hozzárendelések frissültek.');
    }

    public function attachCustomerCard(Request $request, Customer $customer)
    {
        $data = $request->validate(['card_id' => 'required|integer|exists:customer_cards,id']);
        $customer->customerCards()->sync([$data['card_id']]);

        return redirect()->route('customer.edit', $customer)->with('success', 'Az ügyfélkártya hozzárendelve.');
    }

    public function detachCustomerCard(Customer $customer, CustomerCard $customercard)
    {
        $customer->customerCards()->detach($customercard->id);

        return redirect()->route('customer.edit', $customer)->with('success', 'Az ügyfélkártya hozzárendelése törölve.');
    }

    public function grantCustomerPoints(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'card_id' => 'required|integer|exists:customer_cards,id',
            'points' => 'required|numeric|gt:0|max:1000000',
            'note' => 'nullable|string|max:255',
        ]);
        $card = $customer->customerCards()->whereKey($data['card_id'])->first();
        if (!$card) {
            throw \Illuminate\Validation\ValidationException::withMessages(['card_id' => 'Csak az ügyfélhez rendelt kártyához írható jóvá pont.']);
        }

        $expiryMonths = (int) ($card->rules['point_expiry_months'] ?? 0);
        CustomerCardPointTransaction::create([
            'customer_card_id' => $card->id,
            'customer_id' => $customer->customer_id,
            'type' => 'earned',
            'source' => 'gift',
            'note' => trim($data['note'] ?? '') ?: 'Ajándékpont',
            'points' => $data['points'],
            'expires_at' => $expiryMonths > 0 ? today()->addMonthsNoOverflow($expiryMonths)->toDateString() : null,
        ]);

        return redirect()->route('customer.edit', $customer)->with('success', 'Az ajándékpontok jóváírva.');
    }

    public function services(): View
    {
        return view('customercard.services', ['services' => CustomerCardService::orderBy('name')->get()]);
    }

    public function storeService(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255|unique:customer_card_services,name']);
        CustomerCardService::create($data + ['is_active' => true]);
        return back()->with('success', 'Szolgáltatás létrehozva.');
    }

    public function updateService(Request $request, CustomerCardService $service)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('customer_card_services', 'name')->ignore($service->id)],
            'is_active' => 'required|boolean',
        ]);
        $service->update($data);
        return back()->with('success', 'Szolgáltatás módosítva.');
    }

    public function createDiscount(CustomerCard $customercard): View
    {
        return view('customercard.discount-form', $this->formData($customercard) + ['period' => new CustomerCardDiscountPeriod()]);
    }

    public function storeDiscount(CustomerCardDiscountPeriodRequest $request, CustomerCard $customercard)
    {
        $customercard->discountPeriods()->create($request->validated());
        return redirect()->route('customercard.edit', $customercard)->with('success', 'Kedvezményidőszak létrehozva.');
    }

    public function editDiscount(CustomerCard $customercard, int $period): View
    {
        return view('customercard.discount-form', $this->formData($customercard) + ['period' => $customercard->discountPeriods()->findOrFail($period)]);
    }

    public function updateDiscount(CustomerCardDiscountPeriodRequest $request, CustomerCard $customercard, int $period)
    {
        $data = $request->validated();
        $data['rules'] = $data['rules'] ?? [];
        $data['products'] = $data['products'] ?? [];
        $customercard->discountPeriods()->findOrFail($period)->update($data);
        return redirect()->route('customercard.edit', $customercard)->with('success', 'Kedvezményidőszak módosítva.');
    }

    public function destroyDiscount(CustomerCard $customercard, int $period)
    {
        $customercard->discountPeriods()->findOrFail($period)->delete();
        return redirect()->route('customercard.edit', $customercard)->with('success', 'Kedvezményidőszak törölve.');
    }

    /**
     * Display a listing of the customer cards
     *
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'customer' => 'nullable|string|max:255',
            'points_expire_in' => 'nullable|integer|min:1|max:1200',
        ]);
        $customerName = $filters['customer'] ?? '';
        $expiringCustomers = collect();
        if (isset($filters['points_expire_in'])) {
            $pointLots = DB::table('customer_card_point_transactions as earned')
                ->join('customers', 'customers.customer_id', '=', 'earned.customer_id')
                ->join('customer_cards', 'customer_cards.id', '=', 'earned.customer_card_id')
                ->where('earned.type', 'earned')
                ->whereNotNull('earned.expires_at')
                ->whereRaw('TIMESTAMPDIFF(MONTH, CURDATE(), earned.expires_at) = ?', [$filters['points_expire_in']])
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('customer_card_customer as assignment')
                    ->whereColumn('assignment.customer_id', 'earned.customer_id'))
                ->when(trim($customerName) !== '', fn ($query) => $query->where('customers.name', 'like', '%' . trim($customerName) . '%'))
                ->select('earned.id', 'earned.customer_card_id', 'customers.customer_id', 'customers.name as customer_name',
                    'customer_cards.name as card_name', 'earned.expires_at as points_expire_at')
                ->selectRaw('earned.points as earned_points')
                ->orderBy('customer_cards.name')
                ->orderBy('customers.name')
                ->get();
            if ($pointLots->isNotEmpty()) {
                $pointUsage = DB::table('customer_card_point_transactions')
                    ->whereIn('source_transaction_id', $pointLots->pluck('id'))
                    ->whereIn('type', ['redeemed', 'expired'])
                    ->selectRaw('source_transaction_id, SUM(points) as used_points')
                    ->groupBy('source_transaction_id')
                    ->pluck('used_points', 'source_transaction_id');
                $expiringCustomers = $pointLots->map(function ($lot) use ($pointUsage) {
                    $lot->points_expiring = max(0, (float) $lot->earned_points - (float) ($pointUsage[$lot->id] ?? 0));
                    return $lot;
                })->filter(fn ($lot) => $lot->points_expiring > 0)->values();
            }
        }
        $customerCards = CustomerCard::with(['businesses', 'discountPeriods'])
            ->when(trim($customerName) !== '', function ($query) use ($customerName) {
                $query->whereHas('customers', fn ($query) => $query->where('name', 'like', '%' . trim($customerName) . '%'));
            })
            ->when(isset($filters['points_expire_in']), fn ($query) => $query->whereHas('customers',
                fn ($query) => $query->whereIn('customers.customer_id', $expiringCustomers->pluck('customer_id')->unique())))
            ->latest()
            ->get()
            ->loadCount('customers');

        return view('customercard.index', compact('customerCards', 'expiringCustomers'));
    }

    /**
     * Show the form for creating a new customer card
     *
     * @return \Illuminate\View\View
     */
    public function create(): View
    {
        return view('customercard.create', $this->formData(new CustomerCard()));
    }

    /**
     * Store a newly created customer card
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(CustomerCardRequest $request)
    {
        $card = new CustomerCard();
        $this->saveCard($request, $card);
        return redirect()->route('customercard.edit', $card)
            ->with('success', 'Kártya sikeresen létrehozva!');
    }

    /**
     * Display the specified customer card
     *
     * @param  \App\Models\CustomerCard  $customerCard
     * @return \Illuminate\View\View
     */
    public function show(CustomerCard $customercard): View
    {
        return view('customercard.show', $this->formData($customercard) + [
            'pointTransactions' => $customercard->pointTransactions()->with('customer')->latest()->paginate(50),
        ]);
    }

    /**
     * Show the form for editing the specified customer card
     *
     * @param  \App\Models\CustomerCard  $customerCard
     * @return \Illuminate\View\View
     */
    public function edit(CustomerCard $customercard): View
    {
        return view('customercard.edit', $this->formData($customercard));
    }

    /**
     * Update the specified customer card
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\CustomerCard  $customerCard
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(CustomerCardRequest $request, CustomerCard $customercard)
    {
        $this->saveCard($request, $customercard);
        return redirect()->route('customercard.index')
            ->with('success', 'Kártya sikeresen frissítve!');
    }

    private function saveCard(CustomerCardRequest $request, CustomerCard $card): void
    {
        $data = $request->validated();
        DB::transaction(function () use ($card, $data) {
            $settings = $data['rules'] ?? [];
            foreach (['product_types', 'categories', 'services'] as $section) {
                $settings[$section] = array_values($settings[$section] ?? []);
            }
            $card->fill(collect($data)->except(['businesses', 'customers', 'products', 'rules'])->all());
            if (!$card->code) {
                do {
                    $card->code = (string) random_int(100000, 999999);
                } while (CustomerCard::where('code', $card->code)->exists());
            }
            $card->value = $data['value'] ?? 0;
            $card->end_date = $data['end_date'] ?? null;
            $card->rules = $settings;
            $card->save();
            $card->businesses()->sync($data['businesses'] ?? []);
            if (array_key_exists('customers', $data)) {
                foreach ($data['customers'] ?? [] as $customerId) {
                    Customer::findOrFail($customerId)->customerCards()->sync([$card->id]);
                }
            }
            if (array_key_exists('products', $data)) {
                $card->products()->sync($data['products'] ?? []);
            }
            $card->productTypeRules()->delete();
            $card->productGroupRules()->delete();
        });
    }

    /**
     * Remove the specified customer card
     *
     * @param  \App\Models\CustomerCard  $customerCard
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(CustomerCard $customercard)
    {
        DB::transaction(function () use ($customercard) {
            $customercard->businesses()->detach();
            $customercard->customers()->detach();
            $customercard->products()->detach();
            $customercard->discountPeriods()->delete();
            $customercard->productTypeRules()->delete();
            $customercard->productGroupRules()->delete();
            $customercard->delete();
        });

        return redirect()->route('customercard.index')
            ->with('success', 'Kártya sikeresen törölve!');
    }

    /**
     * Get customer cards for a specific customer and business
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getValidCards(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,customer_id',
            'business_id' => 'required|exists:businesses,business_id',
        ]);

        $validCards = CustomerCard::active()
            ->with('discountPeriods')
            ->validForDate()
            ->validForBusiness($request->business_id)
            ->validForCustomer($request->customer_id)
            ->get();

        return response()->json($validCards->map(function ($card) {
            $period = $card->activeDiscountPeriod();
            $card->type = $period?->type;
            $card->value = $period?->value;
            return $card;
        }));
    }

    /**
     * Calculate discount for a product
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function calculateDiscount(Request $request)
    {
        $request->validate([
            'customer_card_id' => 'required|exists:customer_cards,id',
            'product_id' => 'required|exists:inventory,inventory_id',
            'quantity' => 'required|integer|min:1',
            'business_id' => 'required|exists:businesses,business_id',
            'customer_id' => 'required|exists:customers,customer_id',
        ]);

        $customerCard = CustomerCard::find($request->customer_card_id);
        $product = Inventory::find($request->product_id);

        if (!$customerCard->isValidFor($request->business_id, $request->customer_id)) {
            return response()->json([
                'discount' => 0,
                'message' => 'A kártya nem érvényes a megadott feltételek mellett.'
            ]);
        }

        $discount = $customerCard->calculateDiscount($product, $request->quantity);

        return response()->json([
            'discount' => $discount,
            'formatted_discount' => number_format($discount, 0, ',', ' ') . ' HUF',
            'type' => $customerCard->activeDiscountPeriod()?->type
        ]);
    }
}