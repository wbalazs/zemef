<?php

namespace App\Models\CustomerCard;

use Illuminate\Database\Eloquent\Model;

class CustomerCardService extends Model
{
    protected $fillable = ['name', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}