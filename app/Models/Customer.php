<?php

namespace App\Models;

use App\Tag;
use App\Category;
use App\Models\CustomerMarking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;


class Customer extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name','firstname','name_day', 'is_company' , 'tax_identity', 'card_number', 'mothers_name', 'birth_place', 'birth_date', 'identity_card_number', 'marketing_accept', 'terms_accept',
        'email', 'phone', 'comment', 'web_address', 'company_registration_number', 'tax_number', 'registration_number', 'payment_id', 'status','created_at',
        'vzj', 'au', 'json', 'loyalty_card_number'
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'options' => 'array',
        'json' => 'array',
    ];


    protected $hidden = ['card_password'];

    public $primaryKey = 'customer_id';

    public function setCardPassword(?string $password): void
    {
        $this->card_password = filled($password) ? \Illuminate\Support\Facades\Hash::make($password) : null;
    }

    // Without an explicit password the card number is the password.
    public function checkCardPassword(string $password): bool
    {
        if ($this->card_password) {
            return \Illuminate\Support\Facades\Hash::check($password, $this->card_password);
        }

        return filled($this->loyalty_card_number) && hash_equals((string) $this->loyalty_card_number, $password);
    }

    protected static function booted(): void
    {
        static::creating(function (Customer $customer) {
            if (!$customer->loyalty_card_number) {
                do {
                    $customer->loyalty_card_number = (string) random_int(1000000000000, 9999999999999);
                } while (static::where('loyalty_card_number', $customer->loyalty_card_number)->exists());
            }
            if (!$customer->loyalty_card_code) {
                do {
                    $customer->loyalty_card_code = strtoupper(\Illuminate\Support\Str::random(20));
                } while (static::where('loyalty_card_code', $customer->loyalty_card_code)->exists());
            }
        });
    }

    public function customerCards(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\CustomerCard\CustomerCard::class, 'customer_card_customer', 'customer_id', 'customer_card_id', 'customer_id', 'id');
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(\App\Models\CustomerCard\CustomerCardPointTransaction::class, 'customer_id', 'customer_id');
    }

    public function customer_types(): BelongsToMany
    {
        return $this->belongsToMany(CustomerType::class);
    }


    public function addresses()
    {
        return $this->hasMany('App\Models\CustomerAddress', 'customer_id', 'customer_id')->orderBy('city', 'ASC');
    }

    public function contacts()
    {
        return $this->hasMany('App\Models\CustomerContact', 'customer_id', 'customer_id')->orderBy('lastname', 'ASC')->orderBy('firstname', 'ASC');
    }

    public function payment()
    {
        return $this->hasOne('App\Models\Payment', 'payment_id');
    }

    public function orders()
    {
        return $this->hasMany(WebshopOrder::class, 'customer_id', 'customer_id');
    }

    public function payment_methods(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class, 'customer_payment_method', 'customer_customer_id', 'payment_method_payment_method_id');
    }

    public function customer_markings(): HasMany
    {
        return $this->hasMany(CustomerMarking::class, 'customer_id', 'customer_id')->orderBy('id', 'DESC');
    }




}
