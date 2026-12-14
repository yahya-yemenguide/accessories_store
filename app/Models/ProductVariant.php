<?php

namespace App\Models;

use App\Models\Base\ProductVariant as BaseProductVariant;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class ProductVariant extends BaseProductVariant
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'cost_price',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
        ];
    }
}
