<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $fillable = ['name', 'phone'];

    protected $hidden = ['device_hash'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** The customer's points record; the balance is its sum (App\Shop\Loyalty\Points). */
    public function loyaltyEntries(): HasMany
    {
        return $this->hasMany(LoyaltyEntry::class);
    }
}
