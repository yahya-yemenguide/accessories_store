<?php

namespace App\Models;

use App\Models\Base\NavigationMenu as BaseNavigationMenu;

class NavigationMenu extends BaseNavigationMenu
{
	protected $fillable = [
		'name',
		'code',
		'location',
		'audience',
		'is_active'
	];
}
