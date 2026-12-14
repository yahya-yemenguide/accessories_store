<?php

namespace App\Models;

use App\Models\Base\BusinessHour as BaseBusinessHour;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class BusinessHour extends BaseBusinessHour
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
