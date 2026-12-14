<?php

namespace App\Models;

use App\Models\Base\InventoryReservation as BaseInventoryReservation;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class InventoryReservation extends BaseInventoryReservation
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
