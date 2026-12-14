<?php

namespace App\Models;

use App\Models\Base\Category as BaseCategory;

class Category extends BaseCategory
{
	protected $fillable = [
		'parent_id',
		'name',
		'slug',
		'description',
		'cover_image',
		'icon',
		'sort_order',
		'is_visible',
		'status_id',
		'created_by'
	];
}
