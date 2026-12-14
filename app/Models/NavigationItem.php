<?php

namespace App\Models;

use App\Models\Base\NavigationItem as BaseNavigationItem;

class NavigationItem extends BaseNavigationItem
{
	protected $fillable = [
		'menu_id',
		'parent_id',
		'label',
		'icon',
		'target_type',
		'route_key',
		'page_id',
		'category_id',
		'product_id',
		'offer_id',
		'section_id',
		'external_url',
		'permission_id',
		'sort_order',
		'open_in_new_tab',
		'is_visible'
	];
}
