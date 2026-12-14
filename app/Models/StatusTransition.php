<?php

namespace App\Models;

use App\Models\Base\StatusTransition as BaseStatusTransition;

class StatusTransition extends BaseStatusTransition
{
	protected $fillable = [
		'group_id',
		'from_status_id',
		'to_status_id',
		'permission_id',
		'action_key',
		'condition_rules',
		'button_label',
		'requires_note',
		'requires_confirmation',
		'is_active',
		'sort_order'
	];
}
