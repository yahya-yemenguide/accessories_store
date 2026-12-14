<?php

namespace App\Models;

use App\Models\Base\NavigationMenu as BaseNavigationMenu;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class NavigationMenu extends BaseNavigationMenu
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
