<?php

namespace App\Models;

use App\Models\Base\Color as BaseColor;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Color extends BaseColor
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
