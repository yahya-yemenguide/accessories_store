<?php

namespace App\Models;

use App\Models\Base\StatusGroup as BaseStatusGroup;

class StatusGroup extends BaseStatusGroup
{
	protected $fillable = [
		'name',
		'code',
		'description',
		'is_system',
		'is_active'
	];
}
