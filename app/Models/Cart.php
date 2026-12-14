<?php

namespace App\Models;

use App\Models\Base\Cart as BaseCart;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Cart extends BaseCart
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'guest_token_hash',
    ];
}
