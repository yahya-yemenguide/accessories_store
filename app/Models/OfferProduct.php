<?php

namespace App\Models;

use App\Models\Base\OfferProduct as BaseOfferProduct;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class OfferProduct extends BaseOfferProduct
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
