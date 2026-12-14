<?php

namespace App\Models;

use App\Models\Base\NavigationItem as BaseNavigationItem;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class NavigationItem extends BaseNavigationItem
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
