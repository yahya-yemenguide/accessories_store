<?php

namespace App\Models;

use App\Models\Base\DeliveryRegion as BaseDeliveryRegion;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class DeliveryRegion extends BaseDeliveryRegion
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
