<?php

namespace App\Models;

use App\Models\Base\OrderDiscount as BaseOrderDiscount;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class OrderDiscount extends BaseOrderDiscount
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'rule_snapshot' => 'array',
        ];
    }
}
