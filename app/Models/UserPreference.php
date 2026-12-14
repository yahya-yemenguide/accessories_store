<?php

namespace App\Models;

use App\Models\Base\UserPreference as BaseUserPreference;

class UserPreference extends BaseUserPreference
{
	protected $fillable = [
		'user_id',
		'theme',
		'language',
		'currency_code',
		'exchange_market',
		'digits_format',
		'notification_preferences',
		'interface_preferences'
	];
}
