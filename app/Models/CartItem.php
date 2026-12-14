<?php

namespace App\Models;

use App\Models\Base\CartItem as BaseCartItem;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class CartItem extends BaseCartItem
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
