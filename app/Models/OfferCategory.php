<?php

namespace App\Models;

use App\Models\Base\OfferCategory as BaseOfferCategory;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class OfferCategory extends BaseOfferCategory
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
