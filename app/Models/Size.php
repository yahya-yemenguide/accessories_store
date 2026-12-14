<?php

namespace App\Models;

use App\Models\Base\Size as BaseSize;

class Size extends BaseSize
{
	protected $fillable = [
		'name',
		'code',
		'size_type',
		'sort_order',
		'is_active',
		'is_system'
	];
}
