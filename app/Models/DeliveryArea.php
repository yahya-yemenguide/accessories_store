<?php

namespace App\Models;

use App\Models\Base\DeliveryArea as BaseDeliveryArea;

class DeliveryArea extends BaseDeliveryArea
{
	protected $fillable = [
		'region_id',
		'name',
		'delivery_fee',
		'estimated_delivery_hours',
		'sort_order',
		'is_active'
	];
}
