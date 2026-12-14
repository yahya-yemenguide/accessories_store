<?php

namespace App\Models;

use App\Models\Base\OrderItem as BaseOrderItem;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class OrderItem extends BaseOrderItem
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'unit_cost' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }
}
