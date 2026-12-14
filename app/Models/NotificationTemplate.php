<?php

namespace App\Models;

use App\Models\Base\NotificationTemplate as BaseNotificationTemplate;

class NotificationTemplate extends BaseNotificationTemplate
{
	protected $fillable = [
		'name',
		'event_code',
		'channel',
		'recipient_type',
		'title_template',
		'body_template',
		'available_variables',
		'icon',
		'color',
		'action_route_key',
		'is_active',
		'updated_by'
	];
}
