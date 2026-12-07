<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerCart extends Model
{
    protected $fillable = [
        'customer_id',
        'cart',
        'coupon',
    ];

    protected $casts = [
        'cart' => 'array',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
