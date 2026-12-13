<?php
// app/Models/EmployeeCommission.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeCommission extends Model
{
    protected $table = 'employee_commissions';

    protected $fillable = [
        'employee_id',
        'business_id',
        'commission_campaign_id',
        'commission_rule_id',
        'is_manual',
        'source_type',
        'source_id',
        'amount',
        'base_amount',
        'quantity',
        'commission_date',
        'calculation_period_start',
        'calculation_period_end',
        'status',
        'paid_date',
        'payment_method',
        'note'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'base_amount' => 'decimal:2',
        'quantity' => 'decimal:2',
        'commission_date' => 'date',
        'calculation_period_start' => 'date',
        'calculation_period_end' => 'date',
        'is_manual' => 'boolean',
        'paid_date' => 'date'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id', 'business_id');
    }

    public function campaign()
    {
        return $this->belongsTo(CommissionCampaign::class, 'commission_campaign_id');
    }

    public function rule()
    {
        return $this->belongsTo(CommissionRule::class, 'commission_rule_id');
    }
}