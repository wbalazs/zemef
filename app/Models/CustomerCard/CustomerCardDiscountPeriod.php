<?php

namespace App\Models\CustomerCard;

use Illuminate\Database\Eloquent\Model;

class CustomerCardDiscountPeriod extends Model
{
    protected $fillable = ['start_date', 'end_date', 'type', 'value', 'rules', 'products'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'value' => 'decimal:2',
        'rules' => 'array',
        'products' => 'array',
    ];
}