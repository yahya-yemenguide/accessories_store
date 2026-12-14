<?php

namespace App\Models;

use App\Models\Base\BusinessHour as BaseBusinessHour;

class BusinessHour extends BaseBusinessHour
{
	protected $fillable = [
		'weekday',
		'service_type',
		'opening_time',
		'closing_time',
		'is_active'
	];
}
