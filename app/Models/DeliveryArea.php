<?php

namespace App\Models;

use App\Models\Base\DeliveryArea as BaseDeliveryArea;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class DeliveryArea extends BaseDeliveryArea
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
        ];
    }
}
