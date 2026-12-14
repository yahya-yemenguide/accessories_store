<?php

namespace App\Models;

use App\Models\Base\InventoryReservation as BaseInventoryReservation;

class InventoryReservation extends BaseInventoryReservation
{
	protected $fillable = [
		'variant_id',
		'order_item_id',
		'return_request_id',
		'quantity',
		'status_id',
		'reserved_at',
		'expires_at',
		'released_at',
		'consumed_at',
		'release_reason'
	];
}
