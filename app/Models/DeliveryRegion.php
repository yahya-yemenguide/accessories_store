<?php

namespace App\Models;

use App\Models\Base\DeliveryRegion as BaseDeliveryRegion;

class DeliveryRegion extends BaseDeliveryRegion
{
	protected $fillable = [
		'name',
		'code',
		'delivery_fee',
		'estimated_delivery_hours',
		'sort_order',
		'is_active'
	];
}
