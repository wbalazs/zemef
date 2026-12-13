<?php

namespace App\Models\CustomerCard;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCardPointTransaction extends Model
{
    protected $fillable = [
        'customer_card_id', 'customer_id', 'temp_sale_id', 'source_transaction_id',
        'type', 'source', 'note', 'points', 'expires_at',
    ];

    protected $casts = [
        'points' => 'decimal:2',
        'expires_at' => 'date',
    ];

    public function usages()
    {
        return $this->hasMany(self::class, 'source_transaction_id');
    }

    public function customerCard(): BelongsTo
    {
        return $this->belongsTo(CustomerCard::class, 'customer_card_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id', 'customer_id');
    }
}