<?php

namespace App\Models;

use App\Models\Base\Color as BaseColor;

class Color extends BaseColor
{
	protected $fillable = [
		'name',
		'code',
		'hex_code',
		'sort_order',
		'is_active',
		'is_system'
	];
}
