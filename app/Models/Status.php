<?php

namespace App\Models;

use App\Models\Base\Status as BaseStatus;

class Status extends BaseStatus
{
	protected $fillable = [
		'group_id',
		'name',
		'code',
		'behavior_key',
		'color',
		'icon',
		'description',
		'customer_message',
		'sort_order',
		'is_initial',
		'is_final',
		'is_system',
		'is_visible_to_customer',
		'is_active'
	];
}
