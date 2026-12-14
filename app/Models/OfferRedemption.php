<?php

namespace App\Models;

use App\Models\Base\OfferRedemption as BaseOfferRedemption;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class OfferRedemption extends BaseOfferRedemption
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
