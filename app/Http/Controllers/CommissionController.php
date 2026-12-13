<?php

namespace App\Http\Controllers;

use App\Models\CommissionCampaign;
use App\Models\CommissionRule;
use App\Models\EmployeeCommission;
use App\Models\Business;
use App\Models\Employee;
use App\Services\CommissionCalculator;
use App\Category;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CommissionController extends Controller
{
    protected $calculator;

    public function __construct(CommissionCalculator $calculator)
    {
        $this->calculator = $calculator;
    }

    public function index(Request $request)
    {
        $businesses = Business::all();
        $campaigns = CommissionCampaign::with('businesses')
            ->when($request->business_id, function ($query) use ($request) {
                $query->whereHas('businesses', function ($q) use ($request) {
                    $q->where('business_id', $request->business_id);
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('commissions.index', compact('campaigns', 'businesses'));
    }

    public function create()
    {
        $businesses = Business::all();
        $categories = Category::where('status', 1)->orderBy('name')->get(['id', 'name']);

        return view('commissions.create', compact('businesses', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'duration_type' => 'required|in:permanent,periodic',
            'start_date' => 'required|date',
            'end_date' => 'nullable|required_if:duration_type,periodic|date|after:start_date',
            'campaign_type' => 'required|in:sales,gold_purchase,expired_ticket,pawn,other',
            'businesses' => 'nullable|array',
            'businesses.*' => 'exists:businesses,business_id',
            'rules' => 'required|array',
            'rules.*.rule_type' => 'required|in:basic,target',
            'rules.*.category_id' => 'nullable|exists:categories,id',
            'rules.*.commission_type' => 'required|in:percentage,fixed_amount,per_gram,difference_percentage',
            'rules.*.threshold_min' => 'nullable|numeric',
            'rules.*.commission_value' => 'required|numeric',
            'rules.*.period_type' => 'nullable|in:weekly,monthly',
            'rules.*.period_week' => 'nullable|integer|between:1,4'
        ]);

        $appliesToAllBusinesses = empty($validated['businesses']);

        DB::transaction(function () use ($validated, $appliesToAllBusinesses) {
            $campaign = CommissionCampaign::create([
                'name' => $validated['name'],
                'duration_type' => $validated['duration_type'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['duration_type'] === 'periodic'
                    ? $validated['end_date']
                    : '9999-12-31',
                'campaign_type' => $validated['campaign_type'],
                'applies_to_all_businesses' => $appliesToAllBusinesses,
            ]);

            if (!$appliesToAllBusinesses) {
                $campaign->businesses()->attach($validated['businesses']);
            }

            foreach ($validated['rules'] as $rule) {
                if ($rule['rule_type'] === 'target') {
                    $rule['category_id'] = null;
                }
                $campaign->commissionRules()->create($rule);
            }
        });

        return redirect()->route('commissions.index')
            ->with('success', 'Jutalék sikeresen létrehozva!');
    }

    public function show(CommissionCampaign $commission)
    {
        $commission->load('businesses', 'commissionRules');
        return view('commissions.show', compact('commission'));
    }

    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'campaign_ids' => 'nullable|array|min:1',
            'campaign_ids.*' => 'exists:commission_campaigns,id',
            'campaign_id' => 'nullable|exists:commission_campaigns,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'business_id' => 'nullable|exists:businesses,business_id'
        ]);

        $campaignIds = $validated['campaign_ids'] ?? (
            !empty($validated['campaign_id']) ? [$validated['campaign_id']] : []
        );

        if (empty($campaignIds)) {
            return redirect()->back()->withErrors([
                'campaign_ids' => 'Legalább egy jutalékot ki kell választani.',
            ]);
        }

        try {
            $count = $this->calculator->calculateForPeriod(
                $validated['start_date'],
                $validated['end_date'],
                $validated['business_id'] ?? null,
                $campaignIds
            );
        } catch (\RuntimeException $exception) {
            return redirect()->back()->withErrors(['calculation' => $exception->getMessage()]);
        }

        $totals = EmployeeCommission::whereIn('commission_campaign_id', $campaignIds)
            ->whereDate('calculation_period_start', $validated['start_date'])
            ->whereDate('calculation_period_end', $validated['end_date'])
            ->where('status', 'calculated')
            ->selectRaw('COUNT(*) as item_count, COALESCE(SUM(amount), 0) as total_amount')
            ->first();

        return redirect()->route('commissions.calculations', [
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'business_id' => $validated['business_id'] ?? null,
        ])->with('success', sprintf(
            '%d jutalék sikeresen kiszámolva. %s Ft kifizetendő összeg.',
            $count,
            number_format((float) $totals->total_amount, 0, ',', ' ')
        ));
    }

    public function calculations(Request $request)
    {
        $businesses = Business::orderBy('name')->get();
        $campaigns = CommissionCampaign::with('commissionRules')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
        $employees = Employee::orderBy('lastname')->orderBy('firstname')->get();

        $results = collect();
        if ($request->filled(['start_date', 'end_date'])) {
            $results = EmployeeCommission::with(['employee', 'business', 'campaign'])
                ->whereBetween('commission_date', [$request->start_date, $request->end_date])
                ->when($request->business_id, fn ($query) => $query->where('business_id', $request->business_id))
                ->get()
                ->groupBy(fn ($commission) => $commission->employee_id . ':' . $commission->business_id)
                ->map(function ($items) {
                    return [
                        'employee' => $items->first()->employee,
                        'business' => $items->first()->business,
                        'amount' => $items->sum('amount'),
                        'items' => $items,
                    ];
                })
                ->values();
        }

        return view('commissions.calculations', compact('businesses', 'campaigns', 'employees', 'results'));
    }

    public function performance(Request $request)
    {
        $businesses = Business::all();
        $employees = Employee::all();

        $date = $request->get('date', Carbon::today());

        $businessPerformance = null;
        $employeePerformance = null;

        if ($request->business_id) {
            $businessPerformance = \DB::table('business_daily_performance')
                ->where('business_id', $request->business_id)
                ->whereMonth('performance_date', $date->month)
                ->orderBy('performance_date')
                ->get();
        }

        if ($request->employee_id && $request->business_id) {
            $employeePerformance = \DB::table('employee_daily_performance')
                ->where('employee_id', $request->employee_id)
                ->where('business_id', $request->business_id)
                ->whereMonth('performance_date', $date->month)
                ->orderBy('performance_date')
                ->get();
        }

        return view('commissions.performance', compact(
            'businesses', 'employees', 'businessPerformance', 'employeePerformance', 'date'
        ));
    }

    public function payouts()
    {
        $businesses = Business::orderBy('name')->get();
        $employees = Employee::orderBy('lastname')->orderBy('firstname')->get();
        $payouts = EmployeeCommission::with(['employee', 'business'])
            ->where('status', 'paid')
            ->latest('paid_date')
            ->get();

        return view('commissions.payouts', compact('businesses', 'employees', 'payouts'));
    }

    public function addManualCommission(Request $request)
    {
        $validated = $request->validate([
            'commission_campaign_id' => 'required|exists:commission_campaigns,id',
            'employee_id' => 'required|exists:employees,employee_id',
            'business_id' => 'required|exists:businesses,business_id',
            'commission_month' => 'required|date_format:Y-m',
            'amount' => 'required|numeric',
            'note' => 'required|string|max:1000',
        ]);

        $periodStart = Carbon::createFromFormat('Y-m', $validated['commission_month'])->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $campaign = CommissionCampaign::findOrFail($validated['commission_campaign_id']);

        EmployeeCommission::create([
            'employee_id' => $validated['employee_id'],
            'business_id' => $validated['business_id'],
            'commission_campaign_id' => $campaign->id,
            'is_manual' => true,
            'source_type' => $campaign->campaign_type,
            'amount' => $validated['amount'],
            'base_amount' => $validated['amount'],
            'commission_date' => $periodEnd,
            'calculation_period_start' => $periodStart,
            'calculation_period_end' => $periodEnd,
            'status' => 'calculated',
            'note' => $validated['note'],
        ]);

        return redirect()->route('commissions.calculations', [
            'start_date' => $periodStart->format('Y-m-d'),
            'end_date' => $periodEnd->format('Y-m-d'),
            'business_id' => $validated['business_id'],
        ])->with('success', 'A kézi jutalékkorrekció hozzáadva.');
    }

    public function pay(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,employee_id',
            'business_id' => 'required|exists:businesses,business_id',
            'month' => 'required|date_format:Y-m',
            'payment_method' => 'required|in:cash,bank_transfer'
        ]);

        $result = $this->calculator->payCommissions(
            $request->employee_id,
            $request->business_id,
            $request->month,
            $request->payment_method
        );

        if (!$result['success']) {
            return redirect()->back()->withErrors(['payout' => $result['message']]);
        }

        return redirect()->back()->with('success', sprintf(
            'Jutalékok sikeresen kifizetve! Összeg: %s Ft',
            number_format($result['amount'], 0, ',', ' ')
        ));
    }
    public function report(Request $request)
    {
        $businesses = Business::all();
        
        if ($request->has(['start_date', 'end_date'])) {
            $startDate = $request->start_date;
            $endDate = $request->end_date;
            $businessId = $request->business_id;
            
            $query = EmployeeCommission::with(['employee', 'business', 'campaign'])
                ->whereBetween('commission_date', [$startDate, $endDate])
                ->where('status', 'calculated');
                
            if ($businessId) {
                $query->where('business_id', $businessId);
            }
            
            $commissions = $query->get();
            
            // Bolt összesítés
            $businessSummary = $commissions->groupBy('business.name')
                ->map(function ($items) {
                    return $items->sum('amount');
                })
                ->sort()
                ->reverse()
                ->take(10)
                ->toArray();
                
            // Alkalmazott összesítés
            $employeeSummary = $commissions->groupBy(function ($item) {
                    return $item->employee->lastname . ' ' . $item->employee->firstname;
                })
                ->map(function ($items) {
                    return $items->sum('amount');
                })
                ->sort()
                ->reverse()
                ->take(10)
                ->toArray();
            
            $reportData = [
                'total_businesses' => $businessSummary ? count($businessSummary) : 0,
                'total_employees' => $employeeSummary ? count($employeeSummary) : 0,
                'total_commission' => $commissions->sum('amount'),
                'avg_commission' => $commissions->count() > 0 ? $commissions->sum('amount') / $commissions->count() : 0,
                'business_summary' => $businessSummary,
                'employee_summary' => $employeeSummary,
                'details' => $commissions
            ];
            
            return view('commissions.report', compact('businesses', 'reportData'));
        }
        
        return view('commissions.report', compact('businesses'));
    }
        /**
     * Remove the specified category from storage
     *
     * @param  \App\Category  $category
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(CommissionCampaign $commission)
    {

        $commission->delete();

        return redirect()->route('commissions.index')->withStatus('A jutalék sikeresen törölve.');
    }
}